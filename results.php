<?php require 'includes/app.php';
$u = require_role('teacher', 'admin');
close_expired();
$mine = $u['role'] === 'teacher' ? ' WHERE z.created_by=' . (int)$u['user_id'] : '';
$quizzes = q("SELECT z.*, c.class_name FROM quizzes z JOIN classes c USING (class_id)$mine ORDER BY quiz_id DESC")->fetchAll();
$quiz = null;
foreach ($quizzes as $z) if (!isset($_GET['quiz']) || (int)$_GET['quiz'] === (int)$z['quiz_id']) { $quiz = $z; break; }
$rows = $qs = []; $total = 0;
if ($quiz) {
    $total = q('SELECT SUM(marks) FROM quiz_questions JOIN questions USING (question_id) WHERE quiz_id=?', [$quiz['quiz_id']])->fetchColumn();
    $rows = q("SELECT u.full_name, a.score, TIMESTAMPDIFF(SECOND,a.started_at,a.submitted_at) secs FROM attempts a JOIN users u ON u.user_id=a.student_id
        WHERE a.quiz_id=? AND a.status='submitted' ORDER BY a.score DESC, secs", [$quiz['quiz_id']])->fetchAll();
    $qs = q("SELECT qu.question_text, COUNT(a.attempt_id) n, COALESCE(SUM(an.is_correct),0) ok FROM quiz_questions z JOIN questions qu USING (question_id)
        LEFT JOIN attempts a ON a.quiz_id=z.quiz_id AND a.status='submitted'
        LEFT JOIN answers an ON an.attempt_id=a.attempt_id AND an.question_id=z.question_id
        WHERE z.quiz_id=? GROUP BY qu.question_id, qu.question_text", [$quiz['quiz_id']])->fetchAll();
}
if ($quiz && isset($_GET['csv'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="results_' . (int)$quiz['quiz_id'] . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Student', 'Score', 'Total', 'Percentage', 'Time taken'], ',', '"', '');
    foreach ($rows as $r) {
        $name = preg_match('/^[=+\-@]/', $r['full_name']) ? "'" . $r['full_name'] : $r['full_name'];
        fputcsv($out, [$name, (float)$r['score'], (float)$total, pct($r['score'], $total), mmss($r['secs'])], ',', '"', '');
    }
    exit;
}
page_start('Results', $u['role'] === 'admin' ? 'Reports' : 'Results and Reports', ['leaderboard']); ?>
<h1>Results<?= $quiz ? ': ' . e($quiz['title']) : '' ?></h1>
<?php if (!$quiz): ?><p>No quizzes yet.</p><?php else: ?>
<form style="max-width:420px"><select name="quiz" onchange="this.form.submit()" aria-label="Quiz"><?php foreach ($quizzes as $z): ?>
  <option value="<?= $z['quiz_id'] ?>" <?= $z['quiz_id'] == $quiz['quiz_id'] ? 'selected' : '' ?>><?= e($z['title'] . ' (' . $z['class_name'] . ')') ?></option><?php endforeach ?></select></form>
<?php $s = array_column($rows, 'score');
stats(['Average' => $s ? pct(array_sum($s) / count($s), $total) : '-', 'Highest' => $s ? pct(max($s), $total) : '-', 'Lowest' => $s ? pct(min($s), $total) : '-', 'Submitted' => count($s)]); ?>
<section class="card"><h2>Student results</h2><div class="table-wrap"><table>
<tr><th>#</th><th>Student</th><th>Score</th><th>Percentage</th><th>Time taken</th></tr>
<?php foreach ($rows as $i => $r): ?><tr><td><?= $i + 1 ?></td><td><?= e($r['full_name']) ?></td><td><?= (float)$r['score'] ?> / <?= (float)$total ?></td><td><?= pct($r['score'], $total) ?></td><td><?= mmss($r['secs']) ?></td></tr><?php endforeach ?>
</table></div><a class="btn" href="?quiz=<?= $quiz['quiz_id'] ?>&amp;csv=1">Export CSV</a></section>
<section class="card"><h2>Question-wise performance</h2><div class="table-wrap"><table>
<tr><th>Question</th><th>Correct</th><th>Percentage</th></tr>
<?php foreach ($qs as $r): ?><tr><td><?= e($r['question_text']) ?></td><td><?= (int)$r['ok'] ?> / <?= $r['n'] ?></td><td><?= pct($r['ok'], $r['n']) ?></td></tr><?php endforeach ?>
</table></div></section>
<?php endif; page_end();
