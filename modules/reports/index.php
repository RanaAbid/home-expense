<?php
declare(strict_types=1);
require dirname(__DIR__, 2) . '/includes/init.php';
require_login();

$type = (string) ($_GET['type'] ?? 'monthly');
$month = selected_month();
$year = (int) ($_GET['year'] ?? substr($month, 0, 4));
if ($year < 2000 || $year > 2100) {
    $year = (int) substr($month, 0, 4);
}
$from = (string) ($_GET['from'] ?? month_start($month));
$to = (string) ($_GET['to'] ?? month_end($month));
if (!valid_date($from)) {
    $from = month_start($month);
}
if (!valid_date($to)) {
    $to = month_end($month);
}
if ($from > $to) {
    [$from, $to] = [$to, $from];
}
$horizon = $month;
if ($type === 'quarterly' || $type === 'annual') {
    $horizon = sprintf('%04d-12', $year);
} elseif ($type === 'custom') {
    $toMonth = substr($to, 0, 7);
    if (valid_month($toMonth) && $toMonth > $horizon) {
        $horizon = $toMonth;
    }
}
ensure_fixed_bills_through($horizon);

function report_range_summary(string $from, string $to): array
{
    $inc = db()->prepare('SELECT COALESCE(SUM(amount),0) FROM income WHERE income_date BETWEEN ? AND ?');
    $inc->execute([$from, $to]);
    $income = paisa($inc->fetchColumn());
    $ex = db()->prepare('SELECT COALESCE(SUM(amount),0) FROM expenses WHERE expense_date BETWEEN ? AND ?');
    $ex->execute([$from, $to]);
    $expenses = paisa($ex->fetchColumn());
    $paidS = db()->prepare("SELECT COALESCE(SUM(amount),0) FROM expenses WHERE status='paid' AND expense_date BETWEEN ? AND ?");
    $paidS->execute([$from, $to]);
    $paid = paisa($paidS->fetchColumn());
    $fixS = db()->prepare('SELECT COALESCE(SUM(amount),0) FROM expenses WHERE is_fixed=1 AND expense_date BETWEEN ? AND ?');
    $fixS->execute([$from, $to]);
    $fixed = paisa($fixS->fetchColumn());
    return [
        'income' => $income,
        'expenses' => $expenses,
        'paid' => $paid,
        'unpaid' => $expenses - $paid,
        'fixed' => $fixed,
        'random' => $expenses - $fixed,
        'balance' => $income - $expenses,
        'rate' => savings_rate($income, $expenses),
    ];
}

$csvRows = [];
$heading = 'Monthly report';

if ($type === 'quarterly') {
    $heading = 'Quarterly report ' . $year;
    $quarters = [];
    for ($q = 1; $q <= 4; $q++) {
        $sm = sprintf('%04d-%02d', $year, ($q - 1) * 3 + 1);
        $em = month_shift($sm, 2);
        $s1 = month_summary($sm);
        $s2 = month_summary(month_shift($sm, 1));
        $s3 = month_summary($em);
        $s = [
            'income' => $s1['income'] + $s2['income'] + $s3['income'],
            'expenses' => $s1['expenses'] + $s2['expenses'] + $s3['expenses'],
            'paid' => $s1['paid'] + $s2['paid'] + $s3['paid'],
            'unpaid' => $s1['unpaid'] + $s2['unpaid'] + $s3['unpaid'],
            'fixed' => $s1['fixed'] + $s2['fixed'] + $s3['fixed'],
            'random' => $s1['random'] + $s2['random'] + $s3['random'],
            'balance' => $s3['balance'],
            'rate' => savings_rate($s1['income'] + $s2['income'] + $s3['income'], $s1['expenses'] + $s2['expenses'] + $s3['expenses']),
        ];
        $quarters[$q] = $s;
        $csvRows[] = ['Q'.$q, from_paisa($s['income']), from_paisa($s['expenses']), from_paisa($s['balance'])];
    }
} elseif ($type === 'annual') {
    $heading = 'Annual report ' . $year;
    $months = [];
    $best = null; $worst = null;
    for ($m = 1; $m <= 12; $m++) {
        $ym = sprintf('%04d-%02d', $year, $m);
        $s = month_summary($ym);
        $months[$ym] = $s;
        $csvRows[] = [$ym, from_paisa($s['income']), from_paisa($s['expenses']), from_paisa($s['balance'])];
        if ($best === null || $s['balance'] > $best['balance']) $best = $s + ['ym' => $ym];
        if ($worst === null || $s['balance'] < $worst['balance']) $worst = $s + ['ym' => $ym];
    }
    $yearSum = report_range_summary($year . '-01-01', $year . '-12-31');
    $prevYear = report_range_summary(($year-1) . '-01-01', ($year-1) . '-12-31');
} elseif ($type === 'custom') {
    $heading = 'Custom report';
    $sum = report_range_summary($from, $to);
    $csvRows[] = ['Income', from_paisa($sum['income'])];
    $csvRows[] = ['Expenses', from_paisa($sum['expenses'])];
    $csvRows[] = ['Balance', from_paisa($sum['balance'])];
} else {
    $type = 'monthly';
    $sum = month_summary($month);
    $prev = month_summary(month_shift($month, -1));
    $cats = category_spend($month);
    $heading = 'Monthly report · ' . month_label($month);
    $csvRows[] = ['Income', from_paisa($sum['income'])];
    $csvRows[] = ['Fixed', from_paisa($sum['fixed'])];
    $csvRows[] = ['Random', from_paisa($sum['random'])];
    $csvRows[] = ['Total expenses', from_paisa($sum['expenses'])];
    $csvRows[] = ['Paid', from_paisa($sum['paid'])];
    $csvRows[] = ['Unpaid', from_paisa($sum['unpaid'])];
    $csvRows[] = ['Balance', from_paisa($sum['balance'])];
    $csvRows[] = ['Savings rate %', number_format($sum['rate'], 2)];
    foreach ($cats as $c) $csvRows[] = [$c['name'], $c['spent']];
}

