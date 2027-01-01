<?php
declare(strict_types=1);
require dirname(__DIR__, 2) . '/includes/action.php';
require_admin();

try {
    $id = (int) ($_POST['id'] ?? 0);
    $title = trim((string) ($_POST['title'] ?? ''));
    $target = (string) ($_POST['target_amount'] ?? '');
    $saved = (string) ($_POST['saved_amount'] ?? '0');
    $date = trim((string) ($_POST['target_date'] ?? '')) ?: null;
    $time = trim((string) ($_POST['target_time'] ?? '')) ?: null;
    $note = trim((string) ($_POST['note'] ?? ''));
    $status = in_array($_POST['status'] ?? 'active', ['active', 'completed', 'paused'], true) ? ($_POST['status'] ?? 'active') : 'active';
    if ($title === '' || paisa($target) <= 0) {
        json_out(['ok' => false, 'error' => 'Title and target amount are required.'], 422);
    }
    if ($date !== null && !valid_date($date)) {
        json_out(['ok' => false, 'error' => 'Enter a valid target date.'], 422);
    }
    if ($date !== null && !valid_time($time)) {
        json_out(['ok' => false, 'error' => 'Enter a valid target time.'], 422);
    }
    $time = $date === null ? null : normalize_time($time);
    if ($id > 0) {
        db()->prepare('UPDATE savings_goals SET title=?, target_amount=?, saved_amount=?, target_date=?, target_time=?, note=?, status=? WHERE id=?')
            ->execute([$title, from_paisa(paisa($target)), from_paisa(paisa($saved)), $date, $time, $note, $status, $id]);
        json_out(['ok' => true, 'message' => 'Goal updated']);
    }
    db()->prepare('INSERT INTO savings_goals (title, target_amount, saved_amount, target_date, target_time, note, status) VALUES (?,?,?,?,?,?,?)')
        ->execute([$title, from_paisa(paisa($target)), from_paisa(paisa($saved)), $date, $time, $note, $status]);
    json_out(['ok' => true, 'message' => 'Goal added']);
} catch (Throwable $e) {
    app_log($e->getMessage());
    json_out(['ok' => false, 'error' => 'Could not save goal.'], 500);
}
