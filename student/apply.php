<?php
require_once __DIR__ . '/../includes/bootstrap.php';

$me = require_role('student');
$form = $_POST;

if (is_post()) {
    check_csrf();
    try {
        submit_application((int) $me['id'], $form);
        flash('success', 'Application submitted. The warden will review it soon.');
        redirect('student/dashboard.php');
    } catch (RuleError $e) {
        flash('error', $e->getMessage());
    }
} elseif (current_allocation((int) $me['id'])) {
    flash('error', 'You already have a room. Contact the warden to request a change.');
    redirect('student/dashboard.php');
}

$title = 'Apply for a room';
require __DIR__ . '/../includes/header.php';
$sel = fn (string $key, string $value) => ($form[$key] ?? '') === $value ? 'selected' : '';
?>
<h1>Apply for a hostel room</h1>
<p class="muted">Your answers help the recommendation engine match you with a suitable room and compatible roommates.</p>
<div class="card form-card">
  <form method="post" class="grid-2">
    <?= csrf_field() ?>
    <label>Room type
      <select name="preferred_type" required>
        <?php foreach (ROOM_TYPES as $t): ?>
          <option value="<?= $t ?>" <?= $sel('preferred_type', $t) ?>><?= ucfirst($t) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>Preferred floor
      <select name="preferred_floor">
        <?php for ($f = 1; $f <= 4; $f++): ?>
          <option <?= $sel('preferred_floor', (string) $f) ?>><?= $f ?></option>
        <?php endfor; ?>
      </select>
    </label>
    <label>Maximum monthly budget (৳)
      <input type="number" name="max_budget" min="1000" step="100" value="<?= h($form['max_budget'] ?? 6000) ?>" required>
    </label>
    <label>Sleep schedule
      <select name="sleep_schedule">
        <option value="early">Early sleeper</option>
        <option value="late" <?= $sel('sleep_schedule', 'late') ?>>Night owl</option>
      </select>
    </label>
    <label>Study style
      <select name="study_style">
        <option value="quiet">I need a quiet room</option>
        <option value="social" <?= $sel('study_style', 'social') ?>>I don't mind company</option>
      </select>
    </label>
    <div class="checks">
      <label class="check"><input type="checkbox" name="needs_ac" <?= !empty($form['needs_ac']) ? 'checked' : '' ?>> Need AC</label>
      <label class="check"><input type="checkbox" name="needs_attached_bath" <?= !empty($form['needs_attached_bath']) ? 'checked' : '' ?>> Need attached bathroom</label>
    </div>
    <label class="span-2">Anything else the warden should know?
      <textarea name="note" rows="3"><?= h($form['note'] ?? '') ?></textarea>
    </label>
    <div class="span-2"><button class="btn btn-primary">Submit application</button></div>
  </form>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
