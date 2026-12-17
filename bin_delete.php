<?php
require 'config.php';
$user = require_login('resident');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('dashboard.php');
csrf_check();

$d = db()->prepare('DELETE FROM bins WHERE id = ? AND owner_id = ?');
$d->execute([(int)($_POST['id'] ?? 0), $user['id']]);

flash($d->rowCount() ? 'Bin deleted.' : 'Bin not found.', $d->rowCount() ? 'ok' : 'err');
redirect('dashboard.php');
