<?php
declare(strict_types=1);

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function app_base(): string
{
    static $base = null;
    if ($base !== null) {
        return $base;
    }
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    if (preg_match('#^(.*?)/modules/#', $script, $m)) {
        $base = $m[1];
    } else {
        $base = rtrim(str_replace('\\', '/', dirname($script)), '/');
    }
    if ($base === '/' || $base === '\\' || $base === '.') {
        $base = '';
    }
    return $base;
}

function url(string $path = ''): string
{
    return app_base() . '/' . ltrim($path, '/');
}

function asset(string $path): string
{
    return url('assets/' . ltrim($path, '/'));
}

function is_ajax(): bool
{
    return strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest'
        || str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
}

function json_out(array $data, int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function take_flashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

function app_log(string $message): void
{
    $dir = dirname(__DIR__) . '/logs';
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    @file_put_contents($dir . '/app.log', date('c') . ' ' . $message . PHP_EOL, FILE_APPEND);
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    $cfg = $GLOBALS['app_config'];
    $dsn = sprintf('mysql:host=%s;dbname=%s;charset=%s', $cfg['db_host'], $cfg['db_name'], $cfg['db_charset']);
    $pdo = new PDO($dsn, $cfg['db_user'], $cfg['db_pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    if (!app_schema_ready()) {
        ensure_time_columns($pdo);
        ensure_udhaar_schema($pdo);
        mark_app_schema_ready();
    }
    return $pdo;
}

function schema_marker_path(): string
{
    return dirname(__DIR__) . '/logs/.schema-he-3';
}

function app_schema_ready(): bool
{
    return is_file(schema_marker_path());
}

function mark_app_schema_ready(): void
{
    $path = schema_marker_path();
    $dir = dirname($path);
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    @file_put_contents($path, date('c'), LOCK_EX);
}

function clear_app_schema_ready(): void
{
    $path = schema_marker_path();
    if (is_file($path)) {
        @unlink($path);
    }
}

function table_columns(PDO $pdo, string $table): array
{
    $cols = [];
    foreach ($pdo->query('SHOW COLUMNS FROM `' . $table . '`') as $row) {
        $cols[$row['Field']] = true;
    }
    return $cols;
}

function ensure_time_columns(PDO $pdo): void
{
    $needed = [
        'income' => ['income_time'],
        'expenses' => ['expense_time', 'due_time'],
        'savings_goals' => ['target_time'],
        'udhaar' => ['entry_time', 'due_time'],
    ];
    foreach ($needed as $table => $columns) {
        $existing = table_columns($pdo, $table);
        foreach ($columns as $column) {
            if (empty($existing[$column])) {
                $pdo->exec('ALTER TABLE `' . $table . '` ADD `' . $column . '` TIME NULL');
            }
        }
    }
}

function column_exists(PDO $pdo, string $table, string $column): bool
{
    return !empty(table_columns($pdo, $table)[$column]);
}

function table_exists(PDO $pdo, string $table): bool
{
    $stmt = $pdo->prepare('SELECT 1 FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?');
    $stmt->execute([$table]);
    return (bool) $stmt->fetchColumn();
}

function ensure_udhaar_schema(PDO $pdo): void
{
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS udhaar_people (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(120) NOT NULL,
            phone VARCHAR(30) NULL,
            note TEXT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_udhaar_person_name (name)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS udhaar_payments (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            udhaar_id INT UNSIGNED NOT NULL,
            amount DECIMAL(12,2) NOT NULL,
            paid_date DATE NOT NULL,
            paid_time TIME NOT NULL,
            payment_method VARCHAR(40) NOT NULL DEFAULT "cash",
            note TEXT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY idx_udhaar_pay_entry (udhaar_id),
            CONSTRAINT fk_udhaar_pay_entry FOREIGN KEY (udhaar_id) REFERENCES udhaar(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );
    $cols = table_columns($pdo, 'udhaar');
    if (empty($cols['person_id'])) {
        $pdo->exec('ALTER TABLE udhaar ADD person_id INT UNSIGNED NULL, ADD KEY idx_udhaar_person (person_id)');
    }
    if (empty($cols['paid_amount'])) {
        $pdo->exec('ALTER TABLE udhaar ADD paid_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00');
    }
    if (empty($cols['payment_method'])) {
        $pdo->exec('ALTER TABLE udhaar ADD payment_method VARCHAR(40) NOT NULL DEFAULT "cash"');
    }
    $idx = $pdo->query("SHOW INDEX FROM udhaar WHERE Key_name = 'idx_udhaar_status'")->fetch();
    if (!$idx) {
        $pdo->exec('ALTER TABLE udhaar ADD KEY idx_udhaar_status (status, type)');
    }
    $dueIdx = $pdo->query("SHOW INDEX FROM udhaar WHERE Key_name = 'idx_udhaar_due'")->fetch();
    if (!$dueIdx) {
        $pdo->exec('ALTER TABLE udhaar ADD KEY idx_udhaar_due (status, due_date)');
    }

    $unlinked = (int) $pdo->query('SELECT COUNT(*) FROM udhaar WHERE person_id IS NULL OR person_id = 0')->fetchColumn();
    if ($unlinked > 0) {
        $names = $pdo->query('SELECT DISTINCT person_name FROM udhaar WHERE person_name <> "" AND (person_id IS NULL OR person_id = 0)')->fetchAll(PDO::FETCH_COLUMN);
        $ins = $pdo->prepare('INSERT IGNORE INTO udhaar_people (name) VALUES (?)');
        $find = $pdo->prepare('SELECT id FROM udhaar_people WHERE name = ?');
        $link = $pdo->prepare('UPDATE udhaar SET person_id = ? WHERE person_name = ? AND (person_id IS NULL OR person_id = 0)');
        foreach ($names as $name) {
            $ins->execute([(string) $name]);
            $find->execute([(string) $name]);
            $personId = (int) $find->fetchColumn();
            if ($personId > 0) {
                $link->execute([$personId, (string) $name]);
            }
        }
    }
    $pdo->exec("UPDATE udhaar SET paid_amount = amount WHERE status = 'settled' AND paid_amount = 0");
}

function text_len(string $value): int
{
    return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
}

function udhaar_method(?string $method): string
{
    $method = (string) $method;
    return isset(payment_methods()[$method]) ? $method : 'cash';
}

function valid_money(string $amount): bool
{
    $p = paisa($amount);
    return $p > 0 && $p <= 999999999999;
}

function udhaar_upsert_person(string $name, ?string $phone = null, ?string $note = null): int
{
    $find = db()->prepare('SELECT id, phone, note FROM udhaar_people WHERE name = ?');
    $find->execute([$name]);
    $row = $find->fetch();
    if ($row) {
        $id = (int) $row['id'];
        $newPhone = $phone !== null && $phone !== '' ? $phone : $row['phone'];
        $newNote = $note !== null && $note !== '' ? $note : $row['note'];
        if ($newPhone !== $row['phone'] || $newNote !== $row['note']) {
            db()->prepare('UPDATE udhaar_people SET phone = ?, note = ? WHERE id = ?')->execute([$newPhone, $newNote, $id]);
        }
        return $id;
    }
    db()->prepare('INSERT INTO udhaar_people (name, phone, note) VALUES (?, ?, ?)')->execute([
        $name,
        $phone !== '' ? $phone : null,
        $note !== '' ? $note : null,
    ]);
    return (int) db()->lastInsertId();
}

function valid_phone(?string $phone): bool
{
    $phone = trim((string) $phone);
    return $phone === '' || preg_match('/^[0-9+\\-\\s]{7,30}$/', $phone) === 1;
}

function udhaar_remaining(array $row): string
{
    $left = paisa($row['amount'] ?? 0) - paisa($row['paid_amount'] ?? 0);
    return from_paisa(max(0, $left));
}

function udhaar_balance_label(int $lenaPaisa, int $denaPaisa): string
{
    $net = $lenaPaisa - $denaPaisa;
    if ($net > 0) {
        return 'Lena hai ' . format_pkr_paisa($net);
    }
    if ($net < 0) {
        return 'Dena hai ' . format_pkr_paisa(-$net);
    }
    return 'Clear';
}

function udhaar_apply_person_payment(int $personId, string $type, int $payPaisa, string $date, string $time, string $method, ?string $note): int
{
    $stmt = db()->prepare("SELECT * FROM udhaar WHERE person_id = ? AND type = ? AND status = 'pending' ORDER BY date ASC, entry_time ASC, id ASC FOR UPDATE");
    $stmt->execute([$personId, $type]);
    $rows = $stmt->fetchAll();
    $open = 0;
    foreach ($rows as $row) {
        $open += max(0, paisa($row['amount']) - paisa($row['paid_amount']));
    }
    if ($open <= 0) {
        throw new RuntimeException($type === 'lena' ? 'Is person se koi lena baqi nahi.' : 'Is person ko koi dena baqi nahi.');
    }
    if ($payPaisa > $open) {
        throw new RuntimeException('Payment remaining balance se zyada nahi ho sakti.');
    }

    $left = $payPaisa;
    $ins = db()->prepare('INSERT INTO udhaar_payments (udhaar_id, amount, paid_date, paid_time, payment_method, note) VALUES (?,?,?,?,?,?)');
    $upd = db()->prepare('UPDATE udhaar SET paid_amount = ?, status = ? WHERE id = ?');
    $applied = 0;
    foreach ($rows as $row) {
        if ($left <= 0) {
            break;
        }
        $remaining = max(0, paisa($row['amount']) - paisa($row['paid_amount']));
        if ($remaining <= 0) {
            continue;
        }
        $take = min($left, $remaining);
        $ins->execute([(int) $row['id'], from_paisa($take), $date, $time, $method, $note]);
        $paid = paisa($row['paid_amount']) + $take;
        $status = $paid >= paisa($row['amount']) ? 'settled' : 'pending';
        $upd->execute([from_paisa($paid), $status, (int) $row['id']]);
        $left -= $take;
        $applied++;
    }
    return $applied;
}

function setting(string $key, ?string $default = null): ?string
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        try {
            foreach (db()->query('SELECT `key`, `value` FROM settings') as $row) {
                $cache[$row['key']] = $row['value'];
            }
        } catch (Throwable $e) {
            return $default;
        }
    }
    return array_key_exists($key, $cache) ? (string) $cache[$key] : $default;
}

function setting_set(string $key, string $value): void
{
    $stmt = db()->prepare('INSERT INTO settings (`key`, `value`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)');
    $stmt->execute([$key, $value]);
}

function paisa(mixed $amount): int
{
    if ($amount === null || $amount === '') {
        return 0;
    }
    $clean = str_replace([',', ' '], '', (string) $amount);
    return (int) round(((float) $clean) * 100);
}

function from_paisa(int $paisa): string
{
    return number_format($paisa / 100, 2, '.', '');
}

function format_pkr(mixed $amount, bool $withLabel = true): string
{
    $n = (int) round((float) $amount);
    $neg = $n < 0;
    $n = abs($n);
    $s = (string) $n;
    if (strlen($s) > 3) {
        $last3 = substr($s, -3);
        $rest = substr($s, 0, -3);
        $rest = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest) ?? $rest;
        $s = $rest . ',' . $last3;
    }
    $label = $withLabel ? ((setting('currency', 'Rs') ?: 'Rs') . ' ') : '';
    return ($neg ? '-' : '') . $label . $s;
}

function format_pkr_paisa(int $paisa, bool $withLabel = true): string
{
    return format_pkr($paisa / 100, $withLabel);
}

function format_date(?string $date, ?string $time = null): string
{
    if (!$date) {
        return '—';
    }
    $t = strtotime($date);
    if (!$t) {
        return $date;
    }
    $out = date('d-M-Y', $t);
    $clock = time_input($time);
    if ($clock !== '') {
        $out .= ' ' . date('h:i A', strtotime($clock));
    }
    return $out;
}

function time_input(?string $time): string
{
    $time = trim((string) $time);
    return preg_match('/^([01]\d|2[0-3]):[0-5]\d/', $time, $m) ? $m[0] : '';
}

function valid_time(?string $time): bool
{
    return is_string($time) && preg_match('/^([01]\d|2[0-3]):[0-5]\d(?::[0-5]\d)?$/', $time) === 1;
}

function normalize_time(?string $time): ?string
{
    $clock = time_input($time);
    return $clock === '' ? null : $clock . ':00';
}

function month_label(string $ym): string
{
    $t = strtotime($ym . '-01');
    return $t ? date('F Y', $t) : $ym;
}

function valid_month(?string $ym): bool
{
    return is_string($ym) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $ym) === 1;
}

