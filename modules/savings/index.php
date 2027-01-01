<?php
declare(strict_types=1);
require dirname(__DIR__, 2) . '/includes/init.php';
require_login();
$rows = db()->query('SELECT * FROM savings_goals ORDER BY status, target_date IS NULL, target_date')->fetchAll();
$pageTitle = 'Savings Goals'; $pageSubtitle = 'Bachat ke targets'; $active = 'savings';
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="d-flex justify-content-end mb-3"><?php if (is_admin()): ?><button class="btn btn-gold" data-bs-toggle="modal" data-bs-target="#goalModal">+ Goal</button><?php endif; ?></div>
<?php if (!$rows): ?><div class="lux-card empty-state">No savings goal yet. Add one to track progress.</div><?php endif; ?>
<div class="grid-2">
<?php foreach ($rows as $g):
  $pct = paisa($g['target_amount']) > 0 ? (paisa($g['saved_amount']) / paisa($g['target_amount'])) * 100 : 0;
?>
  <div class="lux-card tilt-card">
    <div class="d-flex justify-content-between"><h3 style="font-family:var(--serif);margin:0"><?= e($g['title']) ?></h3><span class="muted"><?= e($g['status']) ?></span></div>
    <div class="mt-2"><?= e(format_pkr($g['saved_amount'])) ?> of <?= e(format_pkr($g['target_amount'])) ?></div>
    <div class="progress-lux mt-2"><span data-width="<?= e((string) min(100,$pct)) ?>"></span></div>
    <div class="muted mt-1"><?= number_format($pct,0) ?>% · Target <?= e(format_date($g['target_date'], $g['target_time'] ?? null)) ?></div>
    <?php if (is_admin()): ?>
    <form class="d-flex gap-2 mt-2" data-ajax action="<?= e(url('modules/savings/add.php')) ?>">
      <?= csrf_field() ?><input type="hidden" name="action" value="add_saved"><input type="hidden" name="id" value="<?= (int)$g['id'] ?>">
      <input class="form-control" type="number" step="0.01" min="0.01" name="amount" placeholder="Add savings" required>
      <button class="btn btn-gold">Add</button>
    </form>
    <button class="btn btn-soft btn-sm mt-2 edit-goal" data-row='<?= e(json_encode($g)) ?>'>Edit</button>
    <button class="btn btn-ghost btn-sm mt-2" data-delete="<?= e(url('modules/savings/delete.php')) ?>" data-id="<?= (int)$g['id'] ?>">Delete</button>
    <?php endif; ?>
  </div>
<?php endforeach; ?>
</div>
<div class="modal fade" id="goalModal" tabindex="-1"><div class="modal-dialog"><form class="modal-content lux-modal" data-ajax action="<?= e(url('modules/savings/save.php')) ?>">
  <?= csrf_field() ?><input type="hidden" name="id" id="sg_id">
  <div class="modal-header border-0"><h5>Savings goal</h5><button class="btn-close" data-bs-dismiss="modal" type="button"></button></div>
  <div class="modal-body row g-2">
    <div class="col-12"><input class="form-control" name="title" id="sg_title" placeholder="Goal title" required></div>
    <div class="col-md-6"><input class="form-control" type="number" step="0.01" name="target_amount" id="sg_target" placeholder="Target" required></div>
    <div class="col-md-6"><input class="form-control" type="number" step="0.01" name="saved_amount" id="sg_saved" placeholder="Saved so far" value="0"></div>
    <div class="col-md-6"><label class="form-label">Target date</label><input class="form-control" type="date" name="target_date" id="sg_date"></div>
    <div class="col-md-6"><label class="form-label">Target time</label><input class="form-control" type="time" name="target_time" id="sg_time"></div>
    <div class="col-md-6"><select class="form-select" name="status" id="sg_status"><option value="active">Active</option><option value="paused">Paused</option><option value="completed">Completed</option></select></div>
    <div class="col-12"><textarea class="form-control" name="note" id="sg_note" placeholder="Note"></textarea></div>
  </div>
  <div class="modal-footer border-0"><button class="btn btn-gold">Save</button></div>
</form></div></div>
<script>
document.querySelector('[data-bs-target="#goalModal"]')?.addEventListener('click', () => {
  sg_id.value=''; sg_title.value=''; sg_target.value=''; sg_saved.value='0'; sg_date.value=''; sg_time.value=''; sg_status.value='active'; sg_note.value='';
});
document.querySelectorAll('.edit-goal').forEach(btn => btn.addEventListener('click', () => {
  const r = JSON.parse(btn.dataset.row);
  sg_id.value=r.id; sg_title.value=r.title; sg_target.value=r.target_amount; sg_saved.value=r.saved_amount;
  sg_date.value=r.target_date||''; sg_time.value=(r.target_time||'').slice(0,5); sg_status.value=r.status; sg_note.value=r.note||'';
  new bootstrap.Modal('#goalModal').show();
}));
</script>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
