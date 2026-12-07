<?php
require_once __DIR__ . '/../includes/bootstrap.php';

require_role('admin');

if (is_post()) {
    check_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'add_hostel') {
        $name = trim($_POST['name'] ?? '');
        $gender = $_POST['gender'] ?? '';
        if ($name === '' || !in_array($gender, ['male', 'female'], true)) {
            flash('error', 'Enter a hostel name and choose who it is for.');
        } elseif (value('SELECT 1 FROM hostels WHERE name = ?', [$name])) {
            flash('error', 'A hostel with that name already exists.');
        } else {
            insert('hostels', ['name' => $name, 'gender' => $gender]);
            flash('success', "Hostel $name added.");
        }
    } elseif ($action === 'add_room') {
        $hostelId = int_input($_POST['hostel_id'] ?? null, 1);
        $number = trim($_POST['number'] ?? '');
        $type = $_POST['room_type'] ?? '';
        $floor = int_input($_POST['floor'] ?? null, 1, 6);
        $fee = int_input($_POST['monthly_fee'] ?? null, 500, 50000);
        if (!$hostelId || !value('SELECT 1 FROM hostels WHERE id = ?', [$hostelId]) || $number === ''
            || !in_array($type, ROOM_TYPES, true) || $floor === null || $fee === null) {
            flash('error', 'Please fill in every room field with valid values.');
        } elseif (value('SELECT 1 FROM rooms WHERE hostel_id = ? AND number = ?', [$hostelId, $number])) {
            flash('error', "Room $number already exists in that hostel.");
        } else {
            insert('rooms', ['hostel_id' => $hostelId, 'number' => $number, 'floor' => $floor,
                'room_type' => $type, 'capacity' => ROOM_CAPACITY[$type], 'monthly_fee' => $fee,
                'has_ac' => empty($_POST['has_ac']) ? 0 : 1,
                'attached_bath' => empty($_POST['attached_bath']) ? 0 : 1]);
            flash('success', "Room $number added.");
        }
    } elseif ($action === 'toggle_room') {
        $room = room_find((int) ($_POST['room_id'] ?? 0));
        if (!$room) {
            flash('error', 'Room not found.');
        } elseif ($room['is_active'] && $room['occupied']) {
            flash('error', 'Move the residents out before closing this room.');
        } else {
            q('UPDATE rooms SET is_active = ? WHERE id = ?', [$room['is_active'] ? 0 : 1, $room['id']]);
            flash('success', "Room {$room['number']} " . ($room['is_active'] ? 'closed.' : 'opened.'));
        }
    }
    redirect('admin/rooms.php');
}

$hostels = rows('SELECT * FROM hostels ORDER BY name');

$title = 'Hostels & rooms';
require __DIR__ . '/../includes/header.php';
?>
<h1>Hostels &amp; rooms</h1>
<div class="grid-2">
  <div class="card">
    <h2>Add a room</h2>
    <form method="post" class="grid-2">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="add_room">
      <label>Hostel <select name="hostel_id">
        <?php foreach ($hostels as $hst): ?><option value="<?= (int) $hst['id'] ?>"><?= h($hst['name']) ?></option><?php endforeach; ?>
      </select></label>
      <label>Room number <input name="number" required placeholder="e.g. 507"></label>
      <label>Floor <input type="number" name="floor" min="1" max="6" value="1"></label>
      <label>Type <select name="room_type">
        <?php foreach (ROOM_TYPES as $t): ?><option value="<?= $t ?>"><?= ucfirst($t) ?></option><?php endforeach; ?>
      </select></label>
      <label>Monthly fee (৳) <input type="number" name="monthly_fee" min="500" value="5000"></label>
      <div class="checks">
        <label class="check"><input type="checkbox" name="has_ac"> AC</label>
        <label class="check"><input type="checkbox" name="attached_bath"> Attached bath</label>
      </div>
      <div class="span-2"><button class="btn btn-primary">Add room</button></div>
    </form>
  </div>
  <div class="card">
    <h2>Add a hostel</h2>
    <form method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="add_hostel">
      <label>Name <input name="name" required></label>
      <label>For <select name="gender"><option value="male">Male students</option><option value="female">Female students</option></select></label>
      <button class="btn btn-primary">Add hostel</button>
    </form>
  </div>
</div>

<?php foreach ($hostels as $hst): $rooms = rooms_in_hostel((int) $hst['id']); ?>
  <h2><?= h($hst['name']) ?> <span class="muted">· <?= count($rooms) ?> rooms</span></h2>
  <div class="card table-wrap">
  <table>
    <thead><tr><th>Room</th><th>Floor</th><th>Type</th><th>Fee</th><th>AC</th><th>Bath</th><th>Occupied</th><th>Status</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rooms as $r): ?>
      <tr class="<?= $r['is_active'] ? '' : 'dim' ?>">
        <td><?= h($r['number']) ?></td><td><?= $r['floor'] ?></td><td><?= h($r['room_type']) ?></td>
        <td><?= taka($r['monthly_fee']) ?></td><td><?= $r['has_ac'] ? '✓' : '' ?></td><td><?= $r['attached_bath'] ? '✓' : '' ?></td>
        <td><?= $r['occupied'] ?>/<?= $r['capacity'] ?></td><td><?= $r['is_active'] ? 'Open' : 'Closed' ?></td>
        <td><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="toggle_room">
          <input type="hidden" name="room_id" value="<?= $r['id'] ?>">
          <button class="btn btn-small"><?= $r['is_active'] ? 'Close' : 'Open' ?></button></form></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
<?php endforeach; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
