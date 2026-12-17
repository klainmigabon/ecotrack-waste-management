<?php
require 'config.php';
if (current_user()) redirect('dashboard.php');

$errors = [];
$name = $email = '';
$role = 'resident';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name  = trim($_POST['full_name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $pass  = $_POST['password'] ?? '';
    $role  = $_POST['role'] ?? 'resident';

    if ($name === '') $errors[] = 'Enter your full name.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email address.';
    if (strlen($pass) < 8) $errors[] = 'Use a password with at least 8 characters.';
    if (!in_array($role, ['resident', 'collector'], true)) $errors[] = 'Choose a role.';

    if (!$errors) {
        $chk = db()->prepare('SELECT id FROM users WHERE email = ?');
        $chk->execute([$email]);
        if ($chk->fetch()) {
            $errors[] = 'That email is already registered. Log in instead.';
        } else {
            $ins = db()->prepare('INSERT INTO users (full_name, email, password_hash, role) VALUES (?,?,?,?)');
            $ins->execute([$name, $email, password_hash($pass, PASSWORD_DEFAULT), $role]);
            flash('Account created. You can log in now.');
            redirect('login.php');
        }
    }
}
$user = null; $title = 'Create account';
include 'includes/header.php';
?>
<section class="auth">
  <h1>Create your account</h1>
  <?php foreach ($errors as $er): ?><div class="flash err"><?= e($er) ?></div><?php endforeach; ?>
  <form method="post" class="card form">
    <?= csrf_field() ?>
    <label>Full name <input name="full_name" value="<?= e($name) ?>" required></label>
    <label>Email <input type="email" name="email" value="<?= e($email) ?>" required></label>
    <label>Password (8+ characters) <input type="password" name="password" minlength="8" required></label>
    <label>I am a
      <select name="role">
        <option value="resident" <?= $role === 'resident' ? 'selected' : '' ?>>Resident (I own bins and request pickups)</option>
        <option value="collector" <?= $role === 'collector' ? 'selected' : '' ?>>Collector (I complete pickups)</option>
      </select>
    </label>
    <button class="btn" type="submit">Create account</button>
  </form>
  <p class="muted">Already registered? <a href="login.php">Log in</a></p>
</section>
<?php include 'includes/footer.php'; ?>
