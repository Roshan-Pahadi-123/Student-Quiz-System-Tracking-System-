<?php require '../includes/app.php';
$u = require_role('teacher');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    q('UPDATE questions SET is_deleted=1 WHERE question_id=? AND created_by=?', [(int)post('delete'), $u['user_id']]);
    flash('Question deleted.'); go('teacher/questions.php');
}
$where = 'created_by=? AND is_deleted=0'; $args = [$u['user_id']]; $f = [];
foreach (['subject', 'topic', 'difficulty'] as $k) {
    $f[$k] = is_string($_GET[$k] ?? null) ? $_GET[$k] : '';
    if ($f[$k] !== '') { $where .= " AND $k=?"; $args[] = $f[$k]; }
}
$rows = q("SELECT * FROM questions WHERE $where ORDER BY question_id", $args)->fetchAll();
page_start('Question Bank', 'Question Bank', ['leaderboard', 'teacher']); ?>
<h1>Question Bank</h1>
<form class="row">
  <?php foreach ($f as $k => $sel): ?>
  <label><?= ucfirst($k) ?> <select name="<?= $k ?>" onchange="this.form.submit()"><option value="">All</option>
    <?php foreach (q("SELECT DISTINCT $k FROM questions WHERE created_by=? AND is_deleted=0 AND $k IS NOT NULL AND $k <> '' ORDER BY 1", [$u['user_id']])->fetchAll(PDO::FETCH_COLUMN) as $v): ?>
    <option <?= $sel === $v ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach ?></select></label>
  <?php endforeach ?>
</form>
<p><a class="btn" href="question_form.php">+ Add Question</a></p>
<section class="card"><h2><?= count($rows) ?> questions</h2><div class="table-wrap"><table>
<tr><th>Question</th><th>Subject</th><th>Topic</th><th>Difficulty</th><th>Actions</th></tr>
<?php foreach ($rows as $r): ?>
<tr><td><?= e($r['question_text']) ?></td><td><?= e($r['subject']) ?></td><td><?= e($r['topic']) ?></td><td><?= e(ucfirst($r['difficulty'])) ?></td>
<td><a class="btn small outline" href="question_form.php?id=<?= $r['question_id'] ?>">Edit</a>
<form method="post" onsubmit="return confirm('Delete this question?')"><?= csrf() ?><button class="small outline" name="delete" value="<?= $r['question_id'] ?>">Delete</button></form></td></tr>
<?php endforeach ?>
</table></div></section>
<?php page_end();
