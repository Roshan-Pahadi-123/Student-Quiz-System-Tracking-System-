<?php require '../includes/app.php';
require_role('admin');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)post('id'); $name = post('name'); $teacher = (int)post('teacher');
    $valid = q("SELECT 1 FROM users WHERE user_id=? AND role='teacher'", [$teacher])->fetchColumn();
    if ($name === '' || !$valid) { flash('Enter a class name and choose a teacher.'); go('admin/classes.php'); }
    if ($id) q('UPDATE classes SET class_name=?, teacher_id=? WHERE class_id=?', [$name, $teacher, $id]);
    else { q('INSERT INTO classes (class_name,teacher_id) VALUES (?,?)', [$name, $teacher]); $id = (int)$db->lastInsertId(); }
    q('DELETE FROM class_students WHERE class_id=?', [$id]);
    foreach ((array)($_POST['students'] ?? []) as $s)
        q("INSERT INTO class_students (class_id,student_id) SELECT ?, user_id FROM users WHERE user_id=? AND role='student'", [$id, (int)$s]);
    flash('Class saved.'); go('admin/classes.php');
}
$edit = isset($_GET['edit']) ? q('SELECT * FROM classes WHERE class_id=?', [(int)$_GET['edit']])->fetch() : null;
$in = $edit ? q('SELECT student_id FROM class_students WHERE class_id=?', [$edit['class_id']])->fetchAll(PDO::FETCH_COLUMN) : [];
page_start('Class Management', 'Classes', ['leaderboard', 'teacher']); ?>
<h1>Class Management</h1>
<form method="post" class="card">
  <?= csrf() ?><input type="hidden" name="id" value="<?= e($edit['class_id'] ?? '') ?>">
  <h2><?= $edit ? 'Edit class and assign students' : 'Create class' ?></h2>
  <div class="row">
    <label>Class name <input name="name" required value="<?= e($edit['class_name'] ?? '') ?>"></label>
    <label>Teacher in charge <select name="teacher"><?php foreach (q("SELECT * FROM users WHERE role='teacher' AND is_active=1") as $t): ?>
      <option value="<?= $t['user_id'] ?>" <?= ($edit['teacher_id'] ?? 0) == $t['user_id'] ? 'selected' : '' ?>><?= e($t['full_name']) ?></option><?php endforeach ?></select></label>
  </div>
  <fieldset><legend>Students</legend><?php foreach (q("SELECT * FROM users WHERE role='student' ORDER BY full_name") as $s): ?>
    <label class="check"><input type="checkbox" name="students[]" value="<?= $s['user_id'] ?>" <?= in_array($s['user_id'], $in) ? 'checked' : '' ?>><?= e($s['full_name']) ?> (<?= e($s['email']) ?>)</label>
  <?php endforeach ?></fieldset>
  <button><?= $edit ? 'Save class' : '+ Create Class' ?></button>
</form>
<section class="card"><h2>Classes</h2><div class="table-wrap"><table>
<tr><th>Class</th><th>Teacher in charge</th><th>Students</th><th>Actions</th></tr>
<?php foreach (q('SELECT c.*, u.full_name, (SELECT COUNT(*) FROM class_students s WHERE s.class_id=c.class_id) n FROM classes c JOIN users u ON u.user_id=c.teacher_id ORDER BY class_name') as $c): ?>
<tr><td><?= e($c['class_name']) ?></td><td><?= e($c['full_name']) ?></td><td><?= $c['n'] ?></td><td><a class="btn small outline" href="?edit=<?= $c['class_id'] ?>">Edit / Assign students</a></td></tr>
<?php endforeach ?>
</table></div></section>
<?php page_end();
