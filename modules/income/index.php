<?php
declare(strict_types=1);
require dirname(__DIR__, 2) . '/includes/init.php';
require_login();
$month = selected_month();
$q = trim((string)($_GET['q'] ?? ''));
$sql = 'SELECT * FROM income WHERE income_date BETWEEN ? AND ?';
$args = [month_start($month), month_end($month)];
if ($q !== '') { $like = like_term($q); $sql .= ' AND (title LIKE ? ESCAPE \'\\\\\' OR source LIKE ? ESCAPE \'\\\\\' OR note LIKE ? ESCAPE \'\\\\\')'; $args[] = $like; $args[] = $like; $args[] = $like; }
$sql .= ' ORDER BY income_date DESC, income_time DESC, id DESC';
$stmt = db()->prepare($sql); $stmt->execute($args); $rows = $stmt->fetchAll();
$total = 0; foreach ($rows as $r) $total += paisa($r['amount']);
$sources = categories_list('income');
$pageTitle = 'Income'; $pageSubtitle = 'Is mahine ki kamai'; $active = 'income';
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="d-flex justify-content-between gap-2 flex-wrap mb-3">
  <form class="d-flex gap-2" method="get">
    <input type="hidden" name="month" value="<?= e($month) ?>">
    <input class="form-control" name="q" value="<?= e($q) ?>" placeholder="Search income">
    <button class="btn btn-soft">Search</button>
  </form>
  <div class="d-flex gap-2">
    <?php if (is_admin()): ?>
    <button class="btn btn-ghost" type="button" id="copyIncome">Copy last month income</button>
    <button class="btn btn-gold" data-bs-toggle="modal" data-bs-target="#incomeModal">+ Add income</button>
    <?php endif; ?>
  </div>
</div>
<div class="lux-card mb-3"><strong>Filtered total:</strong> <?= e(format_pkr_paisa($total)) ?></div>
<?php if (!$rows): ?>
  <div class="lux-card empty-state">No income this month. Add salary or other kamai. <?php if (is_admin()): ?><div class="mt-2"><button class="btn btn-gold" data-bs-toggle="modal" data-bs-target="#incomeModal">Add income</button></div><?php endif; ?></div>
<?php else: ?>
<div class="table-wrap"><table class="table-lux"><thead><tr><th>Date</th><th>Title</th><th>Source</th><th>Method</th><th>Amount</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $r): ?>
<tr>
  <td><?= e(format_date($r['income_date'], $r['income_time'] ?? null)) ?></td>
  <td><?= e($r['title']) ?><?php if ($r['is_recurring']): ?> <span class="muted">recurring</span><?php endif; ?></td>
  <td><?= e($r['source']) ?></td>
  <td><?= e($r['payment_method']) ?></td>
  <td class="amount"><?= e(format_pkr($r['amount'])) ?></td>
  <td class="text-end">
    <?php if (is_admin()): ?>
    <button class="btn btn-soft btn-sm edit-income" data-row='<?= e(json_encode($r)) ?>'>Edit</button>
    <button class="btn btn-ghost btn-sm" data-delete="<?= e(url('modules/income/delete.php')) ?>" data-id="<?= (int)$r['id'] ?>">Delete</button>
    <?php endif; ?>
  </td>
</tr>
<?php endforeach; ?>
</tbody></table></div>
<?php endif; ?>

<div class="modal fade" id="incomeModal" tabindex="-1"><div class="modal-dialog"><form class="modal-content lux-modal" data-ajax action="<?= e(url('modules/income/save.php')) ?>" method="post">
  <?= csrf_field() ?><input type="hidden" name="id" id="inc_id">
  <div class="modal-header border-0"><h5 class="modal-title">Income</h5><button class="btn-close" data-bs-dismiss="modal" type="button"></button></div>
  <div class="modal-body row g-2">
    <div class="col-12"><label class="form-label">Title</label><input class="form-control" name="title" id="inc_title" required></div>
    <div class="col-md-6"><label class="form-label">Source</label><select class="form-select" name="source" id="inc_source"><?php foreach ($sources as $s): ?><option><?= e($s['name']) ?></option><?php endforeach; ?></select></div>
    <div class="col-md-6"><label class="form-label">Amount</label><input class="form-control" type="number" step="0.01" min="0.01" name="amount" id="inc_amount" required></div>
    <div class="col-md-6"><label class="form-label">Date</label><input class="form-control" type="date" name="income_date" id="inc_date" value="<?= e($month) ?>-01" required></div>
    <div class="col-md-6"><label class="form-label">Time</label><input class="form-control" type="time" name="income_time" id="inc_time" value="<?= e(date('H:i')) ?>" required></div>
    <div class="col-md-6"><label class="form-label">Payment method</label><select class="form-select" name="payment_method" id="inc_method"><?php foreach (payment_methods() as $k=>$v): ?><option value="<?= e($k) ?>"><?= e($v) ?></option><?php endforeach; ?></select></div>
    <div class="col-12"><label><input type="checkbox" name="is_recurring" id="inc_rec" value="1"> Recurring</label></div>
    <div class="col-12"><label class="form-label">Note</label><textarea class="form-control" name="note" id="inc_note"></textarea></div>
  </div>
  <div class="modal-footer border-0"><button class="btn btn-gold" type="submit">Save</button></div>
</form></div></div>
<script>
document.getElementById('copyIncome')?.addEventListener('click', async () => {
  try { const j = await hePost('modules/income/copy.php', {action:'copy_last'}); heToast(j.message); location.reload(); } catch(e){ heToast(e.message,'error'); }
});
document.querySelectorAll('.edit-income').forEach(btn => btn.addEventListener('click', () => {
  const r = JSON.parse(btn.dataset.row);
  inc_id.value = r.id; inc_title.value = r.title; inc_source.value = r.source; inc_amount.value = r.amount;
  inc_date.value = r.income_date; inc_time.value = (r.income_time || '').slice(0, 5); inc_method.value = r.payment_method; inc_note.value = r.note || ''; inc_rec.checked = r.is_recurring == 1;
  new bootstrap.Modal('#incomeModal').show();
}));
document.getElementById('incomeModal')?.addEventListener('hidden.bs.modal', () => { inc_id.value=''; });
</script>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
