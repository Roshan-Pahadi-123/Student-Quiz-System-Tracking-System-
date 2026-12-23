<?php require '../includes/app.php';
$u = require_role('student');
close_expired();
$list = q("SELECT z.*, (SELECT COUNT(*) FROM quiz_questions x WHERE x.quiz_id=z.quiz_id) n,
    (SELECT COUNT(*) FROM attempts a WHERE a.quiz_id=z.quiz_id AND a.student_id=cs.student_id) used,
    (SELECT COUNT(*) FROM attempts a WHERE a.quiz_id=z.quiz_id AND a.student_id=cs.student_id AND a.status='in_progress') running
    FROM quizzes z JOIN class_students cs USING (class_id)
    WHERE cs.student_id=? AND NOW() BETWEEN z.start_time AND z.end_time ORDER BY z.end_time", [$u['user_id']])->fetchAll();
page_start('My Quizzes', 'My Quizzes'); ?>
<h1>Available Quizzes</h1>
<?php if (!$list): ?><p>No quizzes are open right now.</p><?php endif;
foreach ($list as $z): ?>
<section class="card">
  <h2><?= e($z['title']) ?></h2>
  <p><?= e($z['instructions']) ?></p>
  <p><?= $z['n'] ?> questions · <?= $z['duration_min'] ?> minutes · <?= $z['used'] ?> of <?= $z['max_attempts'] ?> attempts used<br>Closes <?= date('j F Y, H:i', strtotime($z['end_time'])) ?></p>
  <?php if ($z['running'] || $z['used'] < $z['max_attempts']): ?>
  <form method="post" action="attempt.php"><?= csrf() ?><input type="hidden" name="quiz" value="<?= $z['quiz_id'] ?>"><button name="do" value="start"><?= $z['running'] ? 'Continue Quiz' : '▶ Start Quiz' ?></button></form>
  <?php else: ?><p><strong>Completed.</strong></p><?php endif ?>
</section>
<?php endforeach; page_end();
