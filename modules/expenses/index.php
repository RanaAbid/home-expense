<?php
declare(strict_types=1);
require dirname(__DIR__, 2) . '/includes/init.php';
require_login();
$month = selected_month();
$cat = (int)($_GET['category_id'] ?? 0);
$status = (string)($_GET['status'] ?? '');
$method = (string)($_GET['payment_method'] ?? '');
$q = trim((string)($_GET['q'] ?? ''));
$sql = 'SELECT e.*, c.name AS category_name, c.icon FROM expenses e JOIN categories c ON c.id=e.category_id WHERE e.is_fixed=0 AND e.expense_date BETWEEN ? AND ?';
$args = [month_start($month), month_end($month)];
if ($cat) { $sql .= ' AND e.category_id=?'; $args[] = $cat; }
if (in_array($status, ['paid','unpaid'], true)) { $sql .= ' AND e.status=?'; $args[] = $status; }
if ($method !== '' && isset(payment_methods()[$method])) { $sql .= ' AND e.payment_method=?'; $args[] = $method; }
if ($q !== '') { $like = like_term($q); $sql .= ' AND (e.title LIKE ? ESCAPE \'\\\\\' OR e.note LIKE ? ESCAPE \'\\\\\')'; $args[] = $like; $args[] = $like; }
$sql .= ' ORDER BY e.expense_date DESC, e.expense_time DESC, e.id DESC';
$stmt = db()->prepare($sql); $stmt->execute($args); $rows = $stmt->fetchAll();
$total = 0; foreach ($rows as $r) $total += paisa($r['amount']);
$cats = categories_list('expense');
$preset = (string)($_GET['preset'] ?? '');
$pageTitle = 'Expenses'; $pageSubtitle = 'Roz ke kharchay'; $active = 'expenses';
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="preset-row">
  <?php foreach (['Grocery','Transport/Fuel','Medical','Shopping'] as $p):
    $label = $p === 'Transport/Fuel' ? 'Fuel' : $p; ?>
    <a class="chip" href="?month=<?= e($month) ?>&preset=<?= e(urlencode($p)) ?>"><?= e($label) ?></a>
  <?php endforeach; ?>
</div>
<form class="lux-card mb-3 row g-2" method="get">
  <input type="hidden" name="month" value="<?= e($month) ?>">
  <div class="col-md-3"><select class="form-select" name="category_id"><option value="">All categories</option><?php foreach ($cats as $c): ?><option value="<?= (int)$c['id'] ?>" <?= $cat===$c['id']?'selected':'' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-2"><select class="form-select" name="status"><option value="">All status</option><option value="paid" <?= $status==='paid'?'selected':'' ?>>Paid</option><option value="unpaid" <?= $status==='unpaid'?'selected':'' ?>>Unpaid</option></select></div>
  <div class="col-md-2"><select class="form-select" name="payment_method"><option value="">All methods</option><?php foreach (payment_methods() as $k=>$v): ?><option value="<?= e($k) ?>" <?= $method===$k?'selected':'' ?>><?= e($v) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-3"><input class="form-control" name="q" value="<?= e($q) ?>" placeholder="Search"></div>
  <div class="col-md-2"><button class="btn btn-soft w-100">Filter</button></div>
</form>
<div class="d-flex justify-content-between mb-3"><div class="lux-card py-2 px-3"><strong>Filtered total:</strong> <span id="liveTotal"><?= e(format_pkr_paisa($total)) ?></span></div>
<button class="btn btn-gold" data-bs-toggle="modal" data-bs-target="#expModal">+ Add expense</button></div>
<?php if (!$rows): ?>
<div class="lux-card empty-state">No expenses match this filter.
  <?php
    $plainFilter = !$cat && $status === '' && $method === '' && $q === '';
    if ($plainFilter) {
      $otherMonths = db()->query("SELECT DATE_FORMAT(expense_date,'%Y-%m') ym, COUNT(*) n FROM expenses WHERE is_fixed=0 GROUP BY ym ORDER BY ym DESC")->fetchAll();
      foreach ($otherMonths as $om) {
        if (($om['ym'] ?? '') === $month) continue;
        $n = (int) $om['n'];
        echo '<div class="mt-2"><a href="?month=' . e($om['ym']) . '">' . e(month_label($om['ym'])) . ' mein ' . $n . ' expense' . ($n === 1 ? ' hai' : 's hain') . '</a></div>';
      }
    }
  ?>
  <div class="mt-2"><button class="btn btn-gold" data-bs-toggle="modal" data-bs-target="#expModal">Add expense</button></div></div>