function valid_date(?string $date): bool
{
    if (!is_string($date) || !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $m)) {
        return false;
    }
    return checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
}

function like_term(string $q): string
{
    return '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q) . '%';
}

function current_month(): string
{
    return date('Y-m');
}

function selected_month(): string
{
    $start = setting('start_month', '2027-01') ?: '2027-01';
    if (!empty($_GET['month']) && valid_month($_GET['month'])) {
        $_SESSION['month'] = $_GET['month'];
    }
    if (!empty($_SESSION['month']) && valid_month($_SESSION['month'])) {
        return $_SESSION['month'];
    }
    $now = current_month();
    $_SESSION['month'] = ($now < $start) ? $start : $now;
    return $_SESSION['month'];
}

function month_shift(string $ym, int $delta): string
{
    $dt = DateTime::createFromFormat('Y-m-d', $ym . '-01') ?: new DateTime($ym . '-01');
    $dt->modify(($delta >= 0 ? '+' : '') . $delta . ' month');
    return $dt->format('Y-m');
}

function month_start(string $ym): string
{
    return $ym . '-01';
}

function month_end(string $ym): string
{
    return date('Y-m-t', strtotime($ym . '-01'));
}

function due_date_for(string $ym, int $day): string
{
    $last = (int) date('t', strtotime($ym . '-01'));
    $day = max(1, min($day, $last));
    return sprintf('%s-%02d', $ym, $day);
}

