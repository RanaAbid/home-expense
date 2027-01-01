<?php
declare(strict_types=1);
require dirname(__DIR__, 2) . '/includes/action.php';
require_admin();

try {
    $ids = [];
    foreach (explode(',', (string) ($_POST['id'] ?? '')) as $part) {
        $id = (int) trim($part);
        if ($id > 0) {
            $ids[] = $id;
        }
    }
    $ids = array_values(array_unique($ids));
    if (!$ids || count($ids) > 50) {
        json_out(['ok' => false, 'error' => 'Invalid payment.'], 422);
    }

    db()->beginTransaction();
    $in = implode(',', array_fill(0, count($ids), '?'));
    $stmt = db()->prepare("SELECT p.*, u.amount AS entry_amount, u.paid_amount FROM udhaar_payments p JOIN udhaar u ON u.id = p.udhaar_id WHERE p.id IN ($in) FOR UPDATE");
    $stmt->execute($ids);
    $rows = $stmt->fetchAll();
    if (count($rows) !== count($ids)) {
        db()->rollBack();
        json_out(['ok' => false, 'error' => 'Payment not found.'], 404);
    }

    $del = db()->prepare('DELETE FROM udhaar_payments WHERE id = ?');
    $upd = db()->prepare('UPDATE udhaar SET paid_amount = ?, status = ? WHERE id = ?');
    $paidByEntry = [];
    foreach ($rows as $row) {
        $udhaarId = (int) $row['udhaar_id'];
        if (!isset($paidByEntry[$udhaarId])) {
            $lock = db()->prepare('SELECT amount, paid_amount FROM udhaar WHERE id = ? FOR UPDATE');
            $lock->execute([$udhaarId]);
            $entry = $lock->fetch();
            if (!$entry) {
                db()->rollBack();
                json_out(['ok' => false, 'error' => 'Payment not found.'], 404);
            }
            $paidByEntry[$udhaarId] = [
                'amount' => paisa($entry['amount']),
                'paid' => paisa($entry['paid_amount']),
            ];
        }
        $del->execute([(int) $row['id']]);
        $paidByEntry[$udhaarId]['paid'] = max(0, $paidByEntry[$udhaarId]['paid'] - paisa($row['amount']));
        $paid = $paidByEntry[$udhaarId]['paid'];
        $status = $paid >= $paidByEntry[$udhaarId]['amount'] ? 'settled' : 'pending';
        $upd->execute([from_paisa($paid), $status, $udhaarId]);
    }
    db()->commit();
    json_out(['ok' => true, 'message' => 'Payment deleted']);
} catch (Throwable $e) {
    if (db()->inTransaction()) {
        db()->rollBack();
    }
    app_log($e->getMessage());
    json_out(['ok' => false, 'error' => 'Could not delete payment.'], 500);
}
