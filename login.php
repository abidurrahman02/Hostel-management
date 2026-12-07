<?php
require_once __DIR__ . '/includes/bootstrap.php';

if ($user = current_user()) {
    redirect(home_for($user));
}

if (is_post()) {
    check_csrf();
    $error = attempt_login($_POST['email'] ?? '', $_POST['password'] ?? '');
    if ($error) {
        flash('error', $error);
        redirect('login.php');
    }
    redirect(home_for(current_user()));
}

$title = 'Sign in';
require __DIR__ . '/includes/header.php';
?>
<div class="auth">
  <div class="card auth-card">
    <h1>🏠 Smart Hostel</h1>
    <p class="muted">AI-driven hostel &amp; room management</p>
    <form method="post">
      <?= csrf_field() ?>
      <label>Email <input type="email" name="email" required autofocus></label>
      <label>Password <input type="password" name="password" required></label>
      <button class="btn btn-primary btn-block">Sign in</button>
    </form>
    <p class="muted center">New student? <a href="register.php">Create an account</a></p>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
