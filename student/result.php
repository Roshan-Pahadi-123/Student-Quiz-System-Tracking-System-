<?php require '../includes/app.php';
$u = require_role('student');
$id = (int)($_GET['id'] ?? 0);
$a = q("SELECT a.*, z.title, z.end_time, TIMESTAMPDIFF(SECOND,a.started_at,a.submitted_at) secs FROM attempts a JOIN quizzes z USING (quiz_id)
    WHERE attempt_id=? AND student_id=? AND status='submitted'", [$id, $u['user_id']])->fetch();
if (!$a) go('student/results.php');
$qs = q('SELECT qu.question_id, qu.question_text, qu.marks, qu.explanation, an.is_correct, mine.option_text chosen,
    (SELECT option_text FROM options o WHERE o.question_id=qu.question_id AND o.is_correct=1 LIMIT 1) correct
    FROM quiz_questions z JOIN questions qu USING (question_id)
    LEFT JOIN answers an ON an.question_id=qu.question_id AND an.attempt_id=?
    LEFT JOIN options mine ON mine.option_id=an.option_id WHERE z.quiz_id=?', [$id, $a['quiz_id']])->fetchAll();
$total = array_sum(array_column($qs, 'marks'));
$ok = count(array_filter($qs, fn($r) => $r['is_correct']));
$p = $total ? $a['score'] * 100 / $total : 0;
page_start('Result', 'My Results', ['result']); ?>
<section class="card result-card">
  <div class="trophy">🏆</div>
  <h1>Quiz Completed!</h1>
  <h2><?= e($u['full_name']) ?> · <?= e($a['title']) ?></h2>
  <div class="result-grid">
    <div>Score <strong><?= (float)$a['score'] ?> / <?= (float)$total ?></strong></div>
    <div>Percentage <strong><?= pct($a['score'], $total) ?></strong></div>
    <div>Correct / Wrong <strong><?= $ok ?> / <?= count($qs) - $ok ?></strong></div>
    <div>Time taken <strong><?= mmss($a['secs']) ?></strong></div>
  </div>
  <p>Feedback: <strong><?= $p >= 80 ? 'Excellent' : ($p >= 50 ? 'Good' : 'Needs Improvement') ?></strong></p>
  <a class="btn" href="leaderboard.php?quiz=<?= $a['quiz_id'] ?>">🏆 Leaderboard</a>
</section>
<?php if (time() > strtotime($a['end_time'])): ?>
<section class="card"><h2>Answer review</h2><?php foreach ($qs as $r): ?>
  <p><strong><?= e($r['question_text']) ?></strong><br>Your answer: <?= e($r['chosen'] ?? 'Not answered') ?> <?= $r['is_correct'] ? '✔' : '✘' ?><br>Correct answer: <?= e($r['correct']) ?><br><?= e($r['explanation']) ?></p>
<?php endforeach ?></section>
<?php else: ?><p>Answer review opens after the quiz closes on <?= date('j F, H:i', strtotime($a['end_time'])) ?>.</p>
<?php endif; page_end();
