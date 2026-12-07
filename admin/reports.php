<?php
require_once __DIR__ . '/../includes/bootstrap.php';

require_role('admin');
$hostels = hostels_with_occupancy();
$applications = [];
foreach (['pending', 'approved', 'rejected'] as $s) {
    $applications[$s] = (int) value('SELECT COUNT(*) FROM applications WHERE status = ?', [$s]);
}
$complaints = [];
foreach (['open', 'in_progress', 'resolved'] as $s) {
    $complaints[$s] = (int) value('SELECT COUNT(*) FROM complaints WHERE status = ?', [$s]);
}
$byCategory = rows('SELECT category, COUNT(*) AS total FROM complaints GROUP BY category ORDER BY total DESC');
$students = (int) value("SELECT COUNT(*) FROM users WHERE role = 'student'");
$residents = (int) value('SELECT COUNT(*) FROM allocations WHERE active = 1');
$visits = (int) value('SELECT COUNT(*) FROM visitors');

$title = 'Reports';
require __DIR__ . '/../includes/header.php';
?>
<div class="row-between">
  <h1>Reports &amp; analytics</h1>
  <a class="btn" href="export.php">⬇ Export occupancy (CSV)</a>
</div>
<section class="stats">
  <div class="card stat"><span><?= $students ?></span>Registered students</div>
  <div class="card stat"><span><?= $residents ?></span>Current residents</div>
  <div class="card stat"><span><?= $applications['pending'] ?></span>Pending applications</div>
  <div class="card stat"><span><?= $visits ?></span>Visits logged</div>
</section>

<h2>Occupancy by hostel</h2>
<div class="card table-wrap">
<table>
  <thead><tr><th>Hostel</th><th>For</th><th>Open rooms</th><th>Beds</th><th>Occupied</th><th>Rate</th></tr></thead>
  <tbody>
  <?php foreach ($hostels as $hst): $rate = percent($hst['occupied'], $hst['capacity']); ?>
    <tr><td><?= h($hst['name']) ?></td><td><?= h($hst['gender']) ?></td><td><?= $hst['rooms'] ?></td>
        <td><?= $hst['capacity'] ?></td><td><?= $hst['occupied'] ?></td>
        <td class="rate"><div class="bar"><span style="width: <?= $rate ?>%"></span></div><?= $rate ?>%</td></tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>

<div class="grid-2 gap-top">
  <div class="card">
    <h2>Applications</h2>
    <?php $total = max(1, array_sum($applications)); ?>
    <?php foreach ($applications as $s => $count): ?>
      <div class="hbar"><span class="label"><?= ucfirst($s) ?></span>
        <div class="bar"><span class="bar-<?= $s ?>" style="width: <?= percent($count, $total) ?>%"></span></div>
        <span><?= $count ?></span></div>
    <?php endforeach; ?>
  </div>
  <div class="card">
    <h2>Complaints by category</h2>
    <?php $most = max(1, ...array_map('intval', array_column($byCategory, 'total') ?: [1])); ?>
    <?php foreach ($byCategory as $c): ?>
      <div class="hbar"><span class="label"><?= h(ucfirst($c['category'])) ?></span>
        <div class="bar"><span style="width: <?= percent((int) $c['total'], $most) ?>%"></span></div>
        <span><?= (int) $c['total'] ?></span></div>
    <?php endforeach; ?>
    <?php if (!$byCategory): ?><p class="muted">No complaints yet.</p><?php endif; ?>
    <p class="muted"><?= $complaints['open'] ?> open · <?= $complaints['in_progress'] ?> in progress · <?= $complaints['resolved'] ?> resolved</p>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
