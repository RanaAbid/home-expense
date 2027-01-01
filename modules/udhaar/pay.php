<?php
declare(strict_types=1);
require dirname(__DIR__, 2) . '/includes/action.php';
require_admin();

try {
    $id = (int) ($_POST['id'] ?? 0);
    $amount = (string) ($_POST['amount'] ?? '');
    $date = (string) ($_POST['paid_date'] ?? '');
    $time = (string) ($_POST['paid_time'] ?? '');
    $method = udhaar_method($_POST['payment_method'] ?? 'cash');
    $note = trim((string) ($_POST['note'] ?? ''));

    if ($id < 1) {
        json_out(['ok' => false, 'error' => 'Invalid entry.'], 422);
    }
    if (!valid_money($amount)) {
        json_out(['ok' => false, 'error' => 'Payment amount must be greater than 0.'], 422);
    }
    if (!valid_date($date) || !valid_time($time)) {
        json_out(['ok' => false, 'error' => 'Payment date and time are required.'], 422);
    }
    if (text_len($note) > 2000) {
        json_out(['ok' => false, 'error' => 'Note is too long.'], 422);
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
    $pay = paisa($amount);
    if ($remaining <= 0) {
        db()->rollBack();
        json_out(['ok' => false, 'error' => 'This entry is already settled.'], 422);
    }
    if ($pay > $remaining) {
        db()->rollBack();
        json_out(['ok' => false, 'error' => 'Payment cannot be more than the remaining amount.'], 422);
    }

    db()->prepare('INSERT INTO udhaar_payments (udhaar_id, amount, paid_date, paid_time, payment_method, note) VALUES (?,?,?,?,?,?)')
        ->execute([$id, from_paisa($pay), $date, normalize_time($time), $method, $note !== '' ? $note : null]);
    $paid = paisa($row['paid_amount']) + $pay;
    $status = $paid >= paisa($row['amount']) ? 'settled' : 'pending';
    db()->prepare('UPDATE udhaar SET paid_amount = ?, status = ? WHERE id = ?')
        ->execute([from_paisa($paid), $status, $id]);
    db()->commit();
    json_out(['ok' => true, 'message' => $status === 'settled' ? 'Entry settled' : 'Payment recorded']);
} catch (Throwable $e) {
    if (db()->inTransaction()) {
        db()->rollBack();
    }
    app_log($e->getMessage());
    json_out(['ok' => false, 'error' => 'Could not save payment.'], 500);
}
