<?php require '../includes/app.php';
$u = require_role('student');
close_expired();
$quizzes = q('SELECT z.quiz_id, z.title FROM quizzes z JOIN class_students cs USING (class_id) WHERE cs.student_id=? AND z.start_time<=NOW() ORDER BY quiz_id DESC', [$u['user_id']])->fetchAll();
$quiz = null;
foreach ($quizzes as $z) if (!isset($_GET['quiz']) || (int)$_GET['quiz'] === (int)$z['quiz_id']) { $quiz = $z; break; }
$rows = [];
if ($quiz) {
    $total = q('SELECT SUM(marks) FROM quiz_questions JOIN questions USING (question_id) WHERE quiz_id=?', [$quiz['quiz_id']])->fetchColumn();
    $all = q("SELECT a.student_id, u.full_name, a.score, TIMESTAMPDIFF(SECOND,a.started_at,a.submitted_at) secs FROM attempts a JOIN users u ON u.user_id=a.student_id
        WHERE a.quiz_id=? AND a.status='submitted' ORDER BY a.score DESC, secs", [$quiz['quiz_id']])->fetchAll();
    foreach ($all as $r) $rows[$r['student_id']] ??= $r; // best attempt of each student
    $rows = array_values($rows);
}
page_start('Leaderboard', 'Leaderboard', ['leaderboard']); ?>
<h1>🏆 Leaderboard</h1>
<?php if (!$quiz): ?><p>No quizzes yet.</p><?php else: ?>
<form style="max-width:420px"><select name="quiz" onchange="this.form.submit()" aria-label="Quiz"><?php foreach ($quizzes as $z): ?>
  <option value="<?= $z['quiz_id'] ?>" <?= $z['quiz_id'] == $quiz['quiz_id'] ? 'selected' : '' ?>><?= e($z['title']) ?></option><?php endforeach ?></select></form>
<div id="winners"><?= $rows ? '🏆 Top performer: ' . e($rows[0]['full_name']) : 'No quiz results yet.' ?></div>
<section class="card"><h2>Ranked by score, then time taken</h2><div class="table-wrap"><table>
<tr><th>Rank</th><th>Student</th><th>Score</th><th>Percentage</th><th>Time taken</th></tr>
<?php $rank = 0; $prev = null; foreach ($rows as $i => $r): $key = $r['score'] . '-' . $r['secs']; if ($key !== $prev) { $rank = $i + 1; $prev = $key; } ?>
<tr class="<?= $rank === 1 ? 'winner' : '' ?>"><td><?= $rank ?></td><td><?= e($r['full_name']) ?></td><td><?= (float)$r['score'] ?> / <?= (float)$total ?></td><td><?= pct($r['score'], $total) ?></td><td><?= mmss($r['secs']) ?></td></tr>
<?php endforeach ?>
</table></div></section>
<?php endif; page_end();
