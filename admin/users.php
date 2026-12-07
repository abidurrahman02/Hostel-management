<?php
require_once __DIR__ . '/../includes/bootstrap.php';

$me = require_role('admin');

if (is_post()) {
    check_csrf();
    if (($_POST['action'] ?? '') === 'create_staff') {
        $email = strtolower(trim($_POST['email'] ?? ''));
        $role = $_POST['role'] ?? '';
        if (!in_array($role, ['warden', 'admin'], true) || !filter_var($email, FILTER_VALIDATE_EMAIL)
            || strlen($_POST['password'] ?? '') < 6) {
            flash('error', 'Enter a name, valid email, role and a password of 6+ characters.');
        } elseif (value('SELECT 1 FROM users WHERE email = ?', [$email])) {
            flash('error', 'That email is already in use.');
        } else {
            create_user(trim($_POST['name'] ?? '') ?: $email, $email, $_POST['password'], $role);
            flash('success', ucfirst($role) . " account created for $email.");
        }
    } else {
        $user = row('SELECT * FROM users WHERE id = ?', [(int) ($_POST['user_id'] ?? 0)]);
        if (!$user) {
            flash('error', 'User not found.');
        } elseif ((int) $user['id'] === (int) $me['id']) {
            flash('error', 'You cannot deactivate your own account.');
        } else {
            q('UPDATE users SET is_active = ? WHERE id = ?', [$user['is_active'] ? 0 : 1, $user['id']]);
            flash('success', $user['name'] . ($user['is_active'] ? ' deactivated.' : ' activated.'));
        }
    }
    redirect('admin/users.php');
}

$role = $_GET['role'] ?? '';
$sql = "SELECT u.*, h.name AS hostel_name, r.number AS room_number FROM users u
        LEFT JOIN allocations a ON a.student_id = u.id AND a.active = 1
        LEFT JOIN rooms r ON r.id = a.room_id
        LEFT JOIN hostels h ON h.id = r.hostel_id";
$params = [];
if (in_array($role, ['student', 'warden', 'admin'], true)) {
    $sql .= ' WHERE u.role = ?';
    $params[] = $role;
}
$users = rows($sql . ' ORDER BY u.role, u.name', $params);

$title = 'Users';
require __DIR__ . '/../includes/header.php';
?>
<h1>Users</h1>
<div class="card form-card">
  <h2>Create a staff account</h2>
  <form method="post" class="grid-2">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="create_staff">
    <label>Name <input name="name" required></label>
    <label>Email <input type="email" name="email" required></label>
    <label>Role <select name="role"><option value="warden">Warden</option><option value="admin">Admin</option></select></label>
    <label>Password <input type="password" name="password" minlength="6" required></label>
    <div class="span-2"><button class="btn btn-primary">Create account</button></div>
  </form>
</div>

<div class="tabs gap-top">
  <?php foreach (['' => 'All', 'student' => 'Students', 'warden' => 'Wardens', 'admin' => 'Admins'] as $r => $label): ?>
    <a href="?role=<?= $r ?>" class="<?= $role === $r ? 'active' : '' ?>"><?= $label ?></a>
  <?php endforeach; ?>
</div>
<div class="card table-wrap">
<table>
  <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Student ID</th><th>Room</th><th>Status</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($users as $u): ?>
    <tr class="<?= $u['is_active'] ? '' : 'dim' ?>">
      <td><?= h($u['name']) ?></td><td><?= h($u['email']) ?></td><td><?= h($u['role']) ?></td>
      <td><?= h($u['student_id'] ?: '—') ?></td>
      <td><?= $u['room_number'] ? h($u['hostel_name'] . ' · Room ' . $u['room_number']) : '—' ?></td>
      <td><?= $u['is_active'] ? 'Active' : 'Deactivated' ?></td>
      <td><?php if ((int) $u['id'] !== (int) $me['id']): ?>
        <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="toggle">
          <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
          <button class="btn btn-small"><?= $u['is_active'] ? 'Deactivate' : 'Activate' ?></button></form>
      <?php endif; ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
