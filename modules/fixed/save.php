<?php
declare(strict_types=1);
require dirname(__DIR__, 2) . '/includes/action.php';
require_admin();

try {
    $id = (int) ($_POST['id'] ?? 0);
    $isUpdate = $id > 0;
    $title = trim((string) ($_POST['title'] ?? ''));
    $categoryId = (int) ($_POST['category_id'] ?? 0);
    $amountRaw = trim((string) ($_POST['default_amount'] ?? ''));
    $dueDay = (int) ($_POST['due_day'] ?? 1);
    $note = trim((string) ($_POST['note'] ?? ''));
    if ($title === '' || $categoryId < 1) {
        json_out(['ok' => false, 'error' => 'Title and category are required.'], 422);
    }
    $dueDay = max(1, min(31, $dueDay));
    $amount = $amountRaw === '' ? null : from_paisa(paisa($amountRaw));

    $cat = db()->prepare('SELECT id FROM categories WHERE id = ? AND type = "expense"');
    $cat->execute([$categoryId]);
    if (!$cat->fetch()) {
        json_out(['ok' => false, 'error' => 'Choose a valid expense category.'], 422);
    }

    if ($id > 0) {
        db()->prepare('UPDATE fixed_templates SET title=?, category_id=?, default_amount=?, due_day=?, note=? WHERE id=?')
            ->execute([$title, $categoryId, $amount, $dueDay, $note, $id]);
    } else {
        $sort = (int) db()->query('SELECT COALESCE(MAX(sort_order),0)+1 FROM fixed_templates')->fetchColumn();
        db()->prepare('INSERT INTO fixed_templates (title, category_id, default_amount, due_day, is_active, sort_order, note) VALUES (?,?,?,?,1,?,?)')
            ->execute([$title, $categoryId, $amount, $dueDay, $sort, $note]);
        $id = (int) db()->lastInsertId();
    }

    $month = selected_month();
    ensure_month_fixed_bills($month);
    if ($amount !== null) {
        db()->prepare('UPDATE expenses SET category_id=?, title=?, amount=?, due_date=?, note=?, updated_at=NOW() WHERE fixed_template_id=? AND fixed_month=? AND is_fixed=1')
            ->execute([$categoryId, $title, $amount, due_date_for($month, $dueDay), $note, $id, $month]);
    }
    json_out(['ok' => true, 'message' => $isUpdate ? 'Fixed amount saved' : 'Template added', 'month' => $month]);
} catch (Throwable $e) {
    app_log($e->getMessage());
    json_out(['ok' => false, 'error' => 'Could not save fixed bill.'], 500);
}
