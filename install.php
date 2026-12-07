<?php
/**
 * One-click setup for XAMPP: creates the tables and loads demo data.
 * Open http://localhost/hostel-management/install.php once, then delete this file.
 */

require_once __DIR__ . '/database/seed.php';

try {
    $message = seed_database();
    $ok = true;
} catch (Throwable $e) {
    $message = $e->getMessage();
    $ok = false;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Install · Smart Hostel</title>
  <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<main class="content">
  <div class="auth">
    <div class="card auth-card wide">
      <h1>Smart Hostel setup</h1>
      <div class="flash flash-<?= $ok ? 'success' : 'error' ?>"><?= h($message) ?></div>
      <?php if ($ok): ?>
        <p>Demo logins:</p>
        <ul>
          <li>Student: <code>abidur@student.test</code> / <code>student123</code></li>
          <li>Warden: <code>warden@hostel.test</code> / <code>warden123</code></li>
          <li>Admin: <code>admin@hostel.test</code> / <code>admin123</code></li>
        </ul>
        <p class="muted">For security, delete <code>install.php</code> after setup.</p>
        <a class="btn btn-primary" href="login.php">Go to sign in</a>
      <?php else: ?>
        <p>Check that MySQL is running in XAMPP, that the database <code>hostel_db</code> exists,
           and that the settings in <code>config.php</code> are correct.</p>
      <?php endif; ?>
    </div>
  </div>
</main>
</body>
</html>
