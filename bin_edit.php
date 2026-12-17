<?php
require 'config.php';
$user = require_login('resident');
$title = 'Update bin';

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$s = db()->prepare('SELECT * FROM bins WHERE id = ? AND owner_id = ?');
$s->execute([$id, $user['id']]);
$bin = $s->fetch();
if (!$bin) { flash('Bin not found.', 'err'); redirect('dashboard.php'); }

$errors = [];
$f = $bin;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach (['location', 'waste_type', 'capacity_kg', 'current_fill_kg', 'status'] as $k) $f[$k] = trim($_POST[$k] ?? '');

    if ($f['location'] === '') $errors[] = 'Enter where the bin is located.';
    if (!in_array($f['waste_type'], WASTE_TYPES, true)) $errors[] = 'Choose a waste type.';
    if (!is_numeric($f['capacity_kg']) || $f['capacity_kg'] <= 0) $errors[] = 'Capacity must be more than 0 kg.';
    if (!is_numeric($f['current_fill_kg']) || $f['current_fill_kg'] < 0) $errors[] = 'Current fill cannot be negative.';
    if (is_numeric($f['capacity_kg']) && is_numeric($f['current_fill_kg']) && $f['current_fill_kg'] > $f['capacity_kg'])
        $errors[] = 'Current fill cannot be higher than capacity.';
    if (!in_array($f['status'], BIN_STATUSES, true)) $errors[] = 'Choose a status.';

    if (!$errors) {
        $u = db()->prepare('UPDATE bins SET location=?, waste_type=?, capacity_kg=?, current_fill_kg=?, status=? WHERE id=? AND owner_id=?');
        $u->execute([$f['location'], $f['waste_type'], $f['capacity_kg'], $f['current_fill_kg'], $f['status'], $id, $user['id']]);
        flash('Bin updated.');
        redirect('dashboard.php');
    }
}
include 'includes/header.php';
?>
<h1>Update bin</h1>
<?php foreach ($errors as $er): ?><div class="flash err"><?= e($er) ?></div><?php endforeach; ?>
<form method="post" class="card form narrow">
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
  <label>Location <input name="location" value="<?= e($f['location']) ?>" required></label>
  <label>Waste type
    <select name="waste_type">
      <?php foreach (WASTE_TYPES as $t): ?><option value="<?= $t ?>" <?= $f['waste_type'] === $t ? 'selected' : '' ?>><?= ucfirst($t) ?></option><?php endforeach; ?>
    </select>
  </label>
  <label>Capacity (kg) <input type="number" step="0.01" min="0.01" name="capacity_kg" value="<?= e($f['capacity_kg']) ?>" required></label>
  <label>Current fill (kg) <input type="number" step="0.01" min="0" name="current_fill_kg" value="<?= e($f['current_fill_kg']) ?>" required></label>
  <label>Status
    <select name="status">
      <?php foreach (BIN_STATUSES as $t): ?><option value="<?= $t ?>" <?= $f['status'] === $t ? 'selected' : '' ?>><?= ucfirst($t) ?></option><?php endforeach; ?>
    </select>
  </label>
  <div class="actions"><button class="btn" type="submit">Save changes</button><a class="btn ghost" href="dashboard.php">Cancel</a></div>
</form>
<?php include 'includes/footer.php'; ?>
