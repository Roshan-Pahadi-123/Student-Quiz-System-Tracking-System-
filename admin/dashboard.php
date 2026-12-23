<?php require '../includes/app.php';
require_role('admin');
$n = fn($sql) => q($sql)->fetchColumn();
page_start('Admin Dashboard', 'Dashboard', ['leaderboard']); ?>
<h1>Admin Dashboard</h1>
<?php stats([
  'Students' => $n("SELECT COUNT(*) FROM users WHERE role='student'"),
  'Teachers' => $n("SELECT COUNT(*) FROM users WHERE role='teacher'"),
  'Classes' => $n('SELECT COUNT(*) FROM classes'),
  'Quizzes' => $n('SELECT COUNT(*) FROM quizzes'),
]); ?>
<section class="card"><h2>Recent activity</h2><div class="table-wrap"><table>
<tr><th>User</th><th>Event</th><th>Time</th></tr>
<?php foreach (q('SELECT u.full_name, a.event, a.created_at FROM activity a JOIN users u USING (user_id) ORDER BY a.activity_id DESC LIMIT 10') as $r): ?>
<tr><td><?= e($r['full_name']) ?></td><td><?= e($r['event']) ?></td><td><?= e($r['created_at']) ?></td></tr>
<?php endforeach ?>
</table></div></section>
<?php page_end();
