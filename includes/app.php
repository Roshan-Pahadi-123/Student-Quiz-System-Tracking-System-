<?php
require __DIR__ . '/../config.php';
date_default_timezone_set(TIMEZONE);
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();

$db = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
]);
$db->exec("SET time_zone = '" . UTC_OFFSET . "'");

// Path of the app folder, so it works inside any htdocs sub-folder
define('BASE', rtrim(str_replace('\\', '/', substr(realpath(__DIR__ . '/..'), strlen(realpath($_SERVER['DOCUMENT_ROOT'])))), '/'));

const THEMES = ['#174ed5' => 'Blue', '#0f7a4f' => 'Green', '#6d28d9' => 'Purple', '#b91c1c' => 'Red', '#0f766e' => 'Teal'];

function q(string $sql, array $args = []): PDOStatement { global $db; $s = $db->prepare($sql); $s->execute($args); return $s; }
function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function url(string $p): string { return BASE . '/' . $p; }
function go(string $p): void { header('Location: ' . url($p)); exit; }
function post(string $k): string { return is_string($_POST[$k] ?? null) ? trim($_POST[$k]) : ''; }
function flash(string $m): void { $_SESSION['flash'] = $m; }
function csrf(): string { $_SESSION['csrf'] ??= bin2hex(random_bytes(16)); return '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">'; }
function theme(): string { $t = q("SELECT value FROM settings WHERE name='theme'")->fetchColumn(); return isset(THEMES[$t]) ? $t : '#174ed5'; }
function log_event(int $uid, string $event): void { q('INSERT INTO activity (user_id, event, created_at) VALUES (?,?,NOW())', [$uid, $event]); }

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !hash_equals($_SESSION['csrf'] ?? '', (string)($_POST['csrf'] ?? ''))) {
    http_response_code(400); exit('Your session expired. Go back, reload the page and try again.');
}

function user(): ?array {
    if (empty($_SESSION['uid'])) return null;
    return q('SELECT * FROM users WHERE user_id=? AND is_active=1', [$_SESSION['uid']])->fetch() ?: null;
}
function require_role(string ...$roles): array {
    $u = user();
    if (!$u) go('login.php');
    if ($roles && !in_array($u['role'], $roles, true)) { http_response_code(403); exit('You are not allowed to view this page.'); }
    return $u;
}
function home_for(string $role): string { return ['admin' => 'admin/dashboard.php', 'teacher' => 'teacher/dashboard.php', 'student' => 'student/quizzes.php'][$role]; }

function head(string $title, array $css = [], string $bodyClass = ''): void { ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title) ?> - Student Quiz System</title>
  <?php foreach (array_merge(['common'], $css, ['app']) as $c): ?>
  <link rel="stylesheet" href="<?= url("assets/css/$c.css") ?>">
  <?php endforeach ?>
  <style>:root { --theme: <?= theme() ?>; }</style>
</head>
<body class="<?= e($bodyClass) ?>">
<?php }

// Page with top bar and side menu (all logged-in screens)
function page_start(string $title, string $active, array $css = []): void {
    $u = user();
    $menu = [
        'admin' => ['admin/dashboard.php' => 'Dashboard', 'admin/users.php' => 'Users', 'admin/classes.php' => 'Classes', 'results.php' => 'Reports'],
        'teacher' => ['teacher/dashboard.php' => 'Dashboard', 'teacher/questions.php' => 'Question Bank', 'teacher/quiz_form.php' => 'Create Quiz', 'results.php' => 'Results and Reports'],
        'student' => ['student/quizzes.php' => 'My Quizzes', 'student/results.php' => 'My Results', 'student/leaderboard.php' => 'Leaderboard'],
    ][$u['role']] + ['password.php' => 'Change Password'];
    head($title, $css); ?>
<nav>
  <h2>🎓 Student Quiz and Performance Tracking System</h2>
  <div class="links"><span><?= e($u['full_name']) ?></span><a href="<?= url('logout.php') ?>">Log out</a></div>
</nav>
<div class="layout">
  <aside>
    <?php foreach ($menu as $p => $label): ?>
      <a class="<?= $label === $active ? 'on' : '' ?>" href="<?= url($p) ?>"><?= e($label) ?></a>
    <?php endforeach ?>
  </aside>
  <main class="content">
    <?php if (!empty($_SESSION['flash'])): ?><p class="notice" role="status"><?= e($_SESSION['flash']) ?></p><?php unset($_SESSION['flash']); endif;
}
function page_end(): void { echo '</main></div></body></html>'; }
function stats(array $items): void {
    echo '<div class="stats">';
    foreach ($items as $label => $value) echo '<div class="card">' . e($label) . '<strong>' . e($value) . '</strong></div>';
    echo '</div>';
}
function mmss(?int $s): string { return $s === null ? '-' : sprintf('%d:%02d', intdiv($s, 60), $s % 60); }
function pct($score, $total): string { return $total > 0 ? number_format($score * 100 / $total, 1) . '%' : '0.0%'; }

function deadline(array $a): int { return min(strtotime($a['started_at']) + $a['duration_min'] * 60, strtotime($a['end_time'])); }

// Grade on the server and close the attempt (runs once only)
function finalize(int $attemptId): void {
    global $db;
    $db->beginTransaction();
    $a = q('SELECT a.*, z.duration_min, z.end_time FROM attempts a JOIN quizzes z USING (quiz_id) WHERE attempt_id=? FOR UPDATE', [$attemptId])->fetch();
    if ($a && $a['status'] === 'in_progress') {
        q('UPDATE answers an JOIN options o USING (option_id) SET an.is_correct=o.is_correct WHERE an.attempt_id=?', [$attemptId]);
        $score = q('SELECT COALESCE(SUM(qu.marks),0) FROM answers an JOIN questions qu USING (question_id) WHERE an.attempt_id=? AND an.is_correct=1', [$attemptId])->fetchColumn();
        $at = date('Y-m-d H:i:s', min(time(), deadline($a)));
        q("UPDATE attempts SET status='submitted', submitted_at=?, score=? WHERE attempt_id=?", [$at, $score, $attemptId]);
        log_event((int)$a['student_id'], 'Submitted quiz');
    }
    $db->commit();
}
// Close attempts whose time ran out while the student was away
function close_expired(): void {
    $rows = q("SELECT a.attempt_id, a.started_at, z.duration_min, z.end_time FROM attempts a JOIN quizzes z USING (quiz_id) WHERE a.status='in_progress'")->fetchAll();
    foreach ($rows as $r) if (time() > deadline($r) + 5) finalize((int)$r['attempt_id']);
}
