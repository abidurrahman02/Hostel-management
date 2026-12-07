<?php
require_once __DIR__ . '/includes/bootstrap.php';

$me = require_role();
$items = rows('SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC, id DESC', [$me['id']]);

$title = 'Notifications';
require __DIR__ . '/includes/header.php';
// Mark as read after the sidebar counter has been shown
q('UPDATE notifications SET is_read = 1 WHERE user_id = ?', [$me['id']]);
?>
<h1>Notifications</h1>
<div class="card list">
  <?php foreach ($items as $n): ?>
    <div class="list-item"><span><?= h($n['message']) ?></span><span class="muted"><?= fmt_date($n['created_at']) ?></span></div>
  <?php endforeach; ?>
  <?php if (!$items): ?><p class="muted">No notifications yet.</p><?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
