<?php
require_once __DIR__ . '/includes/bootstrap.php';

$form = $_POST;
if (is_post()) {
    check_csrf();
    try {
        register_student($form);
        flash('success', 'Account created. You can sign in now.');
        redirect('login.php');
    } catch (RuleError $e) {
        flash('error', $e->getMessage());
        // fall through and show the form again with the values typed so far
    }
}

$title = 'Register';
require __DIR__ . '/includes/header.php';
$v = fn (string $key) => h($form[$key] ?? '');
?>
<div class="auth">
  <div class="card auth-card wide">
    <h1>Create a student account</h1>
    <form method="post" class="grid-2">
      <?= csrf_field() ?>
      <label>Full name <input name="name" value="<?= $v('name') ?>" required></label>
      <label>Student ID <input name="student_id" value="<?= $v('student_id') ?>" required></label>
      <label>Email <input type="email" name="email" value="<?= $v('email') ?>" required></label>
      <label>Phone <input name="phone" value="<?= $v('phone') ?>"></label>
      <label>Department <input name="department" value="<?= $v('department') ?>"></label>
      <label>Gender
        <select name="gender" required>
          <option value="">Select…</option>
          <option value="male" <?= ($form['gender'] ?? '') === 'male' ? 'selected' : '' ?>>Male</option>
          <option value="female" <?= ($form['gender'] ?? '') === 'female' ? 'selected' : '' ?>>Female</option>
        </select>
      </label>
      <label>Password <input type="password" name="password" required minlength="6"></label>
      <label>Confirm password <input type="password" name="confirm" required></label>
      <div class="span-2"><button class="btn btn-primary btn-block">Create account</button></div>
    </form>
    <p class="muted center">Already registered? <a href="login.php">Sign in</a></p>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