if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="report-' . $type . '.csv"');
    $out = fopen('php://output', 'w');
    fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));
    fputcsv($out, ['Home Expenses', $heading], ',', '"', '\\');
    foreach ($csvRows as $row) fputcsv($out, $row, ',', '"', '\\');
    fclose($out);
    exit;
}

$pageTitle = 'Reports';
$pageSubtitle = $heading;
$active = 'reports';
require dirname(__DIR__, 2) . '/includes/header.php';

function pct_change(int $now, int $prev): string {
    if ($prev === 0) return $now === 0 ? '0%' : 'n/a';
    $p = (($now - $prev) / abs($prev)) * 100;
    return ($p >= 0 ? '+' : '-') . number_format(abs($p), 1) . '%';
}
?>
<div class="d-flex gap-2 flex-wrap mb-3 no-print">
  <a class="btn <?= $type==='monthly'?'btn-gold':'btn-soft' ?>" href="?type=monthly&month=<?= e($month) ?>">Monthly</a>
  <a class="btn <?= $type==='quarterly'?'btn-gold':'btn-soft' ?>" href="?type=quarterly&year=<?= $year ?>">Quarterly</a>
  <a class="btn <?= $type==='annual'?'btn-gold':'btn-soft' ?>" href="?type=annual&year=<?= $year ?>">Annual</a>
  <a class="btn <?= $type==='custom'?'btn-gold':'btn-soft' ?>" href="?type=custom">Custom</a>
  <a class="btn btn-ghost" href="?<?= e(http_build_query(array_merge($_GET, ['export'=>'csv']))) ?>">CSV / Excel</a>
  <button class="btn btn-ghost" onclick="window.print()">Print / PDF</button>
</div>

<?php if ($type === 'monthly'): ?>
<div class="grid-3 mb-3">
  <div class="kpi-card"><div class="label">Income</div><div class="value"><?= e(format_pkr_paisa($sum['income'])) ?></div><div class="hint"><?= e(pct_change($sum['income'], $prev['income'])) ?> vs last month</div></div>
  <div class="kpi-card"><div class="label">Expenses</div><div class="value"><?= e(format_pkr_paisa($sum['expenses'])) ?></div><div class="hint"><?= e(pct_change($sum['expenses'], $prev['expenses'])) ?></div></div>
  <div class="kpi-card"><div class="label">Bacha Hua Balance</div><div class="value"><?= e(format_pkr_paisa($sum['balance'])) ?></div><div class="muted">Savings rate <?= number_format($sum['rate'],1) ?>%</div></div>
</div>
<div class="lux-card mb-3">
  <p>Fixed <?= e(format_pkr_paisa($sum['fixed'])) ?> · Random <?= e(format_pkr_paisa($sum['random'])) ?> · Paid <?= e(format_pkr_paisa($sum['paid'])) ?> · Unpaid <?= e(format_pkr_paisa($sum['unpaid'])) ?></p>
  <p>Carry-forward <?= e(format_pkr_paisa($sum['carry'])) ?> · Cash in hand <?= e(format_pkr_paisa($sum['cash'])) ?></p>
</div>
<div class="grid-2">
  <div class="lux-card"><canvas id="chartReport" height="160"></canvas></div>
  <div class="lux-card">
    <div class="table-wrap"><table class="table-lux"><thead><tr><th>Category</th><th>Spent</th></tr></thead><tbody>
    <?php foreach ($cats as $c): if (paisa($c['spent'])<=0) continue; ?>
      <tr><td><?= e($c['name']) ?></td><td><?= e(format_pkr($c['spent'])) ?></td></tr>
    <?php endforeach; ?>
    </tbody></table></div>
  </div>
</div>
<script>
window.HE_CHARTS = { report: { type:'doughnut', data: { labels: <?= json_encode(array_column(array_filter($cats, fn($c)=>paisa($c['spent'])>0),'name')) ?>, datasets:[{ data: <?= json_encode(array_map(fn($c)=> (float)$c['spent'], array_values(array_filter($cats, fn($c)=>paisa($c['spent'])>0)))) ?>, backgroundColor: <?= json_encode(array_column(array_values(array_filter($cats, fn($c)=>paisa($c['spent'])>0)),'color')) ?> }] } } };
</script>

