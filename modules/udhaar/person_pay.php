<?php
declare(strict_types=1);
require dirname(__DIR__, 2) . '/includes/action.php';
require_admin();

try {
    $personId = (int) ($_POST['person_id'] ?? 0);
    $type = ($_POST['type'] ?? '') === 'dena' ? 'dena' : 'lena';
    $amount = (string) ($_POST['amount'] ?? '');
    $date = (string) ($_POST['paid_date'] ?? '');
    $time = (string) ($_POST['paid_time'] ?? '');
    $method = udhaar_method($_POST['payment_method'] ?? 'cash');
    $note = trim((string) ($_POST['note'] ?? ''));

    if ($personId < 1) {
        json_out(['ok' => false, 'error' => 'Invalid person.'], 422);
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

    $person = db()->prepare('SELECT id FROM udhaar_people WHERE id = ?');
    $person->execute([$personId]);
    if (!$person->fetch()) {
        json_out(['ok' => false, 'error' => 'Person not found.'], 404);
    }

    db()->beginTransaction();
    udhaar_apply_person_payment(
        $personId,
        $type,
        paisa($amount),
        $date,
        normalize_time($time),
        $method,
        $note !== '' ? $note : ($type === 'lena' ? 'Wapas mila' : 'Wapas diya')
    );
    db()->commit();
    json_out(['ok' => true, 'message' => $type === 'lena' ? 'Wapas mila record ho gaya' : 'Wapas diya record ho gaya']);
} catch (RuntimeException $e) {
    if (db()->inTransaction()) {
        db()->rollBack();
    }
    json_out(['ok' => false, 'error' => $e->getMessage()], 422);
} catch (Throwable $e) {
    if (db()->inTransaction()) {
        db()->rollBack();
    }
    app_log($e->getMessage());
    json_out(['ok' => false, 'error' => 'Could not save khata payment.'], 500);
}
