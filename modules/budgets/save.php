<?php
declare(strict_types=1);
require dirname(__DIR__, 2) . '/includes/action.php';
require_admin();

try {
    $categoryId = (int) ($_POST['category_id'] ?? 0);
    $month = valid_month($_POST['month'] ?? '') ? $_POST['month'] : selected_month();
    $limit = (string) ($_POST['limit_amount'] ?? '');
    if ($categoryId < 1 || paisa($limit) <= 0) {
        json_out(['ok' => false, 'error' => 'Choose a category and a limit greater than 0.'], 422);
    }
    $cat = db()->prepare('SELECT id FROM categories WHERE id = ? AND type = "expense"');
    $cat->execute([$categoryId]);
    if (!$cat->fetch()) {
        json_out(['ok' => false, 'error' => 'Choose a valid expense category.'], 422);
    }
    db()->prepare('INSERT INTO budgets (category_id, month, limit_amount) VALUES (?,?,?) ON DUPLICATE KEY UPDATE limit_amount = VALUES(limit_amount)')
        ->execute([$categoryId, $month, from_paisa(paisa($limit))]);
    json_out(['ok' => true, 'message' => 'Budget saved']);
} catch (Throwable $e) {
    app_log($e->getMessage());
    json_out(['ok' => false, 'error' => 'Could not save budget.'], 500);
}
