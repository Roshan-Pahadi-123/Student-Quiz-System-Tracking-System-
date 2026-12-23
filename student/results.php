<?php require '../includes/app.php';
$u = require_role('student');
close_expired();
$rows = q("SELECT a.*, z.title, (SELECT SUM(marks) FROM quiz_questions x JOIN questions USING (question_id) WHERE x.quiz_id=a.quiz_id) total
    FROM attempts a JOIN quizzes z USING (quiz_id) WHERE a.student_id=? AND a.status='submitted' ORDER BY attempt_id DESC", [$u['user_id']])->fetchAll();
page_start('My Results', 'My Results', ['leaderboard']); ?>
<h1>My Results</h1>
<section class="card"><div class="table-wrap"><table>
<tr><th>Quiz</th><th>Submitted</th><th>Score</th><th>Percentage</th><th></th></tr>
<?php foreach ($rows as $r): ?><tr><td><?= e($r['title']) ?></td><td><?= e($r['submitted_at']) ?></td><td><?= (float)$r['score'] ?> / <?= (float)$r['total'] ?></td><td><?= pct($r['score'], $r['total']) ?></td><td><a href="result.php?id=<?= $r['attempt_id'] ?>">View</a></td></tr><?php endforeach ?>
</table></div></section>
<?php page_end();
