<?php
require 'config.php';
$user = require_login();
$title = 'Pickups';

// Resident action: create a pickup request (insert into pickup_requests)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $user['role'] === 'resident') {
    csrf_check();
    $binId = (int)($_POST['bin_id'] ?? 0);
    $notes = trim($_POST['notes'] ?? '');

    $own = db()->prepare('SELECT id FROM bins WHERE id = ? AND owner_id = ?');
    $own->execute([$binId, $user['id']]);
    $dup = db()->prepare('SELECT id FROM pickup_requests WHERE bin_id = ? AND status = "pending"');
    $dup->execute([$binId]);

    if (!$own->fetch()) {
        flash('Choose one of your own bins.', 'err');
    } elseif ($dup->fetch()) {
        flash('That bin already has a pending pickup.', 'err');
    } else {
        $i = db()->prepare('INSERT INTO pickup_requests (bin_id, resident_id, notes) VALUES (?,?,?)');
        $i->execute([$binId, $user['id'], $notes !== '' ? $notes : null]);
        flash('Pickup requested. A collector will see it now.');
    }
    redirect('requests.php');
}

if ($user['role'] === 'resident') {
    $myBins = db()->prepare('SELECT id, location, waste_type FROM bins WHERE owner_id = ? ORDER BY location');
    $myBins->execute([$user['id']]);
    $myBins = $myBins->fetchAll();

    $h = db()->prepare('SELECT r.*, b.location, c.weight_kg, c.points_awarded, u.full_name AS collector
        FROM pickup_requests r JOIN bins b ON b.id = r.bin_id
        LEFT JOIN collections c ON c.request_id = r.id
        LEFT JOIN users u ON u.id = c.collector_id
        WHERE r.resident_id = ? ORDER BY r.requested_at DESC');
    $h->execute([$user['id']]);
    $rows = $h->fetchAll();
} else {
    $rows = db()->query('SELECT r.*, b.location, b.waste_type, b.current_fill_kg, u.full_name AS resident,
        c.weight_kg, c.points_awarded
        FROM pickup_requests r JOIN bins b ON b.id = r.bin_id
        JOIN users u ON u.id = r.resident_id
        LEFT JOIN collections c ON c.request_id = r.id
        ORDER BY r.status = "pending" DESC, r.requested_at DESC')->fetchAll();
}
include 'includes/header.php';
?>
<h1>Pickups</h1>

<?php if ($user['role'] === 'resident'): ?>
<form method="post" class="card form narrow">
  <?= csrf_field() ?>
  <h2>Request a pickup</h2>
  <?php if (!$myBins): ?>
    <p class="muted">You need a bin first. <a href="bin_add.php">Add one</a>.</p>
  <?php else: ?>
  <label>Bin
    <select name="bin_id" required>
      <?php foreach ($myBins as $b): ?><option value="<?= (int)$b['id'] ?>"><?= e($b['location']) ?> (<?= e($b['waste_type']) ?>)</option><?php endforeach; ?>
    </select>
  </label>
  <label>Note for the collector (optional) <input name="notes" maxlength="255"></label>
  <button class="btn" type="submit">Request pickup</button>
  <?php endif; ?>
</form>
<?php endif; ?>

<h2>History</h2>
<?php if (!$rows): ?>
  <div class="card empty">No pickups yet.</div>
<?php else: ?>
<div class="table-wrap">
<table>
  <thead><tr>
    <th>Requested</th><th>Bin</th>
    <th><?= $user['role'] === 'collector' ? 'Resident' : 'Collector' ?></th>
    <th>Status</th><th>Result</th>
    <?php if ($user['role'] === 'collector'): ?><th>Complete</th><?php endif; ?>
  </tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td><?= e(date('M j, g:i a', strtotime($r['requested_at']))) ?></td>
      <td><?= e($r['location']) ?><?php if ($r['notes']): ?><br><span class="muted small"><?= e($r['notes']) ?></span><?php endif; ?></td>
      <td><?= e($user['role'] === 'collector' ? $r['resident'] : ($r['collector'] ?? 'Not assigned yet')) ?></td>
      <td><span class="tag <?= e($r['status']) ?>"><?= e($r['status']) ?></span></td>
      <td><?= $r['status'] === 'completed' ? e($r['weight_kg']) . ' kg, ' . (int)$r['points_awarded'] . ' points' : '-' ?></td>
      <?php if ($user['role'] === 'collector'): ?>
      <td>
        <?php if ($r['status'] === 'pending'): ?>
        <form method="post" action="complete_pickup.php" class="inline">
          <?= csrf_field() ?><input type="hidden" name="request_id" value="<?= (int)$r['id'] ?>">
          <input type="number" name="weight_kg" step="0.01" min="0.01" value="<?= e($r['current_fill_kg']) ?>" aria-label="Weight collected in kg" required>
          <button class="btn small" type="submit">Complete</button>
        </form>
        <?php else: ?>-<?php endif; ?>
      </td>
      <?php endif; ?>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
<?php endif; ?>
<?php include 'includes/footer.php'; ?>
