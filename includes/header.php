<?php
// Expects $user (array|null) and $title (string) to be set by the page.
$user = $user ?? null;
$title = $title ?? 'EcoTrack';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> | EcoTrack</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@600;700&family=IBM+Plex+Sans:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header class="top">
  <a class="brand" href="<?= $user ? 'dashboard.php' : 'login.php' ?>">EcoTrack</a>
  <?php if ($user): ?>
  <nav>
    <a href="dashboard.php">Bins</a>
    <?php if ($user['role'] === 'resident'): ?>
      <a href="bin_add.php">Add bin</a>
    <?php endif; ?>
    <a href="requests.php">Pickups</a>
  </nav>
  <div class="who">
    <span><?= e($user['full_name']) ?> (<?= e($user['role']) ?>)</span>
    <a class="btn small ghost" href="logout.php">Log out</a>
  </div>
  <?php endif; ?>
</header>
<main>
<?php if (!empty($_SESSION['flash'])): [$fm, $ft] = $_SESSION['flash']; unset($_SESSION['flash']); ?>
  <div class="flash <?= $ft === 'err' ? 'err' : 'ok' ?>" role="status"><?= e($fm) ?></div>
<?php endif; ?>
