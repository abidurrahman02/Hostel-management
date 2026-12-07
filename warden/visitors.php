<?php
require_once __DIR__ . '/../includes/bootstrap.php';

$me = require_role('warden', 'admin');

if (is_post()) {
    check_csrf();
    try {
        if (($_POST['action'] ?? '') === 'checkout') {
            $name = visitor_check_out((int) ($_POST['visitor_id'] ?? 0));
            flash('success', "$name checked out.");
        } else {
            visitor_check_in((int) ($_POST['student_id'] ?? 0), $_POST['visitor_name'] ?? '',
                $_POST['relation'] ?? '', $_POST['phone'] ?? '', (int) $me['id']);
            flash('success', 'Visitor checked in.');
        }
    } catch (RuleError $e) {
        flash('error', $e->getMessage());
    }
    redirect('warden/visitors.php');
}

$residents = rows("SELECT u.id, u.name, h.name AS hostel_name, r.number AS room_number
                   FROM allocations a JOIN users u ON u.id = a.student_id
                   JOIN rooms r ON r.id = a.room_id JOIN hostels h ON h.id = r.hostel_id
                   WHERE a.active = 1 ORDER BY u.name");
$visitSelect = 'SELECT v.*, u.name AS student_name FROM visitors v JOIN users u ON u.id = v.student_id';
$inside = rows("$visitSelect WHERE v.check_out IS NULL ORDER BY v.check_in");
$history = rows("$visitSelect WHERE v.check_out IS NOT NULL ORDER BY v.check_out DESC LIMIT 25");

$title = 'Visitor log';
require __DIR__ . '/../includes/header.php';
?>
<h1>Visitor entry &amp; exit</h1>
<div class="grid-2">
  <div class="card">
    <h2>Check a visitor in</h2>
    <form method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="checkin">
      <label>Visiting resident
        <select name="student_id" required>
          <option value="">Select…</option>
          <?php foreach ($residents as $r): ?>
            <option value="<?= (int) $r['id'] ?>"><?= h($r['name'] . ' — ' . $r['hostel_name'] . ' · Room ' . $r['room_number']) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label>Visitor name <input name="visitor_name" required></label>
      <div class="grid-2">
        <label>Relation <input name="relation" placeholder="e.g. Father"></label>
        <label>Phone <input name="phone"></label>
      </div>
      <button class="btn btn-primary">Check in</button>
    </form>
  </div>
  <div>
    <h2>Currently inside (<?= count($inside) ?>)</h2>
    <div class="card list">
      <?php foreach ($inside as $v): ?>
        <div class="list-item">
          <span><strong><?= h($v['visitor_name']) ?></strong> (<?= h($v['relation'] ?: 'visitor') ?>) → <?= h($v['student_name']) ?>
            <div class="muted">since <?= fmt_date($v['check_in']) ?></div></span>
          <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="checkout">
            <input type="hidden" name="visitor_id" value="<?= (int) $v['id'] ?>">
            <button class="btn btn-small">Check out</button>
          </form>
        </div>
      <?php endforeach; ?>
      <?php if (!$inside): ?><p class="muted">No visitors inside.</p><?php endif; ?>
    </div>
  </div>
</div>

<h2>Recent visits</h2>
<div class="card table-wrap">
<table>
  <thead><tr><th>Visitor</th><th>Relation</th><th>Resident</th><th>In</th><th>Out</th></tr></thead>
  <tbody>
  <?php foreach ($history as $v): ?>
    <tr><td><?= h($v['visitor_name']) ?></td><td><?= h($v['relation'] ?: '—') ?></td><td><?= h($v['student_name']) ?></td>
        <td><?= fmt_date($v['check_in']) ?></td><td><?= fmt_date($v['check_out']) ?></td></tr>
  <?php endforeach; ?>
  <?php if (!$history): ?><tr><td colspan="5" class="muted">No completed visits.</td></tr><?php endif; ?>
  </tbody>
</table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
