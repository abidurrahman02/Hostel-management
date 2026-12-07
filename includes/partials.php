<?php
/** Reusable HTML pieces. */

function recommendation_card(array $rec, int $rank, ?int $approveAppId = null): string
{
    $room = $rec['room'];
    $percent = (int) round($rec['score'] * 100);
    ob_start(); ?>
    <div class="card rec">
      <div class="rec-head">
        <div><span class="rank">#<?= $rank ?></span><strong><?= h($room['label']) ?></strong></div>
        <div class="score" title="Overall match"><?= $percent ?>%</div>
      </div>
      <div class="bar"><span style="width: <?= $percent ?>%"></span></div>
      <div class="tags"><?= room_tags($room) ?>
        <span class="tag"><?= $room['vacancies'] ?> of <?= $room['capacity'] ?> beds free</span></div>
      <ul class="reasons">
        <?php foreach ($rec['reasons'] as $reason): ?><li><?= h($reason) ?></li><?php endforeach; ?>
      </ul>
      <div class="breakdown muted">
        Preference <?= round($rec['preference'] * 100) ?>% ·
        Roommates <?= round($rec['roommates'] * 100) ?>% ·
        History <?= round($rec['history'] * 100) ?>%
      </div>
      <?php if ($approveAppId): ?>
        <form method="post" class="inline">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="approve">
          <input type="hidden" name="room_id" value="<?= $room['id'] ?>">
          <button class="btn btn-primary btn-small">Allocate this room</button>
        </form>
      <?php endif; ?>
    </div>
    <?php
    return ob_get_clean();
}

function occupancy_bar(int $occupied, int $capacity): string
{
    return '<div class="bar"><span style="width: ' . percent($occupied, $capacity) . '%"></span></div>';
}