<?php else: ?>
<div class="table-wrap"><table class="table-lux"><thead><tr><th>Date</th><th>Title</th><th>Category</th><th>Status</th><th>Method</th><th>Amount</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $r): ?>
<tr>
  <td><?= e(format_date($r['expense_date'], $r['expense_time'] ?? null)) ?></td>
  <td><?= e($r['title']) ?><?php if ($r['attachment']): ?> · <a href="<?= e(url('modules/expenses/attachment.php')) ?>?f=<?= e($r['attachment']) ?>" target="_blank">Bill</a><?php endif; ?></td>
  <td><i class="bi <?= e($r['icon']) ?>"></i> <?= e($r['category_name']) ?></td>
  <td><button class="btn btn-sm <?= $r['status']==='paid'?'badge-paid':'badge-unpaid' ?>" data-toggle-paid="<?= e(url('modules/expenses/toggle.php')) ?>" data-id="<?= (int)$r['id'] ?>"><?= e($r['status']) ?></button></td>
  <td><?= e($r['payment_method']) ?></td>
  <td class="amount"><?= e(format_pkr($r['amount'])) ?></td>
  <td class="text-end">
    <?php if (is_admin()): ?>
    <button class="btn btn-soft btn-sm edit-exp" data-row='<?= e(json_encode($r)) ?>'>Edit</button>
    <button class="btn btn-ghost btn-sm" data-delete="<?= e(url('modules/expenses/delete.php')) ?>" data-id="<?= (int)$r['id'] ?>">Delete</button>
    <?php endif; ?>
  </td>
</tr>
<?php endforeach; ?>
</tbody></table></div>
<?php endif; ?>

<div class="modal fade" id="expModal" tabindex="-1"><div class="modal-dialog"><form class="modal-content lux-modal" data-ajax action="<?= e(url('modules/expenses/save.php')) ?>" method="post" enctype="multipart/form-data">
  <?= csrf_field() ?><input type="hidden" name="id" id="ex_id"><input type="hidden" name="action" value="save">
  <div class="modal-header border-0"><h5 class="modal-title">Expense</h5><button class="btn-close" data-bs-dismiss="modal" type="button"></button></div>
  <div class="modal-body row g-2">
    <div class="col-12"><label class="form-label">Title</label><input class="form-control" name="title" id="ex_title" required></div>
    <div class="col-md-6"><label class="form-label">Category</label><select class="form-select" name="category_id" id="ex_cat"><?php foreach ($cats as $c): ?><option value="<?= (int)$c['id'] ?>" data-name="<?= e($c['name']) ?>"><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
    <div class="col-md-6"><label class="form-label">Amount</label><input class="form-control" type="number" step="0.01" min="0.01" name="amount" id="ex_amount" required></div>
    <div class="col-md-6"><label class="form-label">Date</label><input class="form-control" type="date" name="expense_date" id="ex_date" value="<?= e((date('Y-m') === $month) ? date('Y-m-d') : $month . '-01') ?>" required></div>
    <div class="col-md-6"><label class="form-label">Time</label><input class="form-control" type="time" name="expense_time" id="ex_time" value="<?= e(date('H:i')) ?>" required></div>
    <div class="col-md-6"><label class="form-label">Due date</label><input class="form-control" type="date" name="due_date" id="ex_due"></div>
    <div class="col-md-6"><label class="form-label">Due time</label><input class="form-control" type="time" name="due_time" id="ex_due_time"></div>
    <div class="col-md-6"><label class="form-label">Status</label><select class="form-select" name="status" id="ex_status"><option value="paid">Paid</option><option value="unpaid">Unpaid</option></select></div>
    <div class="col-md-6"><label class="form-label">Payment method</label><select class="form-select" name="payment_method" id="ex_method"><?php foreach (payment_methods() as $k=>$v): ?><option value="<?= e($k) ?>"><?= e($v) ?></option><?php endforeach; ?></select></div>
    <div class="col-12"><label class="form-label">Bill photo / PDF</label><input class="form-control" type="file" name="attachment" accept=".jpg,.jpeg,.png,.webp,.pdf"></div>
    <div class="col-12"><label class="form-label">Note</label><textarea class="form-control" name="note" id="ex_note"></textarea></div>
  </div>
  <div class="modal-footer border-0"><button class="btn btn-gold" type="submit">Save</button></div>
</form></div></div>
<script>
const preset = <?= json_encode($preset) ?>;
if (preset) {
  const map = { 'Grocery':'Grocery', 'Transport/Fuel':'Fuel', 'Medical':'Medical', 'Shopping':'Shopping' };
  ex_title.value = map[preset] || preset;
  [...ex_cat.options].forEach(o => { if (o.dataset.name === preset) ex_cat.value = o.value; });
  new bootstrap.Modal('#expModal').show();
}
document.querySelectorAll('.edit-exp').forEach(btn => btn.addEventListener('click', () => {
  const r = JSON.parse(btn.dataset.row);
  ex_id.value=r.id; ex_title.value=r.title; ex_cat.value=r.category_id; ex_amount.value=r.amount;
  ex_date.value=r.expense_date; ex_time.value=(r.expense_time||'').slice(0,5); ex_due.value=r.due_date||''; ex_due_time.value=(r.due_time||'').slice(0,5); ex_status.value=r.status; ex_method.value=r.payment_method; ex_note.value=r.note||'';
  new bootstrap.Modal('#expModal').show();
}));
</script>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
