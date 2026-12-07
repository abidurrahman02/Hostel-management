<?php
require_once __DIR__ . '/../includes/bootstrap.php';

require_role('warden', 'admin');

if (is_post()) {
    check_csrf();
    try {
        $ended = end_allocation((int) ($_POST['allocation_id'] ?? 0));
        flash('success', "{$ended['name']} has checked out of {$ended['room']}.");
    } catch (RuleError $e) {
        flash('error', $e->getMessage());
    }
    redirect('warden/rooms.php');
}

$hostels = hostels_with_occupancy();

$title = 'Occupancy';
require __DIR__ . '/../includes/header.php';
?>
<h1>Room occupancy</h1>
<p class="muted">
  <span class="legend legend-free"></span> free
  <span class="legend legend-partial"></span> partly filled
  <span class="legend legend-full"></span> full
  <span class="legend legend-closed"></span> closed
</p>
<?php foreach ($hostels as $hostel): ?>
  <h2><?= h($hostel['name']) ?> <span class="muted">· <?= $hostel['occupied'] ?>/<?= $hostel['capacity'] ?> beds</span></h2>
  <div class="room-grid">
    <?php foreach (rooms_in_hostel((int) $hostel['id']) as $room):
        $state = !$room['is_active'] ? 'closed' : ($room['vacancies'] === 0 ? 'full' : ($room['occupied'] === 0 ? 'free' : 'partial')); ?>
      <details class="room room-<?= $state ?>">
        <summary><strong><?= h($room['number']) ?></strong><span><?= $room['occupied'] ?>/<?= $room['capacity'] ?></span></summary>
        <div class="room-detail">
          <div class="tags"><?= room_tags($room) ?></div>
          <?php $occupants = room_occupants($room['id']); ?>
          <?php foreach ($occupants as $o): ?>
            <div class="row-between">
              <span><?= h($o['name']) ?></span>
              <form method="post" onsubmit="return confirm('Check this resident out of the room?')">
                <?= csrf_field() ?>
                <input type="hidden" name="allocation_id" value="<?= (int) $o['allocation_id'] ?>">
                <button class="btn btn-small">Check out</button>
              </form>
            </div>
          <?php endforeach; ?>
          <?php if (!$occupants): ?><span class="muted">Empty</span><?php endif; ?>
        </div>
      </details>
    <?php endforeach; ?>
  </div>
<?php endforeach; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
