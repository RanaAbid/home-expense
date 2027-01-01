<?php
declare(strict_types=1);
require dirname(__DIR__, 2) . '/includes/init.php';
require_login();

$month = selected_month();
ensure_fixed_bills_through($month);
$sum = month_summary($month);
$prev = month_summary(month_shift($month, -1));
$cats = category_spend($month);
$top = null;
foreach ($cats as $c) {
    if (paisa($c['spent']) > 0) { $top = $c; break; }
}

$barLabels = $barInc = $barExp = [];
for ($i = 5; $i >= 0; $i--) {
    $m = month_shift($month, -$i);
    $s = month_summary($m);
    $barLabels[] = date('M', strtotime($m . '-01'));
    $barInc[] = round($s['income'] / 100);
    $barExp[] = round($s['expenses'] / 100);
}

$dLabels = $dVals = $dColors = [];
foreach ($cats as $c) {
    if (paisa($c['spent']) <= 0) continue;
    $dLabels[] = $c['name'];
    $dVals[] = round(paisa($c['spent']) / 100);
    $dColors[] = $c['color'];
}

$days = (int) date('t', strtotime($month . '-01'));
$lineLabels = $lineVals = [];
$daily = db()->prepare('SELECT DAY(expense_date) d, COALESCE(SUM(amount),0) t FROM expenses WHERE expense_date BETWEEN ? AND ? GROUP BY DAY(expense_date)');
$daily->execute([month_start($month), month_end($month)]);
$map = [];
foreach ($daily as $r) { $map[(int)$r['d']] = (float)$r['t']; }
for ($d = 1; $d <= $days; $d++) {
    $lineLabels[] = (string)$d;
    $lineVals[] = $map[$d] ?? 0;
}

$today = date('Y-m-d');
$soon = date('Y-m-d', strtotime('+7 days'));
$rem = db()->prepare("SELECT * FROM expenses WHERE status='unpaid' AND due_date IS NOT NULL AND due_date <= ? ORDER BY due_date ASC LIMIT 8");
$rem->execute([$soon]);
$reminders = $rem->fetchAll();

$recentInc = db()->prepare('SELECT title, amount, income_date AS dt, income_time AS tm, "income" AS kind FROM income WHERE income_date BETWEEN ? AND ? ORDER BY income_date DESC, income_time DESC, id DESC LIMIT 6');
$recentInc->execute([month_start($month), month_end($month)]);
$recentExp = db()->prepare('SELECT title, amount, expense_date AS dt, expense_time AS tm, "expense" AS kind FROM expenses WHERE expense_date BETWEEN ? AND ? ORDER BY expense_date DESC, expense_time DESC, id DESC LIMIT 6');
$recentExp->execute([month_start($month), month_end($month)]);
$recent = array_merge($recentInc->fetchAll(), $recentExp->fetchAll());
usort($recent, fn($a, $b) => strcmp(($b['dt'] ?? '') . ' ' . ($b['tm'] ?? ''), ($a['dt'] ?? '') . ' ' . ($a['tm'] ?? '')));
$recent = array_slice($recent, 0, 8);

$udLena = paisa(db()->query("SELECT COALESCE(SUM(amount - paid_amount),0) FROM udhaar WHERE type='lena' AND status='pending'")->fetchColumn());
$udDena = paisa(db()->query("SELECT COALESCE(SUM(amount - paid_amount),0) FROM udhaar WHERE type='dena' AND status='pending'")->fetchColumn());
$goal = db()->query("SELECT * FROM savings_goals WHERE status='active' ORDER BY target_date IS NULL, target_date ASC LIMIT 1")->fetch();
$budgets = db()->prepare('SELECT b.*, c.name FROM budgets b JOIN categories c ON c.id=b.category_id WHERE b.month=?');
$budgets->execute([$month]);
$budgetRows = $budgets->fetchAll();
$over = 0; $okb = 0;
foreach ($budgetRows as $b) {
    $spentStmt = db()->prepare('SELECT COALESCE(SUM(amount),0) FROM expenses WHERE category_id=? AND expense_date BETWEEN ? AND ?');
    $spentStmt->execute([$b['category_id'], month_start($month), month_end($month)]);
    if (paisa($spentStmt->fetchColumn()) > paisa($b['limit_amount'])) $over++; else $okb++;
}

