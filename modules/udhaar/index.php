<?php
declare(strict_types=1);
require dirname(__DIR__, 2) . '/includes/init.php';
require_login();

$q = trim((string) ($_GET['q'] ?? ''));
$type = (string) ($_GET['type'] ?? '');
$status = (string) ($_GET['status'] ?? 'pending');
if (!in_array($type, ['', 'lena', 'dena'], true)) {
    $type = '';
}
if (!in_array($status, ['pending', 'settled', 'all'], true)) {
    $status = 'pending';
}

$totals = db()->query("SELECT
    COALESCE(SUM(CASE WHEN type='lena' AND status='pending' THEN amount - paid_amount ELSE 0 END),0) AS lena,
    COALESCE(SUM(CASE WHEN type='dena' AND status='pending' THEN amount - paid_amount ELSE 0 END),0) AS dena,
    COALESCE(SUM(CASE WHEN status='pending' AND due_date IS NOT NULL AND due_date < CURDATE() THEN 1 ELSE 0 END),0) AS overdue
  FROM udhaar")->fetch();
$peopleOpen = (int) db()->query("SELECT COUNT(DISTINCT person_id) FROM udhaar WHERE status='pending' AND person_id IS NOT NULL")->fetchColumn();

$lenaExpr = "COALESCE(SUM(CASE WHEN u.status='pending' AND u.type='lena' THEN u.amount - u.paid_amount ELSE 0 END),0)";
$denaExpr = "COALESCE(SUM(CASE WHEN u.status='pending' AND u.type='dena' THEN u.amount - u.paid_amount ELSE 0 END),0)";
$openExpr = "COALESCE(SUM(CASE WHEN u.status='pending' THEN 1 ELSE 0 END),0)";
$entryExpr = 'COUNT(u.id)';

$sql = "SELECT p.id, p.name, p.phone, p.note,
    $lenaExpr AS lena,
    $denaExpr AS dena,
    $openExpr AS open_n,
    $entryExpr AS entry_n,
    MAX(u.date) AS last_date,
    (SELECT MAX(py.paid_date) FROM udhaar_payments py JOIN udhaar ux ON ux.id = py.udhaar_id WHERE ux.person_id = p.id) AS last_pay,
    MIN(CASE WHEN u.status='pending' AND u.due_date IS NOT NULL THEN u.due_date END) AS next_due
  FROM udhaar_people p
  LEFT JOIN udhaar u ON u.person_id = p.id
  WHERE 1=1";
$args = [];
if ($q !== '') {
    $like = like_term($q);
    $sql .= " AND (p.name LIKE ? ESCAPE '\\\\' OR IFNULL(p.phone,'') LIKE ? ESCAPE '\\\\')";
    $args[] = $like;
    $args[] = $like;
}
$sql .= ' GROUP BY p.id, p.name, p.phone, p.note';
if ($status === 'pending') {
    $sql .= " HAVING $openExpr > 0";
} elseif ($status === 'settled') {
    $sql .= " HAVING $openExpr = 0 AND $entryExpr > 0";
} else {
    $sql .= " HAVING $entryExpr > 0";
}
if ($type === 'lena') {
    $sql .= " AND $lenaExpr > 0";
} elseif ($type === 'dena') {
    $sql .= " AND $denaExpr > 0";
}
$sql .= " ORDER BY ($lenaExpr + $denaExpr) DESC, p.name ASC";
$stmt = db()->prepare($sql);
$stmt->execute($args);
$people = $stmt->fetchAll();

$recentSql = "SELECT u.*, p.phone FROM udhaar u LEFT JOIN udhaar_people p ON p.id = u.person_id WHERE 1=1";
$recentArgs = [];
if ($status === 'pending' || $status === 'settled') {
    $recentSql .= ' AND u.status = ?';
    $recentArgs[] = $status;
}
if ($type !== '') {
    $recentSql .= ' AND u.type = ?';
    $recentArgs[] = $type;
}
if ($q !== '') {
    $like = like_term($q);
    $recentSql .= " AND (u.person_name LIKE ? ESCAPE '\\\\' OR IFNULL(u.note,'') LIKE ? ESCAPE '\\\\')";
    $recentArgs[] = $like;
    $recentArgs[] = $like;
}
$recentSql .= ' ORDER BY u.date DESC, u.entry_time DESC, u.id DESC LIMIT 40';
$recentStmt = db()->prepare($recentSql);
$recentStmt->execute($recentArgs);
$recent = $recentStmt->fetchAll();

$today = date('Y-m-d');
$pageTitle = 'Udhaar Khata';
$pageSubtitle = 'Lena hai / dena hai, person wise';
$active = 'udhaar';
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="khata-kpis mb-3">
  <div class="kpi-card"><div class="label">Lena hai</div><div class="value"><?= e(format_pkr($totals['lena'])) ?></div><div class="hint">Receivable remaining</div></div>
  <div class="kpi-card"><div class="label">Dena hai</div><div class="value"><?= e(format_pkr($totals['dena'])) ?></div><div class="hint down">Payable remaining</div></div>
  <div class="kpi-card"><div class="label">Open people</div><div class="value"><?= (int) $peopleOpen ?></div><div class="hint">Pending khata</div></div>
  <div class="kpi-card"><div class="label">Overdue entries</div><div class="value"><?= (int) $totals['overdue'] ?></div><div class="hint down">Due date passed</div></div>
</div>

<form class="lux-card mb-3 row g-2" method="get">
  <div class="col-md-4"><input class="form-control" name="q" value="<?= e($q) ?>" placeholder="Search person or phone"></div>
  <div class="col-md-3"><select class="form-select" name="type"><option value="">All types</option><option value="lena" <?= $type==='lena'?'selected':'' ?>>Lena hai</option><option value="dena" <?= $type==='dena'?'selected':'' ?>>Dena hai</option></select></div>
  <div class="col-md-3"><select class="form-select" name="status"><option value="pending" <?= $status==='pending'?'selected':'' ?>>Pending</option><option value="settled" <?= $status==='settled'?'selected':'' ?>>Settled</option><option value="all" <?= $status==='all'?'selected':'' ?>>All</option></select></div>
  <div class="col-md-2"><button class="btn btn-soft w-100">Filter</button></div>
</form>

<div class="d-flex justify-content-between align-items-center gap-2 mb-3">
  <h2 class="section-head mb-0" style="margin-top:0">People</h2>
  <?php if (is_admin()): ?><button class="btn btn-gold" data-bs-toggle="modal" data-bs-target="#udModal">+ Add khata entry</button><?php endif; ?>
</div>

<?php if (!$people): ?>
  <div class="lux-card empty-state mb-3">No khata records match this filter.</div>
<?php else: ?>
<div class="khata-people mb-3">
  <?php foreach ($people as $p):
    $lena = paisa($p['lena']); $dena = paisa($p['dena']);
    $late = !empty($p['next_due']) && $p['next_due'] < $today;
    $last = $p['last_date'] ?? '';
    if (!empty($p['last_pay']) && $p['last_pay'] > $last) {
        $last = $p['last_pay'];
    }
  ?>
  <article class="lux-card khata-person">
    <div class="d-flex justify-content-between gap-2">
      <div>
        <strong><?= e($p['name']) ?></strong>
        <div class="muted"><?= $p['phone'] ? e($p['phone']) : 'No phone saved' ?></div>
      </div>
      <a class="btn btn-soft btn-sm" href="<?= e(url('modules/udhaar/person.php')) ?>?id=<?= (int)$p['id'] ?>">Open ledger</a>
    </div>
    <div class="khata-balances">
      <div><span class="muted">Lena hai</span><div class="amount"><?= e(format_pkr_paisa($lena)) ?></div></div>
      <div><span class="muted">Dena hai</span><div class="amount"><?= e(format_pkr_paisa($dena)) ?></div></div>
    </div>
    <div class="muted <?= $late ? 'overdue' : '' ?>">
      <?= (int)$p['open_n'] ?> open · last <?= e(format_date($last ?: null)) ?> · <?= e(udhaar_balance_label($lena, $dena)) ?>
      <?php if (!empty($p['next_due'])): ?> · due <?= e(format_date($p['next_due'])) ?><?php endif; ?>
    </div>
  </article>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<h2 class="section-head">Recent entries</h2>
<?php if (!$recent): ?>
  <div class="lux-card empty-state">No entries yet. Add a person and record lena/dena.</div>
<?php else: ?>
<div class="table-wrap"><table class="table-lux"><thead><tr><th>Date</th><th>Person</th><th>Type</th><th>Remaining</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($recent as $r): $left = udhaar_remaining($r); ?>
<tr>
  <td data-label="Date" class="nowrap"><?= e(format_date($r['date'], $r['entry_time'] ?? null)) ?></td>
  <td data-label="Person"><a href="<?= e(url('modules/udhaar/person.php')) ?>?id=<?= (int)$r['person_id'] ?>"><?= e($r['person_name']) ?></a></td>
  <td data-label="Type" class="nowrap"><?= $r['type']==='lena'?'Lena hai':'Dena hai' ?></td>
  <td data-label="Remaining" class="amount"><?= e(format_pkr($left)) ?> <span class="muted">/ <?= e(format_pkr($r['amount'])) ?></span></td>
  <td data-label="Status"><?= e($r['status']) ?><?php if ($r['status']==='pending' && !empty($r['due_date']) && $r['due_date'] < $today): ?> <span class="overdue">overdue</span><?php endif; ?></td>
  <td data-label="Actions" class="text-end khata-actions">
    <?php if (is_admin() && $r['status']==='pending'): ?>
      <button class="btn btn-soft btn-sm pay-ud" data-id="<?= (int)$r['id'] ?>" data-left="<?= e($left) ?>">Pay</button>
      <button class="btn btn-soft btn-sm settle" data-id="<?= (int)$r['id'] ?>">Settle</button>
      <button class="btn btn-soft btn-sm edit-ud" data-row='<?= e(json_encode($r, JSON_UNESCAPED_UNICODE)) ?>'>Edit</button>
    <?php endif; ?>
    <?php if (is_admin()): ?>
      <button class="btn btn-ghost btn-sm" data-delete="<?= e(url('modules/udhaar/delete.php')) ?>" data-id="<?= (int)$r['id'] ?>" data-confirm="Delete this khata entry and its payments?">Delete</button>
    <?php endif; ?>
  </td>
</tr>
<?php endforeach; ?>
</tbody></table></div>
<?php endif; ?>

<?php if (is_admin()): ?>
<div class="modal fade" id="udModal" tabindex="-1"><div class="modal-dialog modal-lg"><form class="modal-content lux-modal" data-ajax action="<?= e(url('modules/udhaar/save.php')) ?>">
  <?= csrf_field() ?><input type="hidden" name="id" id="ud_id">
  <div class="modal-header border-0"><h5>Khata entry</h5><button class="btn-close" data-bs-dismiss="modal" type="button"></button></div>
  <div class="modal-body row g-2">
    <div class="col-md-6"><label class="form-label">Person name</label><input class="form-control" name="person_name" id="ud_name" maxlength="120" required></div>
    <div class="col-md-6"><label class="form-label">Phone</label><input class="form-control" name="phone" id="ud_phone" maxlength="30" placeholder="03xx xxxxxxx"></div>
    <div class="col-md-4"><label class="form-label">Type</label><select class="form-select" name="type" id="ud_type"><option value="lena">Lena hai</option><option value="dena">Dena hai</option></select></div>
    <div class="col-md-4"><label class="form-label">Amount</label><input class="form-control" type="number" step="0.01" min="0.01" name="amount" id="ud_amount" required></div>
    <div class="col-md-4"><label class="form-label">Method</label><select class="form-select" name="payment_method" id="ud_method"><?php foreach (payment_methods() as $k=>$v): ?><option value="<?= e($k) ?>"><?= e($v) ?></option><?php endforeach; ?></select></div>
    <div class="col-md-6"><label class="form-label">Date</label><input class="form-control" type="date" name="date" id="ud_date" value="<?= e(date('Y-m-d')) ?>" required></div>
    <div class="col-md-6"><label class="form-label">Time</label><input class="form-control" type="time" name="entry_time" id="ud_time" value="<?= e(date('H:i')) ?>" required></div>
    <div class="col-md-6"><label class="form-label">Due date</label><input class="form-control" type="date" name="due_date" id="ud_due"></div>
    <div class="col-md-6"><label class="form-label">Due time</label><input class="form-control" type="time" name="due_time" id="ud_due_time"></div>
    <div class="col-12"><label class="form-label">Note</label><textarea class="form-control" name="note" id="ud_note" maxlength="2000" rows="2"></textarea></div>
  </div>
  <div class="modal-footer border-0"><button class="btn btn-gold">Save</button></div>
</form></div></div>

<div class="modal fade" id="payModal" tabindex="-1"><div class="modal-dialog"><form class="modal-content lux-modal" data-ajax action="<?= e(url('modules/udhaar/pay.php')) ?>">
  <?= csrf_field() ?><input type="hidden" name="id" id="pay_id">
  <div class="modal-header border-0"><h5>Record payment</h5><button class="btn-close" data-bs-dismiss="modal" type="button"></button></div>
  <div class="modal-body row g-2">
    <div class="col-12"><label class="form-label">Amount</label><input class="form-control" type="number" step="0.01" min="0.01" name="amount" id="pay_amount" required><div class="muted" id="pay_left"></div></div>
    <div class="col-md-6"><label class="form-label">Date</label><input class="form-control" type="date" name="paid_date" id="pay_date" value="<?= e(date('Y-m-d')) ?>" required></div>
    <div class="col-md-6"><label class="form-label">Time</label><input class="form-control" type="time" name="paid_time" id="pay_time" value="<?= e(date('H:i')) ?>" required></div>
    <div class="col-12"><label class="form-label">Method</label><select class="form-select" name="payment_method" id="pay_method"><?php foreach (payment_methods() as $k=>$v): ?><option value="<?= e($k) ?>"><?= e($v) ?></option><?php endforeach; ?></select></div>
    <div class="col-12"><label class="form-label">Note</label><input class="form-control" name="note" id="pay_note" maxlength="2000"></div>
  </div>
  <div class="modal-footer border-0"><button class="btn btn-gold">Save payment</button></div>
</form></div></div>
<?php endif; ?>

<script>
const nowDate = '<?= e(date('Y-m-d')) ?>';
const nowTime = '<?= e(date('H:i')) ?>';
document.querySelector('[data-bs-target="#udModal"]')?.addEventListener('click', () => {
  ud_id.value=''; ud_name.value=''; ud_phone.value=''; ud_type.value='lena'; ud_amount.value=''; ud_method.value='cash';
  ud_date.value=nowDate; ud_time.value=nowTime; ud_due.value=''; ud_due_time.value=''; ud_note.value='';
});
document.querySelectorAll('.edit-ud').forEach(btn => btn.addEventListener('click', () => {
  const r = JSON.parse(btn.dataset.row);
  ud_id.value=r.id; ud_name.value=r.person_name; ud_phone.value=r.phone||''; ud_type.value=r.type; ud_amount.value=r.amount;
  ud_method.value=r.payment_method||'cash'; ud_date.value=r.date; ud_time.value=(r.entry_time||nowTime).slice(0,5);
  ud_due.value=r.due_date||''; ud_due_time.value=(r.due_time||'').slice(0,5); ud_note.value=r.note||'';
  new bootstrap.Modal('#udModal').show();
}));
document.querySelectorAll('.pay-ud').forEach(btn => btn.addEventListener('click', () => {
  pay_id.value=btn.dataset.id; pay_amount.value=btn.dataset.left; pay_date.value=nowDate; pay_time.value=nowTime; pay_method.value='cash'; pay_note.value='';
  pay_left.textContent='Remaining ' + btn.dataset.left;
  new bootstrap.Modal('#payModal').show();
}));
document.querySelectorAll('.settle').forEach(btn => btn.addEventListener('click', async () => {
  const ok = await heConfirm('Settle the remaining amount now?');
  if (!ok) return;
  try { await hePost('modules/udhaar/settle.php', {action:'settle', id: btn.dataset.id}); location.reload(); } catch(e){ heToast(e.message,'error'); }
}));
document.getElementById('ud_due')?.addEventListener('change', () => {
  if (ud_due.value && !ud_due_time.value) ud_due_time.value = nowTime;
  if (!ud_due.value) ud_due_time.value = '';
});
</script>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
