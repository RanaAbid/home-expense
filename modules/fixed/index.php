<?php
declare(strict_types=1);
require dirname(__DIR__, 2) . '/includes/init.php';
require_login();
$month = selected_month();
if (is_admin()) {
    ensure_month_fixed_bills($month);
}
$templates = db()->query('SELECT t.*, c.name AS category_name FROM fixed_templates t JOIN categories c ON c.id=t.category_id ORDER BY t.sort_order, t.id')->fetchAll();
$stmt = db()->prepare('SELECT * FROM expenses WHERE is_fixed=1 AND expense_date BETWEEN ? AND ? ORDER BY due_date, id');
$stmt->execute([month_start($month), month_end($month)]);
$bills = $stmt->fetchAll();
$total = 0; foreach ($bills as $b) $total += paisa($b['amount']);
$cats = categories_list('expense');
$pageTitle = 'Fixed Bills'; $pageSubtitle = 'Har mahine ke pakke bills'; $active = 'fixed';
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="d-flex justify-content-between flex-wrap gap-2 mb-3">
  <div class="lux-card py-2 px-3"><strong><?= e(month_label($month)) ?> fixed total:</strong> <?= e(format_pkr_paisa($total)) ?></div>
  <?php if (is_admin()): ?>
  <div class="d-flex gap-2">
    <button class="btn btn-gold" id="genFixed">Generate <?= e(month_label($month)) ?> Fixed Bills</button>
    <button class="btn btn-ghost" data-bs-toggle="modal" data-bs-target="#tplModal">+ Template</button>
  </div>
  <?php endif; ?>
</div>

<div class="lux-card mb-3">
  <h3 style="font-family:var(--serif)">This month’s bills</h3>
  <?php if (!$bills): ?><div class="empty-state">No fixed bills generated yet. Click Generate to create this month’s entries.</div>
  <?php else: ?>
  <div class="table-wrap"><table class="table-lux"><thead><tr><th>Bill</th><th>Due</th><th>Amount</th><th>Status</th></tr></thead><tbody>
  <?php foreach ($bills as $b): ?>
    <tr>
      <td><?= e($b['title']) ?></td>
      <td class="<?= ($b['status']==='unpaid' && $b['due_date'] < date('Y-m-d')) ? 'overdue' : '' ?>"><?= e(format_date($b['due_date'], $b['due_time'] ?? null)) ?></td>
      <td><input class="form-control inline-amount bill-amt" data-id="<?= (int)$b['id'] ?>" type="number" step="0.01" value="<?= e($b['amount']) ?>" <?= is_admin()?'':'readonly' ?>></td>
      <td><button class="btn btn-sm <?= $b['status']==='paid'?'badge-paid':'badge-unpaid' ?>" data-toggle-paid="<?= e(url('modules/expenses/toggle.php')) ?>" data-id="<?= (int)$b['id'] ?>"><?= e($b['status']) ?></button></td>
    </tr>
  <?php endforeach; ?>
  </tbody></table></div>
  <?php endif; ?>
</div>

<div class="lux-card">
  <h3 style="font-family:var(--serif)">Templates</h3>
  <div class="table-wrap"><table class="table-lux"><thead><tr><th>Title</th><th>Category</th><th>Default</th><th>Due day</th><th>Status</th><th></th></tr></thead><tbody>
  <?php foreach ($templates as $t): ?>
    <tr>
      <td><?= e($t['title']) ?></td>
      <td><?= e($t['category_name']) ?></td>
      <td><?= $t['default_amount'] === null ? 'Variable' : e(format_pkr($t['default_amount'])) ?></td>
      <td><?= (int)$t['due_day'] ?></td>
      <td><?= $t['is_active'] ? 'Active' : 'Off' ?></td>
      <td><?php if (is_admin()): ?><button class="btn btn-soft btn-sm edit-tpl" data-row='<?= e(json_encode($t)) ?>'>Edit</button> <button class="btn btn-ghost btn-sm toggle-tpl" data-id="<?= (int)$t['id'] ?>"><?= $t['is_active'] ? 'Turn off' : 'Turn on' ?></button><?php endif; ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody></table></div>
</div>

<div class="modal fade" id="tplModal" tabindex="-1"><div class="modal-dialog"><form class="modal-content lux-modal" data-ajax action="<?= e(url('modules/fixed/save.php')) ?>" method="post">
  <?= csrf_field() ?><input type="hidden" name="id" id="tp_id"><input type="hidden" name="action" value="save">
  <div class="modal-header border-0"><h5>Fixed template</h5><button class="btn-close" data-bs-dismiss="modal" type="button"></button></div>
  <div class="modal-body row g-2">
    <div class="col-12"><label class="form-label">Title</label><input class="form-control" name="title" id="tp_title" required></div>
    <div class="col-md-6"><label class="form-label">Category</label><select class="form-select" name="category_id" id="tp_cat"><?php foreach ($cats as $c): ?><option value="<?= (int)$c['id'] ?>"><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
    <div class="col-md-6"><label class="form-label">Default amount (empty = variable)</label><input class="form-control" name="default_amount" id="tp_amt" type="number" step="0.01"></div>
    <div class="col-md-6"><label class="form-label">Due day</label><input class="form-control" name="due_day" id="tp_day" type="number" min="1" max="31" value="1"></div>
    <div class="col-12"><label class="form-label">Note</label><input class="form-control" name="note" id="tp_note"></div>
  </div>
  <div class="modal-footer border-0"><button class="btn btn-gold">Save</button></div>
</form></div></div>
<script>
document.getElementById('genFixed')?.addEventListener('click', async () => {
  try { const j = await hePost('modules/fixed/generate.php', {action:'generate', month: window.HE.month}); heToast(j.message); location.reload(); } catch(e){ heToast(e.message,'error'); }
});
document.querySelectorAll('.bill-amt').forEach(inp => inp.addEventListener('change', async () => {
  try { await hePost('modules/fixed/amount.php', {action:'amount', id: inp.dataset.id, amount: inp.value}); heToast('Amount saved'); location.reload(); } catch(e){ heToast(e.message,'error'); }
}));
document.querySelectorAll('.edit-tpl').forEach(btn => btn.addEventListener('click', () => {
  const r = JSON.parse(btn.dataset.row);
  tp_id.value=r.id; tp_title.value=r.title; tp_cat.value=r.category_id; tp_amt.value=r.default_amount||''; tp_day.value=r.due_day; tp_note.value=r.note||'';
  new bootstrap.Modal('#tplModal').show();
}));
document.querySelectorAll('.toggle-tpl').forEach(btn => btn.addEventListener('click', async () => {
  try { const j = await hePost('modules/fixed/toggle.php', {action:'toggle', id: btn.dataset.id}); heToast(j.message); location.reload(); } catch(e){ heToast(e.message,'error'); }
}));
</script>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