$setup = setup_progress();
$dismissed = setting('setup_dismissed', '0') === '1';

$pageTitle = 'Dashboard';
$pageSubtitle = 'Welcome back, here is your home overview for ' . month_label($month);
$active = 'dashboard';
require dirname(__DIR__, 2) . '/includes/header.php';

function delta_hint(int $now, int $prev): string {
    if ($prev === 0) return $now > 0 ? 'New this month' : 'No change';
    $pct = (($now - $prev) / abs($prev)) * 100;
    $arrow = $pct >= 0 ? '+' : '';
    return $arrow . number_format($pct, 1) . '% vs last month';
}
?>

<?php if (!$dismissed && $setup['pct'] < 100): ?>
<div class="lux-card mb-3">
  <div class="d-flex justify-content-between align-items-center gap-2 flex-wrap">
    <div>
      <strong>Setup progress <?= (int)$setup['pct'] ?>%</strong>
      <div class="muted">Pehle yeh steps complete karo — monthly hisaab asaan ho jayega.</div>
    </div>
    <a class="btn btn-ghost" href="<?= e(url('modules/guide/index.php')) ?>">Open guide</a>
  </div>
  <div class="progress-lux mt-2"><span data-width="<?= (int)$setup['pct'] ?>"></span></div>
</div>
<?php endif; ?>

<div class="kpi-grid">
  <?php
  $kpis = [
    ['Total Income', $sum['income'], delta_hint($sum['income'], $prev['income']), false],
    ['Total Expenses', $sum['expenses'], delta_hint($sum['expenses'], $prev['expenses']), $sum['expenses'] > $prev['expenses']],
    ['Paid', $sum['paid'], 'Bills already paid', false],
    ['Unpaid / Pending', $sum['unpaid'], 'Abhi dena baqi', $sum['unpaid'] > 0],
    ['Bacha Hua Balance', $sum['balance'], 'Carry + income − expenses', $sum['balance'] < 0],
    ['Savings Rate', null, number_format($sum['rate'], 1) . '% of income', $sum['rate'] < 0],
  ];
  foreach ($kpis as $k): ?>
    <article class="kpi-card tilt-card">
      <div class="label"><?= e($k[0]) ?></div>
      <?php if ($k[1] === null): ?>
        <div class="value" data-counter="<?= e((string) round($sum['rate'], 1)) ?>" data-suffix="%">0%</div>
      <?php else: ?>
        <div class="value"><span data-counter="<?= e((string) round($k[1] / 100)) ?>" data-prefix="Rs ">0</span></div>
      <?php endif; ?>
      <div class="hint <?= $k[3] ? 'down' : '' ?>"><?= e($k[2]) ?></div>
      <svg class="spark" viewBox="0 0 120 28" fill="none"><path d="M2 20 C 20 18, 24 8, 40 12 S 70 24, 86 10 S 110 6, 118 14" stroke="#c4a36a" stroke-width="2"/></svg>
    </article>
  <?php endforeach; ?>
</div>

<section class="hero-banner tilt-card">
  <div>
    <h2><?= e(month_label($month)) ?> overview</h2>
    <p>Cash in hand: <strong><?= e(format_pkr_paisa($sum['cash'])) ?></strong> · Fixed <?= e(format_pkr_paisa($sum['fixed'])) ?> · Random <?= e(format_pkr_paisa($sum['random'])) ?></p>
    <div class="d-flex gap-2 flex-wrap no-print">
      <a class="btn btn-gold" href="<?= e(url('modules/income/index.php')) ?>">+ Income</a>
      <a class="btn btn-ghost" href="<?= e(url('modules/expenses/index.php')) ?>">+ Expense</a>
      <?php if (is_admin()): ?>
      <button class="btn btn-soft" type="button" id="genFixed">Generate Fixed Bills</button>
      <?php endif; ?>
    </div>
  </div>
  <div class="hero-3d" aria-hidden="true">
    <div class="cube"><span class="f"></span><span class="b"></span><span class="l"></span><span class="r"></span><span class="u"></span><span class="d"></span></div>
  </div>
</section>

