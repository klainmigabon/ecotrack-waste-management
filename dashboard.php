<?php
require 'config.php';
$user = require_login();
$title = 'Bins';

if ($user['role'] === 'resident') {
    $s = db()->prepare('SELECT b.*, u.full_name AS owner,
        (SELECT COUNT(*) FROM pickup_requests r WHERE r.bin_id = b.id AND r.status = "pending") AS pending
        FROM bins b JOIN users u ON u.id = b.owner_id WHERE b.owner_id = ? ORDER BY b.id DESC');
    $s->execute([$user['id']]);
} else {
    $s = db()->query('SELECT b.*, u.full_name AS owner,
        (SELECT COUNT(*) FROM pickup_requests r WHERE r.bin_id = b.id AND r.status = "pending") AS pending
        FROM bins b JOIN users u ON u.id = b.owner_id ORDER BY (b.current_fill_kg / b.capacity_kg) DESC');
}
$bins = $s->fetchAll();

include 'includes/header.php';
?>
<div class="page-head">
  <h1><?= $user['role'] === 'resident' ? 'My bins' : 'All bins, fullest first' ?></h1>
  <?php if ($user['role'] === 'resident'): ?>
    <span class="points"><?= (int)$user['eco_points'] ?> eco points</span>
    <a class="btn" href="bin_add.php">Add a bin</a>
  <?php else: ?>
    <span class="points"><?= number_format((float)$user['total_collected_kg'], 1) ?> kg collected</span>
  <?php endif; ?>
</div>

<?php if (!$bins): ?>
  <div class="card empty">No bins yet. <?php if ($user['role'] === 'resident'): ?><a href="bin_add.php">Add your first bin</a> to start tracking its fill level.<?php endif; ?></div>
<?php else: ?>
<div class="grid">
<?php foreach ($bins as $b):
    $pct = $b['capacity_kg'] > 0 ? min(100, round($b['current_fill_kg'] / $b['capacity_kg'] * 100)) : 0; ?>
  <article class="card bin type-<?= e($b['waste_type']) ?>">
    <div class="gauge" aria-label="<?= $pct ?> percent full">
      <div class="fill <?= $pct >= 90 ? 'hot' : '' ?>" style="height:<?= $pct ?>%"></div>
      <span><?= $pct ?>%</span>
    </div>
    <div class="info">
      <h2><?= e($b['location']) ?></h2>
      <p class="muted"><?= e(ucfirst($b['waste_type'])) ?> waste &middot; <?= e($b['current_fill_kg']) ?> / <?= e($b['capacity_kg']) ?> kg</p>
      <p><span class="tag <?= e($b['status']) ?>"><?= e($b['status']) ?></span>
         <?php if ($b['pending']): ?><span class="tag pending">pickup pending</span><?php endif; ?></p>
      <?php if ($user['role'] === 'collector'): ?><p class="muted small">Owner: <?= e($b['owner']) ?></p><?php endif; ?>
      <?php if ($user['role'] === 'resident'): ?>
      <div class="actions">
        <a class="btn small" href="bin_edit.php?id=<?= (int)$b['id'] ?>">Update</a>
        <form method="post" action="bin_delete.php" onsubmit="return confirm('Delete this bin and its pickup history?');">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
          <button class="btn small danger" type="submit">Delete</button>
        </form>
      </div>
      <?php endif; ?>
    </div>
  </article>
<?php endforeach; ?>
</div>
<?php endif; ?>
<?php include 'includes/footer.php'; ?>
