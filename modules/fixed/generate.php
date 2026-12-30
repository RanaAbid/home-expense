<?php
declare(strict_types=1);
require dirname(__DIR__, 2) . '/includes/action.php';
require_admin();

$month = valid_month($_POST['month'] ?? '') ? $_POST['month'] : selected_month();
$result = ensure_month_fixed_bills($month);
$created = $result['created'];
$skipped = $result['skipped'];
json_out(['ok' => true, 'message' => "Created {$created}, skipped {$skipped} (already generated).", 'created' => $created, 'skipped' => $skipped]);
