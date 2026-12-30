<?php
declare(strict_types=1);
require dirname(__DIR__, 2) . '/includes/init.php';
require_login();
$rows = db()->query('SELECT * FROM categories ORDER BY type, sort_order, name')->fetchAll();
$icons = ['bi-basket','bi-lightning-charge','bi-wifi','bi-fuel-pump','bi-house-heart','bi-people','bi-building','bi-heart-pulse','bi-mortarboard','bi-bag','bi-cup-hot','bi-gift','bi-heart','bi-three-dots','bi-briefcase','bi-shop','bi-laptop','bi-house','bi-plus-circle','bi-tag','bi-cart','bi-droplet','bi-phone','bi-car-front'];
$pageTitle = 'Categories'; $pageSubtitle = 'Income aur expense labels'; $active = 'categories';
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="d-flex justify-content-end mb-3"><?php if (is_admin()): ?><button class="btn btn-gold" data-bs-toggle="modal" data-bs-target="#catModal">+ Category</button><?php endif; ?></div>
<div class="table-wrap"><table class="table-lux"><thead><tr><th>Icon</th><th>Name</th><th>Type</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $r): ?>
<tr>
  <td><i class="bi <?= e($r['icon']) ?>" style="color:<?= e($r['color']) ?>"></i></td>
  <td><?= e($r['name']) ?></td>
  <td><?= e($r['type']) ?></td>
  <td><?= $r['is_active'] ? 'Active' : 'Off' ?></td>
  <td class="text-end"><?php if (is_admin()): ?>
    <button class="btn btn-soft btn-sm edit-cat" data-row='<?= e(json_encode($r)) ?>'>Edit</button>
    <button class="btn btn-ghost btn-sm toggle-cat" data-id="<?= (int)$r['id'] ?>"><?= $r['is_active'] ? 'Turn off' : 'Turn on' ?></button>
    <button class="btn btn-ghost btn-sm" data-delete="<?= e(url('modules/categories/delete.php')) ?>" data-id="<?= (int)$r['id'] ?>" data-confirm="Delete this category? If it has transactions, turn it off instead.">Delete</button>
  <?php endif; ?></td>
</tr>
<?php endforeach; ?>
</tbody></table></div>

<div class="modal fade" id="catModal" tabindex="-1"><div class="modal-dialog"><form class="modal-content lux-modal" data-ajax action="<?= e(url('modules/categories/save.php')) ?>">
  <?= csrf_field() ?><input type="hidden" name="id" id="ct_id">
  <div class="modal-header border-0"><h5>Category</h5><button class="btn-close" data-bs-dismiss="modal" type="button"></button></div>
  <div class="modal-body row g-2">
    <div class="col-12"><label class="form-label">Name</label><input class="form-control" name="name" id="ct_name" required></div>
    <div class="col-md-6"><label class="form-label">Type</label><select class="form-select" name="type" id="ct_type"><option value="expense">Expense</option><option value="income">Income</option></select></div>
    <div class="col-md-6"><label class="form-label">Color</label><input class="form-control" type="color" name="color" id="ct_color" value="#C4A36A"></div>
    <div class="col-12"><label class="form-label">Icon</label><select class="form-select" name="icon" id="ct_icon"><?php foreach ($icons as $ic): ?><option value="<?= e($ic) ?>"><?= e($ic) ?></option><?php endforeach; ?></select></div>
  </div>
  <div class="modal-footer border-0"><button class="btn btn-gold">Save</button></div>
</form></div></div>
<script>
document.querySelectorAll('.edit-cat').forEach(btn => btn.addEventListener('click', () => {
  const r = JSON.parse(btn.dataset.row);
  ct_id.value=r.id; ct_name.value=r.name; ct_type.value=r.type; ct_color.value=r.color; ct_icon.value=r.icon;
  new bootstrap.Modal('#catModal').show();
}));
document.querySelectorAll('.toggle-cat').forEach(btn => btn.addEventListener('click', async () => {
  try { const j = await hePost('modules/categories/toggle.php', {action:'toggle', id: btn.dataset.id}); heToast(j.message); location.reload(); } catch(e){ heToast(e.message,'error'); }
}));
</script>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
