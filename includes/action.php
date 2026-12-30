<?php
declare(strict_types=1);

require __DIR__ . '/init.php';
require_login();
merge_json_body();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(['ok' => false, 'error' => 'POST required'], 405);
}

require_csrf();
