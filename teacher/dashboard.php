<?php require '../includes/app.php';
$u = require_role('teacher'); $id = $u['user_id'];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset(THEMES[post('theme')])) {
    q("REPLACE INTO settings (name,value) VALUES ('theme',?)", [post('theme')]);
    flash('Theme saved.'); go('teacher/dashboard.php');
}
$n = fn($sql) => q($sql, [$id])->fetchColumn();
page_start('Teacher Dashboard', 'Dashboard', ['leaderboard', 'teacher']); ?>
<h1>Teacher Dashboard</h1>
<?php stats([
  'My classes' => $n('SELECT COUNT(*) FROM classes WHERE teacher_id=?'),
  'Questions' => $n('SELECT COUNT(*) FROM questions WHERE created_by=? AND is_deleted=0'),
  'Quizzes' => $n('SELECT COUNT(*) FROM quizzes WHERE created_by=?'),
]); ?>
<section class="card"><h2>Recent quizzes</h2><div class="table-wrap"><table>
<tr><th>Title</th><th>Class</th><th>Duration</th><th>Status</th></tr>
<?php foreach (q('SELECT z.*, c.class_name FROM quizzes z JOIN classes c USING (class_id) WHERE z.created_by=? ORDER BY quiz_id DESC LIMIT 10', [$id]) as $z):
  $status = time() < strtotime($z['start_time']) ? 'Scheduled' : (time() > strtotime($z['end_time']) ? 'Closed' : 'Open'); ?>
<tr><td><a href="<?= url('results.php?quiz=' . $z['quiz_id']) ?>"><?= e($z['title']) ?></a></td><td><?= e($z['class_name']) ?></td><td><?= $z['duration_min'] ?> min</td><td><?= $status ?></td></tr>
<?php endforeach ?>
</table></div></section>
<form method="post" class="card" style="max-width:360px">
  <?= csrf() ?><label>Theme colour <select name="theme"><?php foreach (THEMES as $v => $name): ?><option value="<?= $v ?>" <?= theme() === $v ? 'selected' : '' ?>><?= $name ?></option><?php endforeach ?></select></label>
  <button>Save theme</button>
</form>
<?php page_end();
