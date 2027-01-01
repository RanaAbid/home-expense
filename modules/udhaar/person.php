<?php
declare(strict_types=1);
require dirname(__DIR__, 2) . '/includes/init.php';
require_login();

$id = (int) ($_GET['id'] ?? 0);
$personStmt = db()->prepare('SELECT * FROM udhaar_people WHERE id = ?');
$personStmt->execute([$id]);
$person = $personStmt->fetch();
if (!$person) {
    flash('error', 'Person not found.');
    header('Location: ' . url('modules/udhaar/index.php'));
    exit;
}

$entryStmt = db()->prepare('SELECT * FROM udhaar WHERE person_id = ? ORDER BY date ASC, entry_time ASC, id ASC');
$entryStmt->execute([$id]);
$entries = $entryStmt->fetchAll();
$ids = array_map(fn($r) => (int) $r['id'], $entries);
$payments = [];
if ($ids) {
    $in = implode(',', array_fill(0, count($ids), '?'));
    $payStmt = db()->prepare("SELECT p.*, u.person_name, u.type FROM udhaar_payments p JOIN udhaar u ON u.id = p.udhaar_id WHERE p.udhaar_id IN ($in) ORDER BY p.paid_date ASC, p.paid_time ASC, p.id ASC");
    $payStmt->execute($ids);
    foreach ($payStmt->fetchAll() as $p) {
        $key = ($p['paid_date'] ?? '') . '|' . ($p['paid_time'] ?? '') . '|' . ($p['type'] ?? '') . '|' . ($p['payment_method'] ?? '') . '|' . ($p['note'] ?? '');
        if (isset($payments[$key])) {
            $payments[$key]['amount'] = from_paisa(paisa($payments[$key]['amount']) + paisa($p['amount']));
            $payments[$key]['ids'][] = (int) $p['id'];
            continue;
        }
        $p['ids'] = [(int) $p['id']];
        $payments[$key] = $p;
    }
    $payments = array_values($payments);
}

$lena = $dena = 0;
foreach ($entries as $r) {
    if ($r['status'] !== 'pending') {
        continue;
    }
    $left = paisa($r['amount']) - paisa($r['paid_amount']);
    if ($r['type'] === 'lena') {
        $lena += $left;
    } else {
        $dena += $left;
    }
}

$events = [];
foreach ($entries as $r) {
    $events[] = [
        'kind' => 'entry',
        'id' => (int) $r['id'],
        'sort' => ($r['date'] ?? '') . ' ' . ($r['entry_time'] ?: '00:00:00') . ' A' . sprintf('%010d', (int) $r['id']),
        'date' => $r['date'],
        'time' => $r['entry_time'] ?? null,
        'type' => $r['type'],
        'amount' => $r['amount'],
        'method' => $r['payment_method'] ?? 'cash',
        'note' => $r['note'] ?? '',
        'label' => $r['type'] === 'lena' ? 'Udhaar diya' : 'Udhaar liya',
        'row' => $r,
    ];
}
foreach ($payments as $p) {
    $events[] = [
        'kind' => 'payment',
        'id' => (int) $p['ids'][0],
        'ids' => $p['ids'],
        'sort' => ($p['paid_date'] ?? '') . ' ' . ($p['paid_time'] ?: '00:00:00') . ' B' . sprintf('%010d', (int) $p['ids'][0]),
        'date' => $p['paid_date'],
        'time' => $p['paid_time'] ?? null,
        'type' => $p['type'],
        'amount' => $p['amount'],
        'method' => $p['payment_method'] ?? 'cash',
        'note' => $p['note'] ?? '',
        'label' => $p['type'] === 'lena' ? 'Wapas mila' : 'Wapas diya',
        'row' => $p,
    ];
}
usort($events, fn($a, $b) => $a['sort'] <=> $b['sort']);

$runLena = 0;
$runDena = 0;
foreach ($events as &$ev) {
    $amt = paisa($ev['amount']);
    if ($ev['kind'] === 'entry') {
        if ($ev['type'] === 'lena') {
            $runLena += $amt;
        } else {
            $runDena += $amt;
        }
    } elseif ($ev['type'] === 'lena') {
        $runLena = max(0, $runLena - $amt);
    } else {
        $runDena = max(0, $runDena - $amt);
    }
    $ev['balance'] = udhaar_balance_label($runLena, $runDena);
    $ev['bal_lena'] = $runLena;
    $ev['bal_dena'] = $runDena;
}
unset($ev);
$methods = payment_methods();

