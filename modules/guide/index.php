<?php
declare(strict_types=1);
require dirname(__DIR__, 2) . '/includes/init.php';
require_login();
$setup = setup_progress();
$pageTitle = 'Setup Guide'; $pageSubtitle = 'Mahine ka asaan tareeqa'; $active = 'guide';
require dirname(__DIR__, 2) . '/includes/header.php';
$steps = [
  ['Fixed bills check karo', 'Templates page par Sui Gas, Electricity, Parking, Internet, Maid, Committee check karo.', 'modules/fixed/index.php'],
  ['Due dates likho', 'Har bill ki due day set karo taake reminder mil sake.', 'modules/fixed/index.php'],
  ['Income add karo', 'Salary ya koi aur kamai add karo.', 'modules/income/index.php'],
  ['Fixed bills generate karo', 'Generate button se is mahine ke bills banao. Gas/bijli ka actual amount baad mein likho.', 'modules/fixed/index.php'],
  ['Roz ke kharchay add karo', 'Grocery, fuel, medical waghaira daily add karte raho.', 'modules/expenses/index.php'],
  ['Budget limit set karo', 'Har category ki monthly limit set karo.', 'modules/budgets/index.php'],
  ['Savings goal banao', 'Bachat ka target set karo.', 'modules/savings/index.php'],
  ['Month-end report + backup', 'Reports dekho aur backup download karo.', 'modules/reports/index.php'],
];
?>
<div class="lux-card mb-3">
  <strong>Progress <?= (int)$setup['pct'] ?>%</strong>
  <div class="progress-lux mt-2"><span data-width="<?= (int)$setup['pct'] ?>"></span></div>
</div>
<div class="lux-card mb-3">
  <?php foreach ($steps as $i => $s): $done = !empty($setup['steps'][$i]['ok']); ?>
    <div class="d-flex justify-content-between align-items-center py-2 border-bottom" style="border-color:var(--line)!important">
      <div>
        <strong><?= $done ? 'Done · ' : ($i+1) . '. ' ?><?= e($s[0]) ?></strong>
        <div class="muted"><?= e($s[1]) ?></div>
      </div>
      <a class="btn btn-soft" href="<?= e(url($s[2])) ?>">Open</a>
    </div>
  <?php endforeach; ?>
</div>
<div class="grid-2">
  <div class="lux-card">
    <h3 style="font-family:var(--serif)">Monthly routine</h3>
    <ol>
      <li>Mahine ke start par fixed bills generate karo.</li>
      <li>Income add karo.</li>
      <li>Rozana random expenses likho.</li>
      <li>Udhaar khata mein lena/dena, date time aur payments likho.</li>
      <li>Gas/bijli aaye to amount update karo.</li>
      <li>Month end par report + backup.</li>
    </ol>
  </div>
  <div class="lux-card">
    <h3 style="font-family:var(--serif)">Formulas</h3>
    <p>Balance = Carry-forward + Income − Expenses</p>
    <p>Cash in hand = Carry-forward + Income − Paid expenses</p>
    <p>Savings rate = (Income − Expenses) / Income × 100</p>
    <p class="muted">Tip: unpaid bills bhi total expenses mein count hote hain, is liye projected balance sach ke qareeb rehta hai.</p>
  </div>
</div>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
