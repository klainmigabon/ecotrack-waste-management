<?php
/*
 * TRANSACTION: Collector completes a resident's pickup request.
 * Two actors: the collector (logged in) and the resident (request owner).
 * Four tables are changed atomically:
 *   1. pickup_requests : status pending -> completed
 *   2. collections     : new record (weight, points, collector)
 *   3. bins            : fill level reset to 0, status back to 'active'
 *   4. users           : resident gains eco points, collector's total kg grows
 * If any step fails, everything is rolled back.
 */
require 'config.php';
$collector = require_login('collector');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('requests.php');
csrf_check();

$requestId = (int)($_POST['request_id'] ?? 0);
$weight    = $_POST['weight_kg'] ?? '';
if (!is_numeric($weight) || $weight <= 0) {
    flash('Enter the weight collected in kg.', 'err');
    redirect('requests.php');
}
$weight = round((float)$weight, 2);
$points = (int)floor($weight * 2);   // 2 eco points per kg

$pdo = db();
try {
    $pdo->beginTransaction();

    // Lock the request row so two collectors can't complete it at the same time
    $s = $pdo->prepare('SELECT id, bin_id, resident_id, status FROM pickup_requests WHERE id = ? FOR UPDATE');
    $s->execute([$requestId]);
    $req = $s->fetch();
    if (!$req)                         throw new RuntimeException('Request not found.');
    if ($req['status'] !== 'pending')  throw new RuntimeException('This pickup was already completed.');

    $pdo->prepare('UPDATE pickup_requests SET status = "completed" WHERE id = ?')
        ->execute([$requestId]);

    $pdo->prepare('INSERT INTO collections (request_id, collector_id, weight_kg, points_awarded) VALUES (?,?,?,?)')
        ->execute([$requestId, $collector['id'], $weight, $points]);

    $pdo->prepare('UPDATE bins SET current_fill_kg = 0, status = "active" WHERE id = ?')
        ->execute([$req['bin_id']]);

    $pdo->prepare('UPDATE users SET eco_points = eco_points + ? WHERE id = ?')
        ->execute([$points, $req['resident_id']]);

    $pdo->prepare('UPDATE users SET total_collected_kg = total_collected_kg + ? WHERE id = ?')
        ->execute([$weight, $collector['id']]);

    $pdo->commit();
    flash("Pickup completed: $weight kg collected, $points eco points awarded to the resident.");
} catch (Throwable $ex) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    flash($ex instanceof RuntimeException ? $ex->getMessage() : 'Could not complete the pickup. Nothing was changed.', 'err');
}
redirect('requests.php');
