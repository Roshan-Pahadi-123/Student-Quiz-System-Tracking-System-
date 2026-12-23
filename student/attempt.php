<?php require '../includes/app.php';
$u = require_role('student');
close_expired();
$uid = $u['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('do') === 'start') {
    $quiz = (int)post('quiz');
    $db->beginTransaction();
    // Lock the quiz row so two clicks cannot create two attempts
    $z = q('SELECT z.* FROM quizzes z JOIN class_students cs USING (class_id) WHERE z.quiz_id=? AND cs.student_id=? AND NOW() BETWEEN z.start_time AND z.end_time FOR UPDATE', [$quiz, $uid])->fetch();
    if (!$z) { $db->rollBack(); flash('This quiz is not available.'); go('student/quizzes.php'); }
    $id = q("SELECT attempt_id FROM attempts WHERE quiz_id=? AND student_id=? AND status='in_progress'", [$quiz, $uid])->fetchColumn();
    if (!$id) {
        $used = q('SELECT COUNT(*) FROM attempts WHERE quiz_id=? AND student_id=?', [$quiz, $uid])->fetchColumn();
        if ($used >= $z['max_attempts']) { $db->rollBack(); flash('No attempts left.'); go('student/quizzes.php'); }
        q('INSERT INTO attempts (quiz_id,student_id,started_at) VALUES (?,?,NOW())', [$quiz, $uid]);
        $id = $db->lastInsertId();
    }
    $db->commit();
    go('student/attempt.php?id=' . $id);
}

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$a = q('SELECT a.*, z.title, z.duration_min, z.end_time, z.shuffle FROM attempts a JOIN quizzes z USING (quiz_id) WHERE attempt_id=? AND student_id=?', [$id, $uid])->fetch();
if (!$a) go('student/quizzes.php');
if ($a['status'] === 'submitted') {
    if (isset($_POST['ajax'])) { http_response_code(409); exit; }
    go('student/result.php?id=' . $id);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (time() <= deadline($a) + 5) {
        foreach ((array)($_POST['answer'] ?? []) as $qid => $oid) {
            // Accept only options that belong to a question of this quiz
            q('INSERT INTO answers (attempt_id,question_id,option_id) SELECT ?, o.question_id, o.option_id FROM options o JOIN quiz_questions z USING (question_id)
               WHERE z.quiz_id=? AND o.question_id=? AND o.option_id=? ON DUPLICATE KEY UPDATE option_id=VALUES(option_id)', [$id, $a['quiz_id'], (int)$qid, (int)$oid]);
        }
    }
    if (isset($_POST['ajax'])) exit('saved');
    finalize($id);
    go('student/result.php?id=' . $id);
}

$questions = q('SELECT qu.question_id, qu.question_text FROM quiz_questions z JOIN questions qu USING (question_id) WHERE z.quiz_id=? ORDER BY qu.question_id', [$a['quiz_id']])->fetchAll();
if ($a['shuffle']) usort($questions, fn($x, $y) => strcmp(md5("$id-{$x['question_id']}"), md5("$id-{$y['question_id']}")));
$saved = q('SELECT question_id, option_id FROM answers WHERE attempt_id=?', [$id])->fetchAll(PDO::FETCH_KEY_PAIR);
page_start($a['title'], 'My Quizzes', ['quiz']); ?>
<h1><?= e($a['title']) ?> <span class="timer">⏱ <span id="timer"></span></span></h1>
<form method="post" id="quiz" data-left="<?= max(0, deadline($a) - time()) ?>">
  <?= csrf() ?><input type="hidden" name="id" value="<?= $id ?>">
  <div class="row">
    <section class="card" style="flex:3">
      <?php foreach ($questions as $i => $r):
        $opts = q('SELECT option_id, option_text FROM options WHERE question_id=? ORDER BY option_id', [$r['question_id']])->fetchAll();
        if ($a['shuffle']) usort($opts, fn($x, $y) => strcmp(md5("$id-{$x['option_id']}"), md5("$id-{$y['option_id']}"))); ?>
      <div class="q">
        <strong>Question <?= $i + 1 ?> of <?= count($questions) ?></strong>
        <h2><?= e($r['question_text']) ?></h2>
        <div id="options">
          <?php foreach ($opts as $o): ?>
          <label class="option"><input type="radio" name="answer[<?= $r['question_id'] ?>]" value="<?= $o['option_id'] ?>" <?= ($saved[$r['question_id']] ?? 0) == $o['option_id'] ? 'checked' : '' ?>><?= e($o['option_text']) ?></label>
          <?php endforeach ?>
        </div>
      </div>
      <?php endforeach ?>
      <button type="button" class="outline" id="prev">Previous</button>
      <button type="button" id="next">Next</button>
    </section>
    <section class="card">
      <h2>Navigator</h2>
      <div class="navq"><?php foreach ($questions as $i => $r): ?><button type="button"><?= $i + 1 ?></button><?php endforeach ?></div>
      <p>Filled = answered</p>
      <p id="status" role="status"></p>
      <button class="gold" id="finish">Submit Quiz</button>
    </section>
  </div>
</form>
<script src="<?= url('assets/js/attempt.js') ?>"></script>
<?php page_end();
