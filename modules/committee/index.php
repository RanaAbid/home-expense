<?php
declare(strict_types=1);
require dirname(__DIR__, 2) . '/includes/init.php';
require_login();
$c = db()->query('SELECT * FROM committee ORDER BY id LIMIT 1')->fetch() ?: [
  'title'=>'Family Committee','monthly_amount'=>'67500.00','total_members'=>10,'start_month'=>'2027-01','my_turn_month'=>'2027-10','note'=>''
];
$paidStmt = db()->prepare("SELECT COUNT(*) FROM expenses e JOIN categories cat ON cat.id=e.category_id WHERE e.is_fixed=1 AND e.status='paid' AND cat.name='Committee' AND e.fixed_month >= ?");
$paidStmt->execute([$c['start_month']]);
$paidMonths = (int) $paidStmt->fetchColumn();
$members = (int) $c['total_members'];
$remain = max(0, $members - $paidMonths);
$paidTotal = $paidMonths * paisa($c['monthly_amount']);
$expect = $members * paisa($c['monthly_amount']);
$now = selected_month();
$turn = $c['my_turn_month'];
$countdown = 0;
$cursor = $now;
while ($cursor < $turn && $countdown < 240) { $countdown++; $cursor = month_shift($cursor, 1); }
if ($now > $turn) $countdown = 0;
$pageTitle = 'Committee'; $pageSubtitle = 'Simple committee tracker'; $active = 'committee';
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="grid-3 mb-3">
  <div class="kpi-card tilt-card"><div class="label">Months paid</div><div class="value"><?= $paidMonths ?></div></div>
  <div class="kpi-card tilt-card"><div class="label">Months remaining</div><div class="value"><?= $remain ?></div></div>
  <div class="kpi-card tilt-card"><div class="label">Expected on my turn</div><div class="value"><?= e(format_pkr_paisa($expect)) ?></div></div>
</div>
<div class="lux-card mb-3">
  <p>Total paid so far: <strong><?= e(format_pkr_paisa($paidTotal)) ?></strong></p>
  <p>Countdown to my turn (<?= e(month_label($turn)) ?>): <strong><?= $countdown ?> month(s)</strong></p>
  <p class="muted">Paid months are counted from Committee fixed bills marked paid.</p>
</div>
<?php if (is_admin()): ?>
<form class="lux-card row g-2" data-ajax action="<?= e(url('modules/committee/save.php')) ?>">
  <?= csrf_field() ?>
  <div class="col-md-6"><label class="form-label">Title</label><input class="form-control" name="title" value="<?= e($c['title']) ?>"></div>
  <div class="col-md-6"><label class="form-label">Monthly amount</label><input class="form-control" name="monthly_amount" type="number" step="0.01" value="<?= e($c['monthly_amount']) ?>"></div>
  <div class="col-md-4"><label class="form-label">Total members</label><input class="form-control" name="total_members" type="number" min="1" value="<?= (int)$c['total_members'] ?>"></div>
  <div class="col-md-4"><label class="form-label">Start month</label><input class="form-control" name="start_month" type="month" value="<?= e($c['start_month']) ?>"></div>
  <div class="col-md-4"><label class="form-label">My turn month</label><input class="form-control" name="my_turn_month" type="month" value="<?= e($c['my_turn_month']) ?>"></div>
  <div class="col-12"><label class="form-label">Note</label><input class="form-control" name="note" value="<?= e($c['note'] ?? '') ?>"></div>
  <div class="col-12"><button class="btn btn-gold">Save committee</button></div>
</form>
<?php endif; ?>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