<div class="grid-3">
  <div class="lux-card tilt-card"><div class="muted">Top category</div><div class="value" style="font-family:var(--serif);font-size:1.6rem"><?= e($top['name'] ?? '—') ?></div><div><?= $top ? e(format_pkr($top['spent'])) : 'No spending yet' ?></div></div>
  <div class="lux-card tilt-card"><div class="muted">Budget status</div><div class="value" style="font-family:var(--serif);font-size:1.6rem"><?= $over ?> over / <?= $okb ?> ok</div><div class="muted"><?= count($budgetRows) ?> budgets this month</div></div>
  <div class="lux-card tilt-card"><div class="muted">Udhaar khata</div><div>Lena hai: <strong><?= e(format_pkr_paisa($udLena)) ?></strong></div><div>Dena hai: <strong><?= e(format_pkr_paisa($udDena)) ?></strong></div>
    <div class="mt-2"><a href="<?= e(url('modules/udhaar/index.php')) ?>">Open khata</a></div>
    <?php if ($goal): $gp = paisa($goal['target_amount']) > 0 ? (paisa($goal['saved_amount']) / paisa($goal['target_amount'])) * 100 : 0; ?>
      <div class="mt-2 muted">Nearest goal: <?= e($goal['title']) ?> (<?= number_format($gp, 0) ?>%)</div>
    <?php endif; ?>
  </div>
</div>

<div class="grid-2 mt-3">
  <div class="lux-card chart-box"><h3 class="section-head" style="margin-top:0"><span>Income vs Expense</span></h3><canvas id="chartIncomeExpense"></canvas></div>
  <div class="lux-card chart-box"><h3 class="section-head" style="margin-top:0"><span>Category spend</span></h3><canvas id="chartCategory"></canvas></div>
</div>
<div class="lux-card chart-box mt-3"><h3 class="section-head" style="margin-top:0"><span>Daily spending</span></h3><canvas id="chartDaily"></canvas></div>

<div class="grid-2 mt-3">
  <div class="lux-card">
    <div class="section-head" style="margin-top:0"><h3>Bill reminders</h3></div>
    <?php if (!$reminders): ?><div class="empty-state">No unpaid bills due in the next 7 days.</div>
    <?php else: foreach ($reminders as $r): $late = $r['due_date'] < $today; ?>
      <div class="d-flex justify-content-between py-2 border-bottom" style="border-color:var(--line)!important">
        <div><strong class="<?= $late ? 'overdue' : '' ?>"><?= e($r['title']) ?></strong><div class="muted"><?= $late ? 'Overdue' : 'Due' ?> <?= e(format_date($r['due_date'], $r['due_time'] ?? null)) ?></div></div>
        <div class="amount"><?= e(format_pkr($r['amount'])) ?></div>
      </div>
    <?php endforeach; endif; ?>
  </div>
  <div class="lux-card">
    <div class="section-head" style="margin-top:0"><h3>Recent transactions</h3></div>
    <?php if (!$recent): ?><div class="empty-state">No transactions this month. Add income or an expense to begin.</div>
    <?php else: foreach ($recent as $r): ?>
      <div class="d-flex justify-content-between py-2">
        <div><strong><?= e($r['title']) ?></strong><div class="muted"><?= e(format_date($r['dt'], $r['tm'] ?? null)) ?> · <?= e($r['kind']) ?></div></div>
        <div class="amount"><?= $r['kind']==='income'?'+':'-' ?><?= e(format_pkr($r['amount'])) ?></div>
      </div>
    <?php endforeach; endif; ?>
  </div>
</div>

<script>
window.HE_CHARTS = <?= json_encode([
  'bar' => ['labels' => $barLabels, 'income' => $barInc, 'expense' => $barExp],
  'doughnut' => ['labels' => $dLabels, 'values' => $dVals, 'colors' => $dColors],
  'line' => ['labels' => $lineLabels, 'values' => $lineVals],
], JSON_UNESCAPED_UNICODE) ?>;
document.getElementById('genFixed')?.addEventListener('click', async () => {
  try {
    const json = await hePost('modules/fixed/generate.php', { action: 'generate', month: window.HE.month });
    heToast(json.message);
    location.reload();
  } catch (e) { heToast(e.message, 'error'); }
});
</script>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
