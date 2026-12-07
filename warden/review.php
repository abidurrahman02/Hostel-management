<?php
require_once __DIR__ . '/../includes/bootstrap.php';

require_role('warden', 'admin');
$id = int_input($_GET['id'] ?? null, 1);
$application = $id ? application_find($id) : null;
if (!$application) {
    http_response_code(404);
    exit('Application not found.');
}

if (is_post()) {
    check_csrf();
    try {
        if (($_POST['action'] ?? '') === 'approve') {
            approve_application($id, (int) ($_POST['room_id'] ?? 0), trim($_POST['decision_note'] ?? ''));
            flash('success', 'Application approved and room allocated.');
        } else {
            reject_application($id, trim($_POST['decision_note'] ?? ''));
            flash('success', 'Application rejected. The student has been notified.');
        }
        redirect('warden/applications.php');
    } catch (RuleError $e) {
        flash('error', $e->getMessage());
        redirect("warden/review.php?id=$id");
    }
}

$recommendations = $application['status'] === 'pending' ? recommend_rooms($application, 5) : [];
$room = $application['room_id'] ? room_find((int) $application['room_id']) : null;

$title = 'Review application';
require __DIR__ . '/../includes/header.php';
?>
<a href="applications.php" class="muted">← All applications</a>
<div class="row-between"><h1><?= h($application['student_name']) ?></h1><?= pill($application['status']) ?></div>

<div class="card">
  <div class="facts">
    <div><span>Student ID</span><?= h($application['student_code']) ?></div>
    <div><span>Department</span><?= h($application['department'] ?: '—') ?></div>
    <div><span>Room type</span><?= h(ucfirst($application['preferred_type'])) ?></div>
    <div><span>Floor</span><?= (int) $application['preferred_floor'] ?></div>
    <div><span>Budget</span><?= taka((int) $application['max_budget']) ?>/month</div>
    <div><span>Needs</span><?= $application['needs_ac'] ? 'AC' : 'No AC' ?>,
      <?= $application['needs_attached_bath'] ? 'attached bath' : 'shared bath ok' ?></div>
    <div><span>Sleep</span><?= h(ucfirst($application['sleep_schedule'])) ?></div>
    <div><span>Study</span><?= h(ucfirst($application['study_style'])) ?></div>
  </div>
  <?php if ($application['note']): ?><p class="response">“<?= h($application['note']) ?>”</p><?php endif; ?>
</div>

<?php if ($application['status'] === 'pending'): ?>
  <h2>AI room recommendations</h2>
  <p class="muted">Ranked by preference match (50%), roommate compatibility (30%) and similar past allocations (20%). Rooms over budget are ranked lower.</p>
  <?php if ($recommendations): ?>
    <div class="grid">
      <?php foreach ($recommendations as $i => $rec) echo recommendation_card($rec, $i + 1, $id); ?>
    </div>
  <?php else: ?>
    <div class="card"><p>No rooms with free beds in a suitable hostel.</p></div>
  <?php endif; ?>

  <h2>Reject application</h2>
  <div class="card form-card">
    <form method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="reject">
      <label>Reason (shared with the student) <textarea name="decision_note" rows="2"></textarea></label>
      <button class="btn btn-danger">Reject</button>
    </form>
  </div>
<?php else: ?>
  <div class="card">
    <p>Decided on <?= fmt_date($application['decided_at']) ?>.
      <?php if ($room): ?>Allocated to <strong><?= h($room['label']) ?></strong>.<?php endif; ?></p>
    <?php if ($application['decision_note']): ?><p class="muted">Note: <?= h($application['decision_note']) ?></p><?php endif; ?>
  </div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
