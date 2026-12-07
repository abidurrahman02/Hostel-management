<?php
require_once __DIR__ . '/../includes/bootstrap.php';

$me = require_role('student');

if (is_post()) {
    check_csrf();
    try {
        submit_complaint((int) $me['id'], $_POST['category'] ?? '', $_POST['description'] ?? '');
        flash('success', "Complaint submitted. You'll be notified when it's updated.");
    } catch (RuleError $e) {
        flash('error', $e->getMessage());
    }
    redirect('student/complaints.php');
}

$complaints = rows('SELECT * FROM complaints WHERE student_id = ? ORDER BY created_at DESC, id DESC', [$me['id']]);

$title = 'Complaints';
require __DIR__ . '/../includes/header.php';
?>
<h1>Complaints &amp; maintenance</h1>
<div class="grid-2">
  <div class="card">
    <h2>Report a problem</h2>
    <form method="post">
      <?= csrf_field() ?>
      <label>Category
        <select name="category">
          <?php foreach (COMPLAINT_CATEGORIES as $c): ?><option value="<?= $c ?>"><?= ucfirst($c) ?></option><?php endforeach; ?>
        </select>
      </label>
      <label>Description <textarea name="description" rows="4" required minlength="10"></textarea></label>
      <button class="btn btn-primary">Submit</button>
    </form>
  </div>
  <div>
    <h2>My reports</h2>
    <?php foreach ($complaints as $c): ?>
      <div class="card complaint">
        <div class="row-between"><strong><?= h(ucfirst($c['category'])) ?></strong><?= pill($c['status']) ?></div>
        <p><?= h($c['description']) ?></p>
        <?php if ($c['response']): ?><p class="response">Warden: <?= h($c['response']) ?></p><?php endif; ?>
        <div class="muted"><?= fmt_date($c['created_at']) ?></div>
      </div>
    <?php endforeach; ?>
    <?php if (!$complaints): ?><p class="muted">You haven't reported anything yet.</p><?php endif; ?>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
