<?php require '../includes/app.php';
$u = require_role('teacher');
$classes = q('SELECT * FROM classes WHERE teacher_id=?', [$u['user_id']])->fetchAll();
$questions = q('SELECT * FROM questions WHERE created_by=? AND is_deleted=0 ORDER BY subject, question_id', [$u['user_id']])->fetchAll();
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $picked = array_values(array_intersect(array_column($questions, 'question_id'), array_map('intval', (array)($_POST['questions'] ?? []))));
    $start = strtotime(post('start')); $end = strtotime(post('end'));
    $dur = (int)post('duration'); $att = (int)post('attempts'); $class = (int)post('class');
    if (post('title') === '' || !in_array($class, array_column($classes, 'class_id'))) $error = 'Enter a title and choose your class.';
    elseif (!$start || !$end || $end <= $start) $error = 'End time must be later than start time.';
    elseif ($dur < 1 || $dur > 300 || $att < 1 || $att > 10) $error = 'Duration must be 1-300 minutes and attempts 1-10.';
    elseif (!$picked) $error = 'Select at least one question.';
    else {
        $db->beginTransaction();
        q('INSERT INTO quizzes (title,instructions,class_id,created_by,duration_min,start_time,end_time,max_attempts,shuffle) VALUES (?,?,?,?,?,?,?,?,?)',
          [post('title'), post('instructions'), $class, $u['user_id'], $dur, date('Y-m-d H:i:s', $start), date('Y-m-d H:i:s', $end), $att, (int)isset($_POST['shuffle'])]);
        $quiz = $db->lastInsertId();
        foreach ($picked as $qid) q('INSERT INTO quiz_questions (quiz_id,question_id) VALUES (?,?)', [$quiz, $qid]);
        log_event((int)$u['user_id'], 'Created quiz "' . mb_substr(post('title'), 0, 80) . '"');
        $db->commit();
        flash('Quiz scheduled.'); go('teacher/dashboard.php');
    }
}
page_start('Create Quiz', 'Create Quiz', ['teacher']); ?>
<h1>Create Quiz</h1>
<?php if (!$classes): ?><p class="notice">Ask the admin to assign you to a class first.</p><?php endif ?>
<form method="post" class="card">
  <?= csrf() ?>
  <?php if ($error): ?><p class="notice" role="alert"><?= e($error) ?></p><?php endif ?>
  <label>Title <input name="title" required value="<?= e(post('title')) ?>"></label>
  <label>Instructions <input name="instructions" value="<?= e(post('instructions')) ?>"></label>
  <div class="row">
    <label>Class <select name="class"><?php foreach ($classes as $c): ?><option value="<?= $c['class_id'] ?>"><?= e($c['class_name']) ?></option><?php endforeach ?></select></label>
    <label>Duration (minutes) <input type="number" name="duration" min="1" max="300" required value="<?= e(post('duration') ?: 10) ?>"></label>
    <label>Attempts allowed <input type="number" name="attempts" min="1" max="10" required value="<?= e(post('attempts') ?: 1) ?>"></label>
  </div>
  <div class="row">
    <label>Start time <input type="datetime-local" name="start" required value="<?= e(post('start') ?: date('Y-m-d\TH:i')) ?>"></label>
    <label>End time <input type="datetime-local" name="end" required value="<?= e(post('end') ?: date('Y-m-d\TH:i', time() + 86400)) ?>"></label>
  </div>
  <fieldset><legend>Questions</legend><?php foreach ($questions as $r): ?>
    <label class="check"><input type="checkbox" name="questions[]" value="<?= $r['question_id'] ?>"><?= e($r['subject']) ?>: <?= e($r['question_text']) ?> (<?= (float)$r['marks'] ?>)</label>
  <?php endforeach ?></fieldset>
  <label class="check"><input type="checkbox" name="shuffle" checked>Shuffle questions and options</label>
  <button>Save and Schedule</button>
</form>
<?php page_end();