function payment_methods(): array
{
    return [
        'cash' => 'Cash',
        'bank' => 'Bank',
        'easypaisa' => 'Easypaisa',
        'jazzcash' => 'JazzCash',
        'card' => 'Card',
        'other' => 'Other',
    ];
}

function categories_list(string $type = 'expense', bool $activeOnly = true): array
{
    $sql = 'SELECT * FROM categories WHERE type = ?';
    if ($activeOnly) {
        $sql .= ' AND is_active = 1';
    }
    $sql .= ' ORDER BY sort_order, name';
    $stmt = db()->prepare($sql);
    $stmt->execute([$type]);
    return $stmt->fetchAll();
}

function ensure_month_fixed_bills(string $month): array
{
    $created = 0;
    $skipped = 0;
    if (!valid_month($month) || !is_admin()) {
        return compact('created', 'skipped');
    }
    $userId = (int) (current_user()['id'] ?? 0);
    if ($userId < 1) {
        return compact('created', 'skipped');
    }
    $templates = db()->query('SELECT * FROM fixed_templates WHERE is_active = 1 ORDER BY sort_order')->fetchAll();
    $check = db()->prepare('SELECT id FROM expenses WHERE fixed_template_id = ? AND fixed_month = ?');
    $ins = db()->prepare('INSERT INTO expenses (user_id, category_id, title, amount, expense_date, due_date, status, payment_method, is_fixed, fixed_template_id, fixed_month, note) VALUES (?,?,?,?,?,?, "unpaid", "cash", 1, ?, ?, ?)');
    foreach ($templates as $t) {
        $check->execute([(int) $t['id'], $month]);
        if ($check->fetch()) {
            $skipped++;
            continue;
        }
        $amount = $t['default_amount'] === null ? '0.00' : $t['default_amount'];
        $ins->execute([$userId, $t['category_id'], $t['title'], $amount, month_start($month), due_date_for($month, (int) $t['due_day']), $t['id'], $month, $t['note']]);
        $created++;
    }
    return compact('created', 'skipped');
}

