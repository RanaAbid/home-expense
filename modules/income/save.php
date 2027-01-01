<?php
declare(strict_types=1);
require dirname(__DIR__, 2) . '/includes/action.php';
require_admin();

$userId = (int) current_user()['id'];

try {
    $id = (int) ($_POST['id'] ?? 0);
    $title = trim((string) ($_POST['title'] ?? ''));
    $source = trim((string) ($_POST['source'] ?? ''));
    $amount = (string) ($_POST['amount'] ?? '');
    $date = (string) ($_POST['income_date'] ?? '');
    $time = (string) ($_POST['income_time'] ?? '');
    $method = (string) ($_POST['payment_method'] ?? 'cash');
    $recurring = !empty($_POST['is_recurring']) ? 1 : 0;
    $note = trim((string) ($_POST['note'] ?? ''));
    $methods = array_keys(payment_methods());
    if (!in_array($method, $methods, true)) {
        $method = 'cash';
    }

    if ($title === '' || $source === '' || $date === '') {
        json_out(['ok' => false, 'error' => 'Title, source and date are required.'], 422);
    }
    if (paisa($amount) <= 0) {
        json_out(['ok' => false, 'error' => 'Amount must be greater than 0.'], 422);
    }
    if (!valid_date($date)) {
        json_out(['ok' => false, 'error' => 'Enter a valid date.'], 422);
    }
    if (!valid_time($time)) {
        json_out(['ok' => false, 'error' => 'Enter a valid time.'], 422);
    }
    $time = normalize_time($time);

    if ($id > 0) {
        $stmt = db()->prepare('UPDATE income SET title=?, source=?, amount=?, income_date=?, income_time=?, payment_method=?, is_recurring=?, note=?, updated_at=NOW() WHERE id=?');
        $stmt->execute([$title, $source, from_paisa(paisa($amount)), $date, $time, $method, $recurring, $note, $id]);
        json_out(['ok' => true, 'message' => 'Income updated', 'month' => substr($date, 0, 7)]);
    }

    $stmt = db()->prepare('INSERT INTO income (user_id, title, source, amount, income_date, income_time, payment_method, is_recurring, note) VALUES (?,?,?,?,?,?,?,?,?)');
    $stmt->execute([$userId, $title, $source, from_paisa(paisa($amount)), $date, $time, $method, $recurring, $note]);
    json_out(['ok' => true, 'message' => 'Income added', 'month' => substr($date, 0, 7)]);
} catch (Throwable $e) {
    app_log($e->getMessage());
    json_out(['ok' => false, 'error' => 'Could not save income.'], 500);
}
