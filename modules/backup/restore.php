<?php
declare(strict_types=1);
require dirname(__DIR__, 2) . '/includes/init.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('modules/backup/index.php');
}
require_csrf();

$tables = ['users', 'categories', 'income', 'fixed_templates', 'expenses', 'budgets', 'savings_goals', 'committee', 'settings', 'udhaar_people', 'udhaar', 'udhaar_payments'];

try {
    if (empty($_FILES['backup']['tmp_name']) || !is_uploaded_file($_FILES['backup']['tmp_name'])) {
        throw new RuntimeException('Choose a backup JSON file.');
    }
    if (($_FILES['backup']['size'] ?? 0) > 8 * 1024 * 1024) {
        throw new RuntimeException('Backup file is too large.');
    }
    $json = json_decode((string) file_get_contents($_FILES['backup']['tmp_name']), true);
    if (!is_array($json) || empty($json['tables']) || !is_array($json['tables'])) {
        throw new RuntimeException('Invalid backup file.');
    }

    $allowed = [];
    foreach ($tables as $t) {
        $allowed[$t] = [];
        foreach (db()->query('SHOW COLUMNS FROM `' . $t . '`') as $col) {
            $allowed[$t][$col['Field']] = true;
        }
    }

    db()->beginTransaction();
    db()->exec('SET FOREIGN_KEY_CHECKS=0');
    foreach (array_reverse($tables) as $t) {
        db()->exec('DELETE FROM `' . $t . '`');
    }
    foreach ($tables as $t) {
        $rows = $json['tables'][$t] ?? [];
        if (!$rows || !is_array($rows)) {
            continue;
        }
        foreach ($rows as $row) {
            if (!is_array($row) || !$row) {
                continue;
            }
            $cols = array_keys($row);
            foreach ($cols as $col) {
                if (!isset($allowed[$t][$col])) {
                    throw new RuntimeException('Invalid backup file.');
                }
            }
            $colSql = implode(',', array_map(fn($c) => '`' . $c . '`', $cols));
            $ph = implode(',', array_fill(0, count($cols), '?'));
            $ins = db()->prepare('INSERT INTO `' . $t . '` (' . $colSql . ') VALUES (' . $ph . ')');
            $ins->execute(array_map(fn($c) => $row[$c], $cols));
        }
    }
    db()->exec('SET FOREIGN_KEY_CHECKS=1');
    db()->commit();
    clear_app_schema_ready();
    ensure_time_columns(db());
    ensure_udhaar_schema(db());
    mark_app_schema_ready();
    flash('success', 'Backup restored successfully.');
} catch (Throwable $e) {
    if (db()->inTransaction()) {
        db()->rollBack();
    }
    try {
        db()->exec('SET FOREIGN_KEY_CHECKS=1');
    } catch (Throwable $ignored) {
    }
    app_log($e->getMessage());
    flash('error', $e instanceof RuntimeException ? $e->getMessage() : 'Restore failed. Check the file and try again.');
}
redirect('modules/backup/index.php');