function ensure_fixed_bills_through(string $month): void
{
    $start = setting('start_month', '2027-01') ?: '2027-01';
    if (!valid_month($month) || $month < $start) {
        return;
    }
    $cursor = $start;
    $guard = 0;
    while ($cursor <= $month && $guard < 240) {
        ensure_month_fixed_bills($cursor);
        $cursor = month_shift($cursor, 1);
        $guard++;
    }
}

function month_income_paisa(string $ym): int
{
    $stmt = db()->prepare('SELECT COALESCE(SUM(amount),0) FROM income WHERE income_date BETWEEN ? AND ?');
    $stmt->execute([month_start($ym), month_end($ym)]);
    return paisa($stmt->fetchColumn());
}

function month_expense_paisa(string $ym, ?string $status = null, ?int $isFixed = null): int
{
    $sql = 'SELECT COALESCE(SUM(amount),0) FROM expenses WHERE expense_date BETWEEN ? AND ?';
    $args = [month_start($ym), month_end($ym)];
    if ($status) {
        $sql .= ' AND status = ?';
        $args[] = $status;
    }
    if ($isFixed !== null) {
        $sql .= ' AND is_fixed = ?';
        $args[] = $isFixed;
    }
    $stmt = db()->prepare($sql);
    $stmt->execute($args);
    return paisa($stmt->fetchColumn());
}

