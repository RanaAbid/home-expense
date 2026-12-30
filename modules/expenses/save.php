<?php
declare(strict_types=1);
require dirname(__DIR__, 2) . '/includes/action.php';

$userId = (int) current_user()['id'];

try {
    $id = (int) ($_POST['id'] ?? 0);
    $title = trim((string) ($_POST['title'] ?? ''));
    $categoryId = (int) ($_POST['category_id'] ?? 0);
    $amount = (string) ($_POST['amount'] ?? '');
    $date = (string) ($_POST['expense_date'] ?? '');
    $due = trim((string) ($_POST['due_date'] ?? '')) ?: null;
    $status = ($_POST['status'] ?? 'unpaid') === 'paid' ? 'paid' : 'unpaid';
    $method = (string) ($_POST['payment_method'] ?? 'cash');
    $note = trim((string) ($_POST['note'] ?? ''));
    $methods = array_keys(payment_methods());
    if (!in_array($method, $methods, true)) {
        $method = 'cash';
    }

    if ($title === '' || $categoryId < 1 || $date === '') {
        json_out(['ok' => false, 'error' => 'Title, category and date are required.'], 422);
    }
    if (paisa($amount) <= 0) {
        json_out(['ok' => false, 'error' => 'Amount must be greater than 0.'], 422);
    }
    if (!valid_date($date)) {
        json_out(['ok' => false, 'error' => 'Enter a valid date.'], 422);
    }
    if ($due !== null && !valid_date($due)) {
        json_out(['ok' => false, 'error' => 'Enter a valid due date.'], 422);
    }

    $cat = db()->prepare('SELECT id FROM categories WHERE id = ? AND type = "expense"');
    $cat->execute([$categoryId]);
    if (!$cat->fetch()) {
        json_out(['ok' => false, 'error' => 'Choose a valid expense category.'], 422);
    }

    $attachment = null;
    if (!empty($_FILES['attachment']['name'])) {
        $attachment = handle_upload($_FILES['attachment']);
    }

    if ($id > 0) {
        if (!is_admin()) {
            json_out(['ok' => false, 'error' => 'Only admin can edit expenses.'], 403);
        }
        if ($attachment) {
            $old = db()->prepare('SELECT attachment FROM expenses WHERE id = ?');
            $old->execute([$id]);
            $prev = $old->fetch();
            $stmt = db()->prepare('UPDATE expenses SET category_id=?, title=?, amount=?, expense_date=?, due_date=?, status=?, payment_method=?, attachment=?, note=?, updated_at=NOW() WHERE id=?');
            $stmt->execute([$categoryId, $title, from_paisa(paisa($amount)), $date, $due, $status, $method, $attachment, $note, $id]);
            if (!empty($prev['attachment'])) {
                $p = dirname(__DIR__, 2) . '/uploads/bills/' . basename($prev['attachment']);
                if (is_file($p)) {
                    @unlink($p);
                }
            }
        } else {
            $stmt = db()->prepare('UPDATE expenses SET category_id=?, title=?, amount=?, expense_date=?, due_date=?, status=?, payment_method=?, note=?, updated_at=NOW() WHERE id=?');
            $stmt->execute([$categoryId, $title, from_paisa(paisa($amount)), $date, $due, $status, $method, $note, $id]);
        }
        json_out(['ok' => true, 'message' => 'Expense updated', 'month' => substr($date, 0, 7)]);
    }

    $stmt = db()->prepare('INSERT INTO expenses (user_id, category_id, title, amount, expense_date, due_date, status, payment_method, is_fixed, attachment, note) VALUES (?,?,?,?,?,?,?,?,0,?,?)');
    $stmt->execute([$userId, $categoryId, $title, from_paisa(paisa($amount)), $date, $due, $status, $method, $attachment, $note]);
    json_out(['ok' => true, 'message' => 'Expense added', 'month' => substr($date, 0, 7)]);
} catch (Throwable $e) {
    app_log($e->getMessage());
    $msg = $e->getMessage() ?: 'Could not save expense.';
    $code = str_contains($msg, 'allowed') || str_contains($msg, '5MB') || str_contains($msg, 'upload') ? 422 : 500;
    json_out(['ok' => false, 'error' => $code === 500 ? 'Could not save expense.' : $msg], $code);
}
