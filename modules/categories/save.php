<?php
declare(strict_types=1);
require dirname(__DIR__, 2) . '/includes/action.php';
require_admin();

try {
    $id = (int) ($_POST['id'] ?? 0);
    $name = trim((string) ($_POST['name'] ?? ''));
    $type = ($_POST['type'] ?? 'expense') === 'income' ? 'income' : 'expense';
    $icon = trim((string) ($_POST['icon'] ?? 'bi-tag'));
    $color = trim((string) ($_POST['color'] ?? '#C4A36A'));
    if ($name === '') {
        json_out(['ok' => false, 'error' => 'Name is required.'], 422);
    }
    if (!preg_match('/^bi-[a-z0-9-]+$/', $icon)) {
        $icon = 'bi-tag';
    }
    if (!preg_match('/^#[0-9A-Fa-f]{6}$/', $color)) {
        $color = '#C4A36A';
    }
    if ($id > 0) {
        db()->prepare('UPDATE categories SET name=?, type=?, icon=?, color=? WHERE id=?')->execute([$name, $type, $icon, $color, $id]);
        json_out(['ok' => true, 'message' => 'Category updated']);
    }
    $sort = (int) db()->query('SELECT COALESCE(MAX(sort_order),0)+1 FROM categories')->fetchColumn();
    db()->prepare('INSERT INTO categories (name, type, icon, color, is_active, sort_order) VALUES (?,?,?,?,1,?)')->execute([$name, $type, $icon, $color, $sort]);
    json_out(['ok' => true, 'message' => 'Category added']);
} catch (Throwable $e) {
    app_log($e->getMessage());
    json_out(['ok' => false, 'error' => 'Could not save category.'], 500);
}