function carry_forward_paisa(string $ym): int
{
    $start = setting('start_month', '2027-01') ?: '2027-01';
    $opening = paisa(setting('opening_balance', '0'));
    if ($ym <= $start) {
        return $opening;
    }
    $cf = $opening;
    $cursor = $start;
    $guard = 0;
    while ($cursor < $ym && $guard < 240) {
        $cf += month_income_paisa($cursor) - month_expense_paisa($cursor);
        $cursor = month_shift($cursor, 1);
        $guard++;
    }
    return $cf;
}

function month_summary(string $ym): array
{
    $income = month_income_paisa($ym);
    $expenses = month_expense_paisa($ym);
    $paid = month_expense_paisa($ym, 'paid');
    $unpaid = month_expense_paisa($ym, 'unpaid');
    $fixed = month_expense_paisa($ym, null, 1);
    $random = $expenses - $fixed;
    $carry = carry_forward_paisa($ym);
    $balance = $carry + $income - $expenses;
    $cash = $carry + $income - $paid;
    $rate = $income > 0 ? (($income - $expenses) / $income) * 100 : 0.0;
    return compact('income', 'expenses', 'paid', 'unpaid', 'fixed', 'random', 'carry', 'balance', 'cash', 'rate');
}

function savings_rate(int $incomePaisa, int $expensePaisa): float
{
    if ($incomePaisa <= 0) {
        return 0.0;
    }
    return (($incomePaisa - $expensePaisa) / $incomePaisa) * 100;
}

function category_spend(string $ym): array
{
    $stmt = db()->prepare(
        'SELECT c.id, c.name, c.color, c.icon, COALESCE(SUM(e.amount),0) AS spent
         FROM categories c
         LEFT JOIN expenses e ON e.category_id = c.id AND e.expense_date BETWEEN ? AND ?
         WHERE c.type = "expense"
         GROUP BY c.id, c.name, c.color, c.icon
         ORDER BY spent DESC, c.sort_order'
    );
    $stmt->execute([month_start($ym), month_end($ym)]);
    return $stmt->fetchAll();
}