$pageTitle = $person['name'];
$pageSubtitle = 'Person khata: udhaar aur wapsi';
$active = 'udhaar';
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center gap-2 mb-3">
  <a class="btn btn-ghost" href="<?= e(url('modules/udhaar/index.php')) ?>">Back to khata</a>
  <?php if (is_admin()): ?>
  <div class="khata-toolbar">
    <button class="btn btn-soft" data-bs-toggle="modal" data-bs-target="#personModal">Edit person</button>
    <button class="btn btn-gold add-side" data-type="lena">+ Udhaar diya</button>
    <button class="btn btn-gold add-side" data-type="dena">+ Udhaar liya</button>
    <button class="btn btn-soft person-pay" data-type="lena" <?= $lena > 0 ? '' : 'disabled' ?>>Wapas mila</button>
    <button class="btn btn-soft person-pay" data-type="dena" <?= $dena > 0 ? '' : 'disabled' ?>>Wapas diya</button>
  </div>
  <?php endif; ?>
</div>

<div class="khata-kpis mb-3">
  <div class="kpi-card"><div class="label">Lena hai</div><div class="value"><?= e(format_pkr_paisa($lena)) ?></div></div>
  <div class="kpi-card"><div class="label">Dena hai</div><div class="value"><?= e(format_pkr_paisa($dena)) ?></div></div>
  <div class="kpi-card"><div class="label">Net balance</div><div class="value value-sm"><?= e(udhaar_balance_label($lena, $dena)) ?></div></div>
  <div class="kpi-card"><div class="label">Records</div><div class="value"><?= count($events) ?></div></div>
</div>
<?php if (!empty($person['note']) || !empty($person['phone'])): ?>
  <div class="lux-card mb-3"><?php if (!empty($person['phone'])): ?><div>Phone: <?= e($person['phone']) ?></div><?php endif; ?><?php if (!empty($person['note'])): ?><div><?= e($person['note']) ?></div><?php endif; ?></div>
<?php endif; ?>

<section class="lux-card khata-ledger mb-3">
  <div class="khata-ledger-head">
    <div>
      <h2>Khata history</h2>
      <p>Har udhaar aur har wapsi date aur time ke sath save rehti hai. Balance har record ke baad update hota hai.</p>
    </div>
    <div class="khata-ledger-count"><?= count($events) ?> record<?= count($events) === 1 ? '' : 's' ?></div>
  </div>
<?php if (!$events): ?>
  <div class="empty-state">Is person ka koi record nahi. Udhaar diya ya liya add karo.</div>
<?php else: ?>
<div class="table-wrap"><table class="table-lux khata-history"><thead><tr><th>Date</th><th>Particulars</th><th class="num">Amount</th><th class="num">Balance</th><th></th></tr></thead><tbody>
<?php foreach ($events as $ev):
    $kindClass = $ev['kind']==='entry' ? ($ev['type']==='lena'?'took':'gave') : ($ev['type']==='lena'?'gave':'took');
    $clock = time_input($ev['time'] ?? null);
    $net = (int) $ev['bal_lena'] - (int) $ev['bal_dena'];
