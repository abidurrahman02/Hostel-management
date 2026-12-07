<?php
require_once __DIR__ . '/../includes/bootstrap.php';

require_role('warden', 'admin');
$hostels = hostels_with_occupancy();
$stats = [
    'pending' => (int) value("SELECT COUNT(*) FROM applications WHERE status = 'pending'"),
    'open_complaints' => (int) value("SELECT COUNT(*) FROM complaints WHERE status <> 'resolved'"),
    'visitors_inside' => (int) value('SELECT COUNT(*) FROM visitors WHERE check_out IS NULL'),
    'residents' => (int) value('SELECT COUNT(*) FROM allocations WHERE active = 1'),
    'beds' => array_sum(array_column($hostels, 'capacity')),
];
$pending = rows("SELECT a.*, u.name AS student_name FROM applications a JOIN users u ON u.id = a.student_id
                 WHERE a.status = 'pending' ORDER BY a.created_at LIMIT 5");

$title = 'Overview';
require __DIR__ . '/../includes/header.php';
?>
<h1>Hostel overview</h1>
<section class="stats">
  <a class="card stat" href="applications.php"><span><?= $stats['pending'] ?></span>Pending applications</a>
  <div class="card stat"><span><?= $stats['residents'] ?>/<?= $stats['beds'] ?></span>Beds occupied</div>
  <a class="card stat" href="complaints.php"><span><?= $stats['open_complaints'] ?></span>Open complaints</a>
  <a class="card stat" href="visitors.php"><span><?= $stats['visitors_inside'] ?></span>Visitors inside</a>
</section>

<h2>Occupancy</h2>
<div class="grid">
  <?php foreach ($hostels as $hostel): ?>
    <div class="card">
      <div class="row-between"><strong><?= h($hostel['name']) ?></strong><span class="tag"><?= h($hostel['gender']) ?></span></div>
      <div class="big"><?= percent($hostel['occupied'], $hostel['capacity']) ?>%
        <span class="muted"><?= $hostel['occupied'] ?> of <?= $hostel['capacity'] ?> beds</span></div>
      <?= occupancy_bar($hostel['occupied'], $hostel['capacity']) ?>
    </div>
  <?php endforeach; ?>
</div>

<h2>Waiting for review</h2>
<div class="card list">
  <?php foreach ($pending as $a): ?>
    <a class="list-item link" href="review.php?id=<?= (int) $a['id'] ?>">
      <span><strong><?= h($a['student_name']) ?></strong> · <?= h($a['preferred_type']) ?> room,
        floor <?= (int) $a['preferred_floor'] ?>, <?= taka((int) $a['max_budget']) ?></span>
      <span class="muted"><?= fmt_date($a['created_at']) ?> →</span>
    </a>
  <?php endforeach; ?>
  <?php if (!$pending): ?><p class="muted">No pending applications. 🎉</p><?php endif; ?>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
