<?php
declare(strict_types=1);
require dirname(__DIR__, 2) . '/includes/action.php';
require_admin();

try {
    $title = trim((string) ($_POST['title'] ?? 'Family Committee'));
    $amount = (string) ($_POST['monthly_amount'] ?? '67500');
    $members = max(1, (int) ($_POST['total_members'] ?? 10));
    $start = valid_month($_POST['start_month'] ?? '') ? $_POST['start_month'] : '2027-01';
    $turn = valid_month($_POST['my_turn_month'] ?? '') ? $_POST['my_turn_month'] : $start;
    $note = trim((string) ($_POST['note'] ?? ''));
    if ($title === '') {
        json_out(['ok' => false, 'error' => 'Title is required.'], 422);
    }
    if (paisa($amount) <= 0) {
        json_out(['ok' => false, 'error' => 'Monthly amount must be greater than 0.'], 422);
    }
    $row = db()->query('SELECT id FROM committee ORDER BY id LIMIT 1')->fetch();
    if ($row) {
        db()->prepare('UPDATE committee SET title=?, monthly_amount=?, total_members=?, start_month=?, my_turn_month=?, note=? WHERE id=?')
            ->execute([$title, from_paisa(paisa($amount)), $members, $start, $turn, $note, $row['id']]);
    } else {
        db()->prepare('INSERT INTO committee (title, monthly_amount, total_members, start_month, my_turn_month, note) VALUES (?,?,?,?,?,?)')
            ->execute([$title, from_paisa(paisa($amount)), $members, $start, $turn, $note]);
    }
    json_out(['ok' => true, 'message' => 'Committee saved']);
} catch (Throwable $e) {
    app_log($e->getMessage());
    json_out(['ok' => false, 'error' => 'Could not save committee.'], 500);
}
