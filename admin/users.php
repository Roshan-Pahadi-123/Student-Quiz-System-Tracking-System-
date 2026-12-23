<?php require '../includes/app.php';
$me = require_role('admin');

function save_user(string $name, string $email, string $role, string $pass): bool {
    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || !in_array($role, ['admin', 'teacher', 'student'], true) || strlen($pass) < 8) return false;
    try { q('INSERT INTO users (full_name,email,password_hash,role,created_at) VALUES (?,?,?,?,NOW())', [$name, $email, password_hash($pass, PASSWORD_DEFAULT), $role]); }
    catch (PDOException $ex) { return false; }
    return true;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $do = post('do'); $id = (int)post('id');
    if ($do === 'add') {
        flash(save_user(post('name'), post('email'), post('role'), post('password')) ? 'User added.' : 'Not added: check the email (must be unused) and use a password of 8+ characters.');
    } elseif ($do === 'edit') {
        $role = post('role');
        if ($id === (int)$me['user_id']) $role = 'admin';
        if (post('name') !== '' && filter_var(post('email'), FILTER_VALIDATE_EMAIL) && in_array($role, ['admin', 'teacher', 'student'], true)) {
            try {
                q('UPDATE users SET full_name=?, email=?, role=? WHERE user_id=?', [post('name'), post('email'), $role, $id]);
                if (strlen(post('password')) >= 8) q('UPDATE users SET password_hash=? WHERE user_id=?', [password_hash(post('password'), PASSWORD_DEFAULT), $id]);
                flash('User updated.');
            } catch (PDOException $ex) { flash('That email is already used.'); }
        } else flash('Name and a valid email are required.');
    } elseif ($do === 'import' && is_uploaded_file($_FILES['csv']['tmp_name'] ?? '')) {
        $f = fopen($_FILES['csv']['tmp_name'], 'r'); $ok = $bad = 0;
        while (($r = fgetcsv($f, 1000, ',', '"', '')) !== false) {
            if (strtolower(trim($r[0] ?? '')) === 'name') continue;
            save_user(trim($r[0] ?? ''), trim($r[1] ?? ''), 'student', trim($r[2] ?? '')) ? $ok++ : $bad++;
        }
        flash("Imported $ok students, skipped $bad rows.");
    } elseif ($id && $id !== (int)$me['user_id']) {
        if ($do === 'toggle') q('UPDATE users SET is_active=1-is_active WHERE user_id=?', [$id]);
        if ($do === 'delete') {
            try { q('DELETE FROM users WHERE user_id=?', [$id]); flash('User deleted.'); }
            catch (PDOException $ex) { flash('This teacher owns questions or quizzes. Deactivate the account instead.'); }
        }
    }
    go('admin/users.php');
}
$edit = isset($_GET['edit']) ? q('SELECT * FROM users WHERE user_id=?', [(int)$_GET['edit']])->fetch() : null;
page_start('User Management', 'Users', ['leaderboard', 'teacher']); ?>
<h1>User Management</h1>
<form method="post" class="card">
  <?= csrf() ?><input type="hidden" name="do" value="<?= $edit ? 'edit' : 'add' ?>"><input type="hidden" name="id" value="<?= e($edit['user_id'] ?? '') ?>">
  <h2><?= $edit ? 'Edit user' : 'Add user' ?></h2>
  <div class="row">
    <label>Name <input name="name" required value="<?= e($edit['full_name'] ?? '') ?>"></label>
    <label>Email <input name="email" type="email" required value="<?= e($edit['email'] ?? '') ?>"></label>
    <label>Role <select name="role"><?php foreach (['student', 'teacher', 'admin'] as $r): ?><option <?= ($edit['role'] ?? '') === $r ? 'selected' : '' ?>><?= $r ?></option><?php endforeach ?></select></label>
    <label><?= $edit ? 'New password (optional)' : 'Password' ?> <input name="password" type="password" minlength="8" <?= $edit ? '' : 'required' ?> autocomplete="new-password"></label>
  </div>
  <button><?= $edit ? 'Save user' : '+ Add User' ?></button>
</form>
<form method="post" enctype="multipart/form-data" class="card">
  <?= csrf() ?><input type="hidden" name="do" value="import">
  <label>Import students from CSV (columns: name, email, password) <input type="file" name="csv" accept=".csv" required></label>
  <button class="outline">Import CSV</button>
</form>
<section class="card"><h2>Accounts</h2><div class="table-wrap"><table>
<tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Actions</th></tr>
<?php foreach (q('SELECT * FROM users ORDER BY role, full_name') as $r): ?>
<tr><td><?= e($r['full_name']) ?></td><td><?= e($r['email']) ?></td><td><?= e(ucfirst($r['role'])) ?></td><td><?= $r['is_active'] ? 'Active' : 'Inactive' ?></td>
<td><a class="btn small outline" href="?edit=<?= $r['user_id'] ?>">Edit</a>
<?php if ($r['user_id'] != $me['user_id']): ?>
  <form method="post"><?= csrf() ?><input type="hidden" name="id" value="<?= $r['user_id'] ?>">
    <button class="small outline" name="do" value="toggle"><?= $r['is_active'] ? 'Deactivate' : 'Activate' ?></button>
    <button class="small outline" name="do" value="delete" onclick="return confirm('Delete this user and their attempts?')">Delete</button></form>
<?php endif ?></td></tr>
<?php endforeach ?>
</table></div></section>
<?php page_end();
