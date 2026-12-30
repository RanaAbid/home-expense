<?php
declare(strict_types=1);
require dirname(__DIR__, 2) . '/includes/init.php';
require_login();
$month = selected_month();
ensure_fixed_bills_through($month);
$cats = categories_list('expense');
$stmt = db()->prepare('SELECT * FROM budgets WHERE month=?');
$stmt->execute([$month]);
$map = [];
foreach ($stmt as $b) $map[(int)$b['category_id']] = $b;
$pageTitle = 'Budgets'; $pageSubtitle = 'Category limits for ' . month_label($month); $active = 'budgets';
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="d-flex justify-content-end gap-2 mb-3">
  <?php if (is_admin()): ?><button class="btn btn-ghost" id="copyBudgets">Copy last month budgets</button><?php endif; ?>
</div>
<div class="grid-2">
<?php foreach ($cats as $c):
  $limit = isset($map[$c['id']]) ? paisa($map[$c['id']]['limit_amount']) : 0;
  $sp = db()->prepare('SELECT COALESCE(SUM(amount),0) FROM expenses WHERE category_id=? AND expense_date BETWEEN ? AND ?');
  $sp->execute([$c['id'], month_start($month), month_end($month)]);
  $spent = paisa($sp->fetchColumn());
  $pct = $limit > 0 ? ($spent / $limit) * 100 : 0;
  $cls = $pct > 100 ? 'bad' : ($pct >= 75 ? 'warn' : '');
?>
  <div class="lux-card tilt-card mb-2">
    <div class="d-flex justify-content-between"><strong><i class="bi <?= e($c['icon']) ?>"></i> <?= e($c['name']) ?></strong>
      <span><?= e(format_pkr_paisa($spent)) ?> / <?= $limit ? e(format_pkr_paisa($limit)) : 'No limit' ?></span></div>
    <?php if ($limit): ?>
      <div class="progress-lux <?= e($cls) ?> mt-2"><span data-width="<?= e((string) min(100, $pct)) ?>"></span></div>
      <div class="muted mt-1"><?= $pct > 100 ? 'Over limit' : 'Remaining ' . format_pkr_paisa($limit - $spent) ?> · <?= number_format($pct, 0) ?>%</div>
    <?php endif; ?>
    <?php if (is_admin()): ?>
    <form class="d-flex gap-2 mt-2" data-ajax action="<?= e(url('modules/budgets/save.php')) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="category_id" value="<?= (int)$c['id'] ?>">
      <input type="hidden" name="month" value="<?= e($month) ?>">
      <input class="form-control" type="number" step="0.01" min="0.01" name="limit_amount" placeholder="Monthly limit (Rs)" value="<?= $limit ? e(from_paisa($limit)) : '' ?>">
      <button class="btn btn-gold">Set</button>
    </form>
    <?php endif; ?>
  </div>
<?php endforeach; ?>
</div>
<script>
document.getElementById('copyBudgets')?.addEventListener('click', async () => {
  try { const j = await hePost('modules/budgets/copy.php', {action:'copy_last'}); heToast(j.message); location.reload(); } catch(e){ heToast(e.message,'error'); }
});
</script>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