function setup_progress(): array
{
    $ym = selected_month();
    $income = (int) db()->query('SELECT COUNT(*) FROM income')->fetchColumn();
    $stmt = db()->prepare('SELECT COUNT(*) FROM expenses WHERE is_fixed = 1 AND expense_date BETWEEN ? AND ?');
    $stmt->execute([month_start($ym), month_end($ym)]);
    $fixed = (int) $stmt->fetchColumn();
    $b = db()->prepare('SELECT COUNT(*) FROM budgets WHERE month = ?');
    $b->execute([$ym]);
    $budgets = (int) $b->fetchColumn();
    $goals = (int) db()->query("SELECT COUNT(*) FROM savings_goals WHERE status = 'active'")->fetchColumn();
    $dueSet = (int) db()->query('SELECT COUNT(*) FROM fixed_templates WHERE is_active = 1 AND due_day BETWEEN 1 AND 31')->fetchColumn();
    $steps = [
        ['ok' => $dueSet > 0, 'label' => 'Fixed bills check', 'href' => 'modules/fixed/index.php'],
        ['ok' => $dueSet > 0, 'label' => 'Due dates set', 'href' => 'modules/fixed/index.php'],
        ['ok' => $income > 0, 'label' => 'Income added', 'href' => 'modules/income/index.php'],
        ['ok' => $fixed > 0, 'label' => 'Fixed bills generated', 'href' => 'modules/fixed/index.php'],
        ['ok' => ((int) db()->query('SELECT COUNT(*) FROM expenses WHERE is_fixed = 0')->fetchColumn()) > 0, 'label' => 'Daily expenses added', 'href' => 'modules/expenses/index.php'],
        ['ok' => $budgets > 0, 'label' => 'Budgets set', 'href' => 'modules/budgets/index.php'],
        ['ok' => $goals > 0, 'label' => 'Savings goal set', 'href' => 'modules/savings/index.php'],
    ];
    $done = count(array_filter($steps, fn($s) => $s['ok']));
    $pct = (int) round(($done / count($steps)) * 100);
    return ['steps' => $steps, 'done' => $done, 'total' => count($steps), 'pct' => $pct];
}

function handle_upload(array $file): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if (($file['error'] ?? 0) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('File upload failed. Try a smaller file.');
    }
    if (($file['size'] ?? 0) > 5 * 1024 * 1024) {
        throw new RuntimeException('File must be 5MB or smaller.');
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $map = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'application/pdf' => 'pdf',
    ];
    if (!isset($map[$mime])) {
        throw new RuntimeException('Only JPG, PNG, WEBP or PDF files are allowed.');
    }
    $name = bin2hex(random_bytes(16)) . '.' . $map[$mime];
    $destDir = dirname(__DIR__) . '/uploads/bills';
    if (!is_dir($destDir)) {
        mkdir($destDir, 0755, true);
    }
    if (!move_uploaded_file($file['tmp_name'], $destDir . '/' . $name)) {
        throw new RuntimeException('Could not save the uploaded file.');
    }
    return $name;
}

function month_options(int $back = 6, int $forward = 12): array
{
    $start = setting('start_month', '2027-01') ?: '2027-01';
    $from = month_shift($start, -$back);
    $to = month_shift(max(current_month(), selected_month()), $forward);
    $out = [];
    $c = $from;
    $guard = 0;
    while ($c <= $to && $guard < 80) {
        $out[] = $c;
        $c = month_shift($c, 1);
        $guard++;
    }
    return $out;
}

function merge_json_body(): void
{
    $ct = $_SERVER['CONTENT_TYPE'] ?? $_SERVER['HTTP_CONTENT_TYPE'] ?? '';
    if (!str_contains($ct, 'application/json')) {
        return;
    }
    $raw = file_get_contents('php://input');
    $data = json_decode($raw ?: '[]', true);
    if (is_array($data)) {
        $_POST = array_merge($_POST, $data);
    }
}

function require_installed(): void
{
    $root = dirname(__DIR__);
    if (!is_file($root . '/config/config.php') || !is_file($root . '/config/installed.lock')) {
        header('Location: ' . url('install.php'));
        exit;
    }
}
