<?php require 'includes/app.php';
$u = require_role();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old = (string)($_POST['current'] ?? ''); $new = (string)($_POST['new'] ?? '');
    if (!password_verify($old, $u['password_hash'])) flash('Current password is wrong.');
    elseif (strlen($new) < 8) flash('New password must be at least 8 characters.');
    elseif ($new !== ($_POST['confirm'] ?? '')) flash('New passwords do not match.');
    else { q('UPDATE users SET password_hash=? WHERE user_id=?', [password_hash($new, PASSWORD_DEFAULT), $u['user_id']]); flash('Password updated.'); }
    go('password.php');
}
page_start('Change Password', 'Change Password'); ?>
<h1>Change Password</h1>
<form method="post" class="card narrow" style="max-width:460px;margin:0">
  <?= csrf() ?>
  <label>Current password <input type="password" name="current" required></label>
  <label>New password <input type="password" name="new" minlength="8" required></label>
  <label>Confirm new password <input type="password" name="confirm" minlength="8" required></label>
  <button>Update Password</button>
</form>
<?php page_end();