?>
<tr>
  <td data-label="Date" class="khata-when">
    <div class="khata-date"><?= e(format_date($ev['date'])) ?></div>
    <?php if ($clock !== ''): ?><div class="khata-time"><?= e(date('h:i A', strtotime($clock))) ?></div><?php endif; ?>
  </td>
  <td data-label="Particulars">
    <div class="khata-kind <?= e($kindClass) ?>"><?= e($ev['label']) ?></div>
    <div class="khata-meta"><?= e($methods[$ev['method']] ?? ucfirst((string) $ev['method'])) ?></div>
    <?php if ($ev['note']): ?><div class="khata-note"><?= e($ev['note']) ?></div><?php endif; ?>
  </td>
  <td data-label="Amount" class="amount num"><?= e(format_pkr($ev['amount'])) ?></td>
  <td data-label="Balance" class="amount num">
    <div class="khata-bal">
    <?php if ($net > 0): ?>
      <span>Lena hai</span><strong><?= e(format_pkr_paisa($net)) ?></strong>
    <?php elseif ($net < 0): ?>
      <span>Dena hai</span><strong><?= e(format_pkr_paisa(-$net)) ?></strong>
    <?php else: ?>
      <span>Clear</span><strong><?= e(format_pkr_paisa(0)) ?></strong>
    <?php endif; ?>
    </div>
  </td>
  <td data-label="Actions" class="text-end khata-actions">
    <?php if (is_admin() && $ev['kind']==='payment'): ?>
      <button class="btn btn-ghost btn-sm" data-delete="<?= e(url('modules/udhaar/payment_delete.php')) ?>" data-id="<?= e(implode(',', $ev['ids'])) ?>" data-confirm="Delete this wapsi record and reopen the balance?">Delete</button>
    <?php endif; ?>
    <?php if (is_admin() && $ev['kind']==='entry'): ?>
      <?php if (($ev['row']['status'] ?? '') === 'pending'): ?>
        <button class="btn btn-soft btn-sm edit-ud" data-row='<?= e(json_encode($ev['row'] + ['phone' => $person['phone']], JSON_UNESCAPED_UNICODE)) ?>'>Edit</button>
      <?php endif; ?>
      <button class="btn btn-ghost btn-sm" data-delete="<?= e(url('modules/udhaar/delete.php')) ?>" data-id="<?= (int)$ev['id'] ?>" data-confirm="Delete this udhaar record and its wapsi entries?">Delete</button>
    <?php endif; ?>
  </td>
</tr>
<?php endforeach; ?>
</tbody></table></div>
<?php endif; ?>
</section>

<?php if (is_admin()): ?>
<div class="modal fade" id="udModal" tabindex="-1"><div class="modal-dialog modal-lg"><form class="modal-content lux-modal" data-ajax action="<?= e(url('modules/udhaar/save.php')) ?>">
  <?= csrf_field() ?><input type="hidden" name="id" id="ud_id">
  <div class="modal-header border-0"><h5 id="udTitle">Khata entry</h5><button class="btn-close" data-bs-dismiss="modal" type="button"></button></div>
  <div class="modal-body row g-2">
    <div class="col-md-6"><label class="form-label">Person name</label><input class="form-control" name="person_name" id="ud_name" maxlength="120" value="<?= e($person['name']) ?>" required></div>
    <div class="col-md-6"><label class="form-label">Phone</label><input class="form-control" name="phone" id="ud_phone" maxlength="30" value="<?= e($person['phone'] ?? '') ?>"></div>
    <div class="col-md-4"><label class="form-label">Type</label><select class="form-select" name="type" id="ud_type"><option value="lena">Udhaar diya / Lena hai</option><option value="dena">Udhaar liya / Dena hai</option></select></div>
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

<div class="modal fade" id="personPayModal" tabindex="-1"><div class="modal-dialog"><form class="modal-content lux-modal" data-ajax action="<?= e(url('modules/udhaar/person_pay.php')) ?>">
  <?= csrf_field() ?>
  <input type="hidden" name="person_id" value="<?= (int)$person['id'] ?>">
  <input type="hidden" name="type" id="pp_type" value="lena">
  <div class="modal-header border-0"><h5 id="pp_title">Wapas mila</h5><button class="btn-close" data-bs-dismiss="modal" type="button"></button></div>
  <div class="modal-body row g-2">
    <div class="col-12"><label class="form-label">Amount</label><input class="form-control" type="number" step="0.01" min="0.01" name="amount" id="pp_amount" required><div class="muted" id="pp_left"></div></div>
    <div class="col-md-6"><label class="form-label">Date</label><input class="form-control" type="date" name="paid_date" id="pp_date" value="<?= e(date('Y-m-d')) ?>" required></div>
    <div class="col-md-6"><label class="form-label">Time</label><input class="form-control" type="time" name="paid_time" id="pp_time" value="<?= e(date('H:i')) ?>" required></div>
    <div class="col-12"><label class="form-label">Method</label><select class="form-select" name="payment_method" id="pp_method"><?php foreach (payment_methods() as $k=>$v): ?><option value="<?= e($k) ?>"><?= e($v) ?></option><?php endforeach; ?></select></div>
    <div class="col-12"><label class="form-label">Note</label><input class="form-control" name="note" id="pp_note" maxlength="2000"></div>
  </div>
  <div class="modal-footer border-0"><button class="btn btn-gold">Save record</button></div>
