<?php
/**
 * Page header and sidebar. Set $title before including this file.
 * @var string $title
 */
$me = current_user();
$here = basename($_SERVER['SCRIPT_NAME'] ?? '');
$section = basename(dirname($_SERVER['SCRIPT_NAME'] ?? ''));
$active = fn (string $dir, string $file) => ($section === $dir && $here === $file) ? 'active' : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= h($title ?? 'Smart Hostel') ?> · Smart Hostel</title>
  <link rel="stylesheet" href="<?= h(url('assets/style.css')) ?>">
</head>
<body class="<?= $me ? 'with-sidebar' : '' ?>">
<?php if ($me): ?>
  <aside class="sidebar">
    <div class="brand">🏠 Smart Hostel</div>
    <div class="role-tag"><?= h(ucfirst($me['role'])) ?></div>
    <nav>
      <?php if ($me['role'] === 'student'): ?>
        <a href="<?= h(url('student/dashboard.php')) ?>" class="<?= $active('student', 'dashboard.php') ?>">Dashboard</a>
        <a href="<?= h(url('student/apply.php')) ?>" class="<?= $active('student', 'apply.php') ?>">Apply for a room</a>
        <a href="<?= h(url('student/complaints.php')) ?>" class="<?= $active('student', 'complaints.php') ?>">Complaints</a>
      <?php else: ?>
        <a href="<?= h(url('warden/dashboard.php')) ?>" class="<?= $active('warden', 'dashboard.php') ?>">Overview</a>
        <a href="<?= h(url('warden/applications.php')) ?>" class="<?= ($section === 'warden' && in_array($here, ['applications.php', 'review.php'], true)) ? 'active' : '' ?>">Applications</a>
        <a href="<?= h(url('warden/rooms.php')) ?>" class="<?= $active('warden', 'rooms.php') ?>">Occupancy</a>
        <a href="<?= h(url('warden/complaints.php')) ?>" class="<?= $active('warden', 'complaints.php') ?>">Complaints</a>
        <a href="<?= h(url('warden/visitors.php')) ?>" class="<?= $active('warden', 'visitors.php') ?>">Visitor log</a>
        <?php if ($me['role'] === 'admin'): ?>
          <div class="nav-section">Administration</div>
          <a href="<?= h(url('admin/reports.php')) ?>" class="<?= $active('admin', 'reports.php') ?>">Reports</a>
          <a href="<?= h(url('admin/rooms.php')) ?>" class="<?= $active('admin', 'rooms.php') ?>">Hostels &amp; rooms</a>
          <a href="<?= h(url('admin/users.php')) ?>" class="<?= $active('admin', 'users.php') ?>">Users</a>
        <?php endif; ?>
      <?php endif; ?>
      <?php $unread = unread_count((int) $me['id']); ?>
      <a href="<?= h(url('notifications.php')) ?>" class="<?= $here === 'notifications.php' ? 'active' : '' ?>">
        Notifications <?php if ($unread): ?><span class="count"><?= $unread ?></span><?php endif; ?></a>
    </nav>
    <div class="me">
      <strong><?= h($me['name']) ?></strong>
      <span><?= h($me['email']) ?></span>
      <a href="<?= h(url('logout.php')) ?>">Log out</a>
    </div>
  </aside>
<?php endif; ?>
  <main class="content">
    <?php foreach (take_flashes() as [$type, $message]): ?>
      <div class="flash flash-<?= h($type) ?>"><?= h($message) ?></div>
    <?php endforeach; ?>
