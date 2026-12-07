<?php
require_once __DIR__ . '/../includes/bootstrap.php';

$me = require_role('student');
$allocation = current_allocation((int) $me['id']);
$application = row('SELECT * FROM applications WHERE student_id = ? ORDER BY created_at DESC, id DESC LIMIT 1', [$me['id']]);
$recommendations = [];
if ($application && $application['status'] === 'pending') {
    $application['student_gender'] = $me['gender'];
    $recommendations = recommend_rooms($application, 3);
}
$roommates = $allocation
    ? array_filter(room_occupants((int) $allocation['room_id']), fn ($o) => (int) $o['id'] !== (int) $me['id'])
    : [];
$hostels = array_filter(hostels_with_occupancy(), fn ($h) => $h['gender'] === $me['gender']);
$complaints = rows('SELECT * FROM complaints WHERE student_id = ? ORDER BY created_at DESC LIMIT 5', [$me['id']]);
$visitors = rows('SELECT * FROM visitors WHERE student_id = ? ORDER BY check_in DESC LIMIT 5', [$me['id']]);

$title = 'My hostel';
require __DIR__ . '/../includes/header.php';
?>
<h1>Welcome, <?= h(explode(' ', $me['name'])[0]) ?></h1>

<?php if ($allocation): ?>
  <div class="card highlight">
    <div class="muted">Your room</div>
    <h2><?= h($allocation['room']['label']) ?></h2>
    <div class="tags"><?= room_tags($allocation['room']) ?></div>
    <p class="muted">Since <?= fmt_date($allocation['start_date']) ?> ·
      Roommates: <?= h(implode(', ', array_column($roommates, 'name')) ?: 'none yet') ?></p>
  </div>
<?php elseif ($application && $application['status'] === 'pending'): ?>
  <div class="card highlight">
    <div class="row-between"><h2>Application under review</h2><?= pill('pending') ?></div>
    <p class="muted">Submitted <?= fmt_date($application['created_at']) ?> ·
      <?= h(ucfirst($application['preferred_type'])) ?> room, floor <?= (int) $application['preferred_floor'] ?>,
      budget <?= taka((int) $application['max_budget']) ?></p>
  </div>
  <?php if ($recommendations): ?>
    <h2>Rooms our AI suggests for you</h2>
    <p class="muted">Based on your preferences, your habits and the people already in each room. The warden makes the final decision.</p>
    <div class="grid">
      <?php foreach ($recommendations as $i => $rec) echo recommendation_card($rec, $i + 1); ?>
    </div>
  <?php endif; ?>
<?php else: ?>
  <div class="card highlight">
    <?php if ($application && $application['status'] === 'rejected'): ?>
      <div class="row-between"><h2>Your last application was not approved</h2><?= pill('rejected') ?></div>
      <?php if ($application['decision_note']): ?><p>Note from the warden: <?= h($application['decision_note']) ?></p><?php endif; ?>
    <?php else: ?>
      <h2>You don't have a room yet</h2>
    <?php endif; ?>
    <p class="muted">Tell us what you need and get AI-based room suggestions.</p>
    <a class="btn btn-primary" href="apply.php">Apply for a room</a>
  </div>
<?php endif; ?>

<h2>Room availability</h2>
<div class="grid">
  <?php foreach ($hostels as $hostel): ?>
    <div class="card">
      <strong><?= h($hostel['name']) ?></strong>
      <div class="big"><?= $hostel['capacity'] - $hostel['occupied'] ?> <span class="muted">beds free of <?= $hostel['capacity'] ?></span></div>
      <?= occupancy_bar($hostel['occupied'], $hostel['capacity']) ?>
    </div>
  <?php endforeach; ?>
</div>

<div class="grid-2 gap-top">
  <div>
    <h2>My complaints</h2>
    <div class="card list">
      <?php foreach ($complaints as $c): ?>
        <div class="list-item"><span><?= h(ucfirst($c['category'])) ?> — <?= h(mb_strimwidth($c['description'], 0, 52, '…')) ?></span><?= pill($c['status']) ?></div>
      <?php endforeach; ?>
      <?php if (!$complaints): ?><p class="muted">No complaints. <a href="complaints.php">Report a problem</a></p><?php endif; ?>
    </div>
  </div>
  <div>
    <h2>My visitors</h2>
    <div class="card list">
      <?php foreach ($visitors as $v): ?>
        <div class="list-item"><span><?= h($v['visitor_name']) ?> (<?= h($v['relation'] ?: 'visitor') ?>)</span><span class="muted"><?= fmt_date($v['check_in']) ?></span></div>
      <?php endforeach; ?>
      <?php if (!$visitors): ?><p class="muted">No visitors logged.</p><?php endif; ?>
    </div>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
