<?php
declare(strict_types=1);
require dirname(__DIR__, 2) . '/includes/init.php';
require_login();
$rows = db()->query('SELECT * FROM udhaar ORDER BY status, date DESC')->fetchAll();
$lena = $dena = 0;
foreach ($rows as $r) if ($r['status']==='pending') { if ($r['type']==='lena') $lena += paisa($r['amount']); else $dena += paisa($r['amount']); }
$pageTitle = 'Udhaar'; $pageSubtitle = 'Lena hai / dena hai'; $active = 'udhaar';
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="grid-2 mb-3">
  <div class="kpi-card"><div class="label">Lena hai (receivable)</div><div class="value"><?= e(format_pkr_paisa($lena)) ?></div></div>
  <div class="kpi-card"><div class="label">Dena hai (payable)</div><div class="value"><?= e(format_pkr_paisa($dena)) ?></div></div>
</div>
<?php if (is_admin()): ?><div class="mb-3"><button class="btn btn-gold" data-bs-toggle="modal" data-bs-target="#udModal">+ Add udhaar</button></div><?php endif; ?>
<?php if (!$rows): ?><div class="lux-card empty-state">No udhaar entries.</div><?php else: ?>
<div class="table-wrap"><table class="table-lux"><thead><tr><th>Person</th><th>Type</th><th>Amount</th><th>Date</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $r): ?>
<tr>
  <td><?= e($r['person_name']) ?></td>
  <td><?= $r['type']==='lena'?'Lena hai':'Dena hai' ?></td>
  <td><?= e(format_pkr($r['amount'])) ?></td>
  <td><?= e(format_date($r['date'])) ?></td>
  <td><?= e($r['status']) ?></td>
  <td><?php if (is_admin()): ?>
    <?php if ($r['status']==='pending'): ?>
    <button class="btn btn-soft btn-sm edit-ud" data-row='<?= e(json_encode($r)) ?>'>Edit</button>
    <button class="btn btn-soft btn-sm settle" data-id="<?= (int)$r['id'] ?>">Settle</button>
    <?php endif; ?>
    <button class="btn btn-ghost btn-sm" data-delete="<?= e(url('modules/udhaar/delete.php')) ?>" data-id="<?= (int)$r['id'] ?>">Delete</button>
  <?php endif; ?></td>
</tr>
<?php endforeach; ?>
</tbody></table></div>
<?php endif; ?>
<div class="modal fade" id="udModal" tabindex="-1"><div class="modal-dialog"><form class="modal-content lux-modal" data-ajax action="<?= e(url('modules/udhaar/save.php')) ?>">
  <?= csrf_field() ?><input type="hidden" name="id" id="ud_id">
  <div class="modal-header border-0"><h5>Udhaar</h5><button class="btn-close" data-bs-dismiss="modal" type="button"></button></div>
  <div class="modal-body row g-2">
    <div class="col-12"><input class="form-control" name="person_name" id="ud_name" placeholder="Person name" required></div>
    <div class="col-md-6"><select class="form-select" name="type" id="ud_type"><option value="lena">Lena hai</option><option value="dena">Dena hai</option></select></div>
    <div class="col-md-6"><input class="form-control" type="number" step="0.01" name="amount" id="ud_amount" placeholder="Amount" required></div>
    <div class="col-md-6"><input class="form-control" type="date" name="date" id="ud_date" value="<?= e(date('Y-m-d')) ?>" required></div>
    <div class="col-md-6"><input class="form-control" type="date" name="due_date" id="ud_due"></div>
    <div class="col-12"><input class="form-control" name="note" id="ud_note" placeholder="Note"></div>
  </div>
  <div class="modal-footer border-0"><button class="btn btn-gold">Save</button></div>
</form></div></div>
<script>
document.querySelector('[data-bs-target="#udModal"]')?.addEventListener('click', () => {
  ud_id.value=''; ud_name.value=''; ud_type.value='lena'; ud_amount.value=''; ud_date.value='<?= e(date('Y-m-d')) ?>'; ud_due.value=''; ud_note.value='';
});
document.querySelectorAll('.edit-ud').forEach(btn => btn.addEventListener('click', () => {
  const r = JSON.parse(btn.dataset.row);
  ud_id.value=r.id; ud_name.value=r.person_name; ud_type.value=r.type; ud_amount.value=r.amount;
  ud_date.value=r.date; ud_due.value=r.due_date||''; ud_note.value=r.note||'';
  new bootstrap.Modal('#udModal').show();
}));
document.querySelectorAll('.settle').forEach(btn => btn.addEventListener('click', async () => {
  try { await hePost('modules/udhaar/settle.php', {action:'settle', id: btn.dataset.id}); location.reload(); } catch(e){ heToast(e.message,'error'); }
}));
</script>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
