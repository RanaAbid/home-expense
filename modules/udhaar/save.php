<?php
declare(strict_types=1);
require dirname(__DIR__, 2) . '/includes/action.php';
require_admin();

try {
    $id = (int) ($_POST['id'] ?? 0);
    $name = trim((string) ($_POST['person_name'] ?? ''));
    $phone = trim((string) ($_POST['phone'] ?? ''));
    $type = ($_POST['type'] ?? '') === 'dena' ? 'dena' : 'lena';
    $amount = (string) ($_POST['amount'] ?? '');
    $date = (string) ($_POST['date'] ?? '');
    $time = (string) ($_POST['entry_time'] ?? '');
    $due = trim((string) ($_POST['due_date'] ?? '')) ?: null;
    $dueTime = trim((string) ($_POST['due_time'] ?? '')) ?: null;
    $method = udhaar_method($_POST['payment_method'] ?? 'cash');
    $note = trim((string) ($_POST['note'] ?? ''));

    if ($name === '' || text_len($name) > 120) {
        json_out(['ok' => false, 'error' => 'Enter a person name up to 120 characters.'], 422);
    }
    if (!valid_phone($phone)) {
        json_out(['ok' => false, 'error' => 'Enter a valid phone number.'], 422);
    }
    if (!valid_money($amount)) {
        json_out(['ok' => false, 'error' => 'Amount must be greater than 0.'], 422);
    }
    if (!valid_date($date)) {
        json_out(['ok' => false, 'error' => 'Enter a valid date.'], 422);
    }
    if (!valid_time($time)) {
        json_out(['ok' => false, 'error' => 'Enter a valid time.'], 422);
    }
    $time = normalize_time($time);
    if ($due !== null && !valid_date($due)) {
        json_out(['ok' => false, 'error' => 'Enter a valid due date.'], 422);
    }
    if ($due !== null && !valid_time($dueTime)) {
        json_out(['ok' => false, 'error' => 'Enter a valid due time.'], 422);
    }
    $dueTime = $due === null ? null : normalize_time($dueTime);
    if (text_len($note) > 2000) {
        json_out(['ok' => false, 'error' => 'Note is too long.'], 422);
    }

    $personId = udhaar_upsert_person($name, $phone !== '' ? $phone : null);
    $money = from_paisa(paisa($amount));

    if ($id > 0) {
        $cur = db()->prepare('SELECT id, paid_amount, status FROM udhaar WHERE id = ?');
        $cur->execute([$id]);
        $row = $cur->fetch();
        if (!$row) {
            json_out(['ok' => false, 'error' => 'Entry not found.'], 404);
        }
        if (paisa($amount) < paisa($row['paid_amount'])) {
            json_out(['ok' => false, 'error' => 'Amount cannot be less than payments already recorded.'], 422);
        }
        $status = paisa($amount) <= paisa($row['paid_amount']) ? 'settled' : 'pending';
        db()->prepare('UPDATE udhaar SET person_id=?, person_name=?, type=?, amount=?, date=?, entry_time=?, due_date=?, due_time=?, payment_method=?, status=?, note=? WHERE id=?')
            ->execute([$personId, $name, $type, $money, $date, $time, $due, $dueTime, $method, $status, $note !== '' ? $note : null, $id]);
        json_out(['ok' => true, 'message' => 'Khata entry updated']);
    }

    db()->prepare('INSERT INTO udhaar (person_id, person_name, type, amount, paid_amount, date, entry_time, due_date, due_time, payment_method, status, note) VALUES (?,?,?,?,0,?,?,?,?,?,"pending",?)')
        ->execute([$personId, $name, $type, $money, $date, $time, $due, $dueTime, $method, $note !== '' ? $note : null]);
    json_out(['ok' => true, 'message' => 'Khata entry added']);
} catch (Throwable $e) {
    app_log($e->getMessage());
    json_out(['ok' => false, 'error' => 'Could not save khata entry.'], 500);
}
