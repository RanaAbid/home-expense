<?php
declare(strict_types=1);
require dirname(__DIR__, 2) . '/includes/action.php';
require_admin();

try {
    $id = (int) ($_POST['id'] ?? 0);
    $name = trim((string) ($_POST['name'] ?? ''));
    $phone = trim((string) ($_POST['phone'] ?? ''));
    $note = trim((string) ($_POST['note'] ?? ''));
    if ($id < 1) {
        json_out(['ok' => false, 'error' => 'Invalid person.'], 422);
    }
    if ($name === '' || text_len($name) > 120) {
        json_out(['ok' => false, 'error' => 'Enter a person name up to 120 characters.'], 422);
    }
    if (!valid_phone($phone)) {
        json_out(['ok' => false, 'error' => 'Enter a valid phone number.'], 422);
    }
    if (text_len($note) > 2000) {
        json_out(['ok' => false, 'error' => 'Note is too long.'], 422);
    }

    $exists = db()->prepare('SELECT id FROM udhaar_people WHERE name = ? AND id <> ?');
    $exists->execute([$name, $id]);
    if ($exists->fetch()) {
        json_out(['ok' => false, 'error' => 'Another person already uses this name.'], 422);
    }

    db()->beginTransaction();
    $upd = db()->prepare('UPDATE udhaar_people SET name = ?, phone = ?, note = ? WHERE id = ?');
    $upd->execute([$name, $phone !== '' ? $phone : null, $note !== '' ? $note : null, $id]);
    db()->prepare('UPDATE udhaar SET person_name = ? WHERE person_id = ?')->execute([$name, $id]);
    db()->commit();
    json_out(['ok' => true, 'message' => 'Person updated']);
} catch (Throwable $e) {
    if (db()->inTransaction()) {
        db()->rollBack();
    }
    app_log($e->getMessage());
    json_out(['ok' => false, 'error' => 'Could not update person.'], 500);
}
