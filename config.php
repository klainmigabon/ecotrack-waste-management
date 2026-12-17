<?php
// ---- Database settings: change these to match your MySQL server ----
const DB_HOST = 'localhost';
const DB_NAME = 'ecotrack';
const DB_USER = 'root';
const DB_PASS = '';

session_start();

function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO(
            'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
            DB_USER, DB_PASS,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
             PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
             PDO::ATTR_EMULATE_PREPARES => false]
        );
    }
    return $pdo;
}

function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

function redirect(string $to): never { header("Location: $to"); exit; }

function flash(string $msg, string $type = 'ok'): void { $_SESSION['flash'] = [$msg, $type]; }

function current_user(): ?array {
    if (empty($_SESSION['uid'])) return null;
    $s = db()->prepare('SELECT id, full_name, email, role, eco_points, total_collected_kg FROM users WHERE id = ?');
    $s->execute([$_SESSION['uid']]);
    return $s->fetch() ?: null;
}

function require_login(?string $role = null): array {
    $u = current_user();
    if (!$u) redirect('login.php');
    if ($role && $u['role'] !== $role) {
        flash('That page is only for ' . $role . 's.', 'err');
        redirect('dashboard.php');
    }
    return $u;
}

function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . csrf_token() . '">'; }
function csrf_check(): void {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(400);
        exit('Invalid form token. Go back, refresh the page and try again.');
    }
}

const WASTE_TYPES = ['general', 'recyclable', 'organic', 'hazardous'];
const BIN_STATUSES = ['active', 'full', 'maintenance'];