</form></div></div>

<div class="modal fade" id="personModal" tabindex="-1"><div class="modal-dialog"><form class="modal-content lux-modal" data-ajax action="<?= e(url('modules/udhaar/person_save.php')) ?>">
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$person['id'] ?>">
  <div class="modal-header border-0"><h5>Edit person</h5><button class="btn-close" data-bs-dismiss="modal" type="button"></button></div>
  <div class="modal-body row g-2">
    <div class="col-12"><label class="form-label">Name</label><input class="form-control" name="name" maxlength="120" value="<?= e($person['name']) ?>" required></div>
    <div class="col-12"><label class="form-label">Phone</label><input class="form-control" name="phone" maxlength="30" value="<?= e($person['phone'] ?? '') ?>"></div>
    <div class="col-12"><label class="form-label">Note</label><textarea class="form-control" name="note" maxlength="2000" rows="3"><?= e($person['note'] ?? '') ?></textarea></div>
  </div>
  <div class="modal-footer border-0"><button class="btn btn-gold">Save person</button></div>
</form></div></div>
<?php endif; ?>

<script>
const nowDate = '<?= e(date('Y-m-d')) ?>';
const nowTime = '<?= e(date('H:i')) ?>';
const lenaLeft = <?= json_encode(from_paisa($lena)) ?>;
const denaLeft = <?= json_encode(from_paisa($dena)) ?>;
function openEntry(type) {
  ud_id.value=''; ud_name.value=<?= json_encode($person['name']) ?>; ud_phone.value=<?= json_encode((string)($person['phone'] ?? '')) ?>;
  ud_type.value=type; ud_amount.value=''; ud_method.value='cash'; ud_date.value=nowDate; ud_time.value=nowTime; ud_due.value=''; ud_due_time.value=''; ud_note.value='';
  udTitle.textContent = type === 'dena' ? 'Udhaar liya' : 'Udhaar diya';
  new bootstrap.Modal('#udModal').show();
}
document.querySelectorAll('.add-side').forEach(btn => btn.addEventListener('click', () => openEntry(btn.dataset.type)));
document.querySelectorAll('.edit-ud').forEach(btn => btn.addEventListener('click', () => {
  const r = JSON.parse(btn.dataset.row);
  ud_id.value=r.id; ud_name.value=r.person_name; ud_phone.value=r.phone||''; ud_type.value=r.type; ud_amount.value=r.amount;
  ud_method.value=r.payment_method||'cash'; ud_date.value=r.date; ud_time.value=(r.entry_time||nowTime).slice(0,5);
  ud_due.value=r.due_date||''; ud_due_time.value=(r.due_time||'').slice(0,5); ud_note.value=r.note||'';
  udTitle.textContent = 'Edit record';
  new bootstrap.Modal('#udModal').show();
}));
document.querySelectorAll('.person-pay').forEach(btn => btn.addEventListener('click', () => {
  const type = btn.dataset.type;
  pp_type.value = type;
  pp_title.textContent = type === 'dena' ? 'Wapas diya' : 'Wapas mila';
  pp_amount.value = type === 'dena' ? denaLeft : lenaLeft;
  pp_left.textContent = 'Remaining ' + (type === 'dena' ? denaLeft : lenaLeft);
  pp_date.value = nowDate; pp_time.value = nowTime; pp_method.value = 'cash'; pp_note.value = '';
  new bootstrap.Modal('#personPayModal').show();
}));
document.getElementById('ud_due')?.addEventListener('change', () => {
  if (ud_due.value && !ud_due_time.value) ud_due_time.value = nowTime;
  if (!ud_due.value) ud_due_time.value = '';
});
</script>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
