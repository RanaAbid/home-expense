<?php
declare(strict_types=1);
require dirname(__DIR__, 2) . '/includes/action.php';
require_admin();

try {
    $id = (int) ($_POST['id'] ?? 0);
    if ($id < 1) {
        json_out(['ok' => false, 'error' => 'Invalid entry.'], 422);
    }

    db()->beginTransaction();
    $stmt = db()->prepare('SELECT * FROM udhaar WHERE id = ? FOR UPDATE');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row) {
        db()->rollBack();
        json_out(['ok' => false, 'error' => 'Entry not found.'], 404);
    }
    $remaining = paisa($row['amount']) - paisa($row['paid_amount']);
    if ($remaining <= 0) {
        db()->rollBack();
        json_out(['ok' => false, 'error' => 'This entry is already settled.'], 422);
    }

    $date = date('Y-m-d');
    $time = date('H:i:s');
    db()->prepare('INSERT INTO udhaar_payments (udhaar_id, amount, paid_date, paid_time, payment_method, note) VALUES (?,?,?,?,?,?)')
        ->execute([$id, from_paisa($remaining), $date, $time, udhaar_method($row['payment_method'] ?? 'cash'), 'Settled remaining balance']);
    db()->prepare("UPDATE udhaar SET paid_amount = amount, status = 'settled' WHERE id = ?")->execute([$id]);
    db()->commit();
    json_out(['ok' => true, 'message' => 'Remaining amount settled']);
} catch (Throwable $e) {
    if (db()->inTransaction()) {
        db()->rollBack();
    }
    app_log($e->getMessage());
    json_out(['ok' => false, 'error' => 'Could not settle entry.'], 500);
}
