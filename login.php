<?php
require 'config.php';
if (current_user()) redirect('dashboard.php');

$error = '';
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = strtolower(trim($_POST['email'] ?? ''));
    $s = db()->prepare('SELECT id, password_hash FROM users WHERE email = ?');
    $s->execute([$email]);
    $row = $s->fetch();
    if ($row && password_verify($_POST['password'] ?? '', $row['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['uid'] = $row['id'];
        redirect('dashboard.php');
    }
    $error = 'Email or password is incorrect.';
}
$user = null; $title = 'Log in';
include 'includes/header.php';
?>
<section class="auth">
  <h1>Log in to EcoTrack</h1>
  <?php if ($error): ?><div class="flash err"><?= e($error) ?></div><?php endif; ?>
  <form method="post" class="card form">
    <?= csrf_field() ?>
    <label>Email <input type="email" name="email" value="<?= e($email) ?>" required></label>
    <label>Password <input type="password" name="password" required></label>
    <button class="btn" type="submit">Log in</button>
  </form>
  <p class="muted">New here? <a href="register.php">Create an account</a></p>
  <p class="muted small">Demo: maria@ecotrack.test (resident) or jose@ecotrack.test (collector), password <code>password123</code></p>
</section>
<?php include 'includes/footer.php'; ?>
