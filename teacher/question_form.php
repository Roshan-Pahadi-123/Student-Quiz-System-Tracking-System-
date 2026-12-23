<?php require '../includes/app.php';
$u = require_role('teacher');
$id = (int)($_GET['id'] ?? 0);
$item = ['subject' => '', 'topic' => '', 'difficulty' => 'easy', 'marks' => '1', 'question_text' => '', 'explanation' => ''];
$options = ['', '', '', '']; $answer = 0; $error = '';
if ($id) {
    $item = q('SELECT * FROM questions WHERE question_id=? AND created_by=? AND is_deleted=0', [$id, $u['user_id']])->fetch();
    if (!$item) go('teacher/questions.php');
    foreach (q('SELECT * FROM options WHERE question_id=? ORDER BY option_id', [$id])->fetchAll() as $i => $o) { $options[$i] = $o['option_text']; if ($o['is_correct']) $answer = $i; }
    if (q('SELECT 1 FROM answers WHERE question_id=? LIMIT 1', [$id])->fetchColumn()) { flash('Students have already answered this question, so it cannot be changed.'); go('teacher/questions.php'); }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach (array_keys($item) as $k) if (isset($_POST[$k])) $item[$k] = post($k);
    $options = array_map(fn($v) => trim((string)$v), array_slice((array)($_POST['options'] ?? []), 0, 4)) + ['', '', '', ''];
    $answer = (int)post('answer');
    $filled = count(array_filter($options, 'strlen'));
    if ($item['subject'] === '' || $item['question_text'] === '' || $filled < 2 || ($options[$answer] ?? '') === ''
        || !is_numeric($item['marks']) || $item['marks'] <= 0 || $item['marks'] > 100 || !in_array($item['difficulty'], ['easy', 'medium', 'hard'], true)) {
        $error = 'Enter the subject, question, at least two options, marks, and choose a filled option as correct.';
    } else {
        $db->beginTransaction();
        $vals = [$item['subject'], $item['topic'], $item['difficulty'], $item['marks'], $item['question_text'], $item['explanation']];
        if ($id) { q('UPDATE questions SET subject=?,topic=?,difficulty=?,marks=?,question_text=?,explanation=? WHERE question_id=?', [...$vals, $id]); q('DELETE FROM options WHERE question_id=?', [$id]); $qid = $id; }
        else { q('INSERT INTO questions (subject,topic,difficulty,marks,question_text,explanation,created_by) VALUES (?,?,?,?,?,?,?)', [...$vals, $u['user_id']]); $qid = $db->lastInsertId(); }
        foreach ($options as $i => $text) if ($text !== '') q('INSERT INTO options (question_id,option_text,is_correct) VALUES (?,?,?)', [$qid, $text, (int)($i === $answer)]);
        $db->commit();
        flash('Question saved.'); go('teacher/questions.php');
    }
}
page_start($id ? 'Edit Question' : 'Add Question', 'Question Bank', ['teacher']); ?>
<h1><?= $id ? 'Edit' : 'Add' ?> Question</h1>
<form method="post" class="card">
  <?= csrf() ?>
  <?php if ($error): ?><p class="notice" role="alert"><?= e($error) ?></p><?php endif ?>
  <div class="row">
    <label>Subject <input name="subject" required value="<?= e($item['subject']) ?>"></label>
    <label>Topic <input name="topic" value="<?= e($item['topic']) ?>"></label>
    <label>Difficulty <select name="difficulty"><?php foreach (['easy', 'medium', 'hard'] as $d): ?><option value="<?= $d ?>" <?= $item['difficulty'] === $d ? 'selected' : '' ?>><?= ucfirst($d) ?></option><?php endforeach ?></select></label>
    <label>Marks <input name="marks" type="number" step="0.5" min="0.5" max="100" required value="<?= e($item['marks']) ?>"></label>
  </div>
  <label>Question <textarea name="question_text" required><?= e($item['question_text']) ?></textarea></label>
  <p>Select the radio button of the correct option. For true/false, fill only two.</p>
  <?php foreach (['A', 'B', 'C', 'D'] as $i => $letter): ?>
  <label>Option <?= $letter ?><br><span style="display:flex;align-items:center"><input type="radio" name="answer" value="<?= $i ?>" <?= $answer === $i ? 'checked' : '' ?> aria-label="Option <?= $letter ?> is correct"><input name="options[]" value="<?= e($options[$i]) ?>" <?= $i < 2 ? 'required' : '' ?>></span></label>
  <?php endforeach ?>
  <label>Explanation (optional) <textarea name="explanation"><?= e($item['explanation']) ?></textarea></label>
  <button>Save Question</button> <a class="btn outline" href="questions.php">Cancel</a>
</form>
<?php page_end();
