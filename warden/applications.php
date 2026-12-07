<?php
require_once __DIR__ . '/../includes/bootstrap.php';

require_role('warden', 'admin');
$status = $_GET['status'] ?? 'pending';
$sql = "SELECT a.*, u.name AS student_name, u.student_id AS student_code, u.department,
               h.name AS hostel_name, r.number AS room_number
        FROM applications a
        JOIN users u ON u.id = a.student_id
        LEFT JOIN rooms r ON r.id = a.room_id
        LEFT JOIN hostels h ON h.id = r.hostel_id";
$params = [];
if (in_array($status, ['pending', 'approved', 'rejected'], true)) {
    $sql .= ' WHERE a.status = ?';
    $params[] = $status;
}
$applications = rows($sql . ' ORDER BY a.created_at DESC, a.id DESC', $params);

$title = 'Applications';
require __DIR__ . '/../includes/header.php';
?>
<h1>Hostel applications</h1>
<div class="tabs">
  <?php foreach (['pending', 'approved', 'rejected', 'all'] as $s): ?>
    <a href="?status=<?= $s ?>" class="<?= $status === $s ? 'active' : '' ?>"><?= ucfirst($s) ?></a>
  <?php endforeach; ?>
</div>
<div class="card table-wrap">
<table>
  <thead><tr><th>Student</th><th>ID</th><th>Wants</th><th>Budget</th><th>Habits</th><th>Submitted</th><th>Status</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($applications as $a): ?>
    <tr>
      <td><?= h($a['student_name']) ?><div class="muted"><?= h($a['department']) ?></div></td>
      <td><?= h($a['student_code']) ?></td>
      <td><?= h(ucfirst($a['preferred_type'])) ?>, floor <?= (int) $a['preferred_floor'] ?><?= $a['needs_ac'] ? ', AC' : '' ?></td>
      <td><?= taka((int) $a['max_budget']) ?></td>
      <td><?= h($a['sleep_schedule']) ?> sleeper, <?= h($a['study_style']) ?></td>
      <td><?= fmt_date($a['created_at']) ?></td>
      <td><?= pill($a['status']) ?>
        <?php if ($a['room_number']): ?><div class="muted"><?= h($a['hostel_name'] . ' · Room ' . $a['room_number']) ?></div><?php endif; ?></td>
      <td><a class="btn btn-small" href="review.php?id=<?= (int) $a['id'] ?>"><?= $a['status'] === 'pending' ? 'Review' : 'View' ?></a></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$applications): ?><tr><td colspan="8" class="muted">No applications here.</td></tr><?php endif; ?>
  </tbody>
</table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
