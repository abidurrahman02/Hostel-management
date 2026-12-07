<?php
require_once __DIR__ . '/../includes/bootstrap.php';

require_role('warden', 'admin');

if (is_post()) {
    check_csrf();
    try {
        update_complaint((int) ($_POST['complaint_id'] ?? 0), $_POST['status'] ?? '', $_POST['response'] ?? '');
        flash('success', 'Complaint updated.');
    } catch (RuleError $e) {
        flash('error', $e->getMessage());
    }
    redirect('warden/complaints.php');
}

$complaints = rows("SELECT c.*, u.name AS student_name, h.name AS hostel_name, r.number AS room_number
                    FROM complaints c
                    JOIN users u ON u.id = c.student_id
                    LEFT JOIN rooms r ON r.id = c.room_id
                    LEFT JOIN hostels h ON h.id = r.hostel_id
                    ORDER BY CASE c.status WHEN 'open' THEN 0 WHEN 'in_progress' THEN 1 ELSE 2 END,
                             c.created_at DESC");

$title = 'Complaints';
require __DIR__ . '/../includes/header.php';
?>
<h1>Complaints &amp; maintenance</h1>
<?php foreach ($complaints as $c): ?>
  <div class="card complaint">
    <div class="row-between">
      <div><strong><?= h(ucfirst($c['category'])) ?></strong> · <?= h($c['student_name']) ?>
        <span class="muted"><?= $c['room_number'] ? h($c['hostel_name'] . ' · Room ' . $c['room_number']) : 'no room' ?>
          · <?= fmt_date($c['created_at']) ?></span></div>
      <?= pill($c['status']) ?>
    </div>
    <p><?= h($c['description']) ?></p>
    <form method="post" class="inline-form">
      <?= csrf_field() ?>
      <input type="hidden" name="complaint_id" value="<?= (int) $c['id'] ?>">
      <select name="status">
        <?php foreach (['open', 'in_progress', 'resolved'] as $s): ?>
          <option value="<?= $s ?>" <?= $c['status'] === $s ? 'selected' : '' ?>><?= ucfirst(str_replace('_', ' ', $s)) ?></option>
        <?php endforeach; ?>
      </select>
      <input name="response" placeholder="Response to student" value="<?= h($c['response'] ?? '') ?>">
      <button class="btn btn-small btn-primary">Update</button>
    </form>
  </div>
<?php endforeach; ?>
<?php if (!$complaints): ?><p class="muted">No complaints.</p><?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
