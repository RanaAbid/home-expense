<?php
declare(strict_types=1);
require dirname(__DIR__, 2) . '/includes/action.php';
require_admin();

try {
    $id = (int) ($_POST['id'] ?? 0);
    $name = trim((string) ($_POST['person_name'] ?? ''));
    $type = ($_POST['type'] ?? '') === 'dena' ? 'dena' : 'lena';
    $amount = (string) ($_POST['amount'] ?? '');
    $date = (string) ($_POST['date'] ?? '');
    $due = trim((string) ($_POST['due_date'] ?? '')) ?: null;
    $note = trim((string) ($_POST['note'] ?? ''));
    if ($name === '' || $date === '' || paisa($amount) <= 0) {
        json_out(['ok' => false, 'error' => 'Name, date and amount are required.'], 422);
    }
    if (!valid_date($date)) {
        json_out(['ok' => false, 'error' => 'Enter a valid date.'], 422);
    }
    if ($due !== null && !valid_date($due)) {
        json_out(['ok' => false, 'error' => 'Enter a valid due date.'], 422);
    }
    if ($id > 0) {
        db()->prepare('UPDATE udhaar SET person_name=?, type=?, amount=?, date=?, due_date=?, note=? WHERE id=?')
            ->execute([$name, $type, from_paisa(paisa($amount)), $date, $due, $note, $id]);
        json_out(['ok' => true, 'message' => 'Udhaar updated']);
    }
    db()->prepare('INSERT INTO udhaar (person_name, type, amount, date, due_date, status, note) VALUES (?,?,?,?,?,"pending",?)')
        ->execute([$name, $type, from_paisa(paisa($amount)), $date, $due, $note]);
    json_out(['ok' => true, 'message' => 'Udhaar added']);
} catch (Throwable $e) {
    app_log($e->getMessage());
    json_out(['ok' => false, 'error' => 'Could not save udhaar.'], 500);
}