<?php elseif ($type === 'quarterly'): ?>
<div class="lux-card mb-3"><canvas id="chartReport" height="120"></canvas></div>
<div class="table-wrap"><table class="table-lux"><thead><tr><th>Quarter</th><th>Income</th><th>Expense</th><th>Balance</th></tr></thead><tbody>
<?php foreach ($quarters as $q => $s): ?>
<tr><td>Q<?= $q ?></td><td><?= e(format_pkr_paisa($s['income'])) ?></td><td><?= e(format_pkr_paisa($s['expenses'])) ?></td><td><?= e(format_pkr_paisa($s['balance'])) ?></td></tr>
<?php endforeach; ?>
</tbody></table></div>
<script>
window.HE_CHARTS = { report: { type:'bar', data: { labels:['Q1','Q2','Q3','Q4'], datasets:[
  {label:'Income', data: <?= json_encode(array_map(fn($s)=> round($s['income']/100), array_values($quarters))) ?>, backgroundColor:'#c4a36a'},
  {label:'Expense', data: <?= json_encode(array_map(fn($s)=> round($s['expenses']/100), array_values($quarters))) ?>, backgroundColor:'#d9c4a0'}
]}}};
</script>

<?php elseif ($type === 'annual'): ?>
<div class="lux-card mb-3">
  Year income <?= e(format_pkr_paisa($yearSum['income'])) ?> · expenses <?= e(format_pkr_paisa($yearSum['expenses'])) ?> · balance <?= e(format_pkr_paisa($yearSum['balance'])) ?><br>
  Best month: <?= e(month_label($best['ym'])) ?> · Worst month: <?= e(month_label($worst['ym'])) ?><br>
  <?php if ($prevYear['income'] || $prevYear['expenses']): ?>
    vs previous year expenses <?= e(pct_change($yearSum['expenses'], $prevYear['expenses'])) ?>
  <?php endif; ?>
</div>
<div class="lux-card mb-3"><canvas id="chartReport" height="120"></canvas></div>
<div class="table-wrap"><table class="table-lux"><thead><tr><th>Month</th><th>Income</th><th>Expense</th><th>Balance</th></tr></thead><tbody>
<?php foreach ($months as $ym => $s): ?>
<tr><td><?= e(month_label($ym)) ?></td><td><?= e(format_pkr_paisa($s['income'])) ?></td><td><?= e(format_pkr_paisa($s['expenses'])) ?></td><td><?= e(format_pkr_paisa($s['balance'])) ?></td></tr>
<?php endforeach; ?>
</tbody></table></div>
<?php
$ycats = db()->prepare('SELECT c.name, COALESCE(SUM(e.amount),0) spent FROM categories c LEFT JOIN expenses e ON e.category_id=c.id AND YEAR(e.expense_date)=? WHERE c.type="expense" GROUP BY c.id, c.name ORDER BY spent DESC');
$ycats->execute([$year]);
?>
<h3 class="mt-3" style="font-family:var(--serif)">Category yearly totals</h3>
<div class="table-wrap"><table class="table-lux"><tbody>
<?php foreach ($ycats as $c): if ((float)$c['spent']<=0) continue; ?>
<tr><td><?= e($c['name']) ?></td><td><?= e(format_pkr($c['spent'])) ?></td></tr>
<?php endforeach; ?>
</tbody></table></div>
<script>
window.HE_CHARTS = { report: { type:'bar', data: { labels: <?= json_encode(array_map(fn($ym)=> date('M', strtotime($ym.'-01')), array_keys($months))) ?>, datasets:[
  {label:'Income', data: <?= json_encode(array_map(fn($s)=> round($s['income']/100), array_values($months))) ?>, backgroundColor:'#c4a36a'},
  {label:'Expense', data: <?= json_encode(array_map(fn($s)=> round($s['expenses']/100), array_values($months))) ?>, backgroundColor:'#d9c4a0'}
]}}};
</script>

<?php else: ?>
<form class="lux-card row g-2 mb-3 no-print" method="get">
  <input type="hidden" name="type" value="custom">
  <div class="col-md-4"><input class="form-control" type="date" name="from" value="<?= e($from) ?>"></div>
  <div class="col-md-4"><input class="form-control" type="date" name="to" value="<?= e($to) ?>"></div>
  <div class="col-md-4"><button class="btn btn-gold w-100">Run report</button></div>
</form>
<div class="grid-3">
  <div class="kpi-card"><div class="label">Income</div><div class="value"><?= e(format_pkr_paisa($sum['income'])) ?></div></div>
  <div class="kpi-card"><div class="label">Expenses</div><div class="value"><?= e(format_pkr_paisa($sum['expenses'])) ?></div></div>
  <div class="kpi-card"><div class="label">Balance</div><div class="value"><?= e(format_pkr_paisa($sum['balance'])) ?></div></div>
</div>
<?php endif; ?>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
