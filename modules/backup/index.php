<?php
declare(strict_types=1);
require dirname(__DIR__, 2) . '/includes/init.php';
require_admin();

$pageTitle = 'Backup';
$pageSubtitle = 'Download or restore your data';
$active = 'backup';
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="grid-2">
  <div class="lux-card">
    <h3 style="font-family:var(--serif)">Download backup</h3>
    <p class="muted">JSON export of all tables. Keep this file safe.</p>
    <a class="btn btn-gold" href="<?= e(url('modules/backup/download.php')) ?>">Download backup</a>
  </div>
  <form class="lux-card" method="post" action="<?= e(url('modules/backup/restore.php')) ?>" enctype="multipart/form-data" onsubmit="return confirm('Restore will replace ALL current data. Continue?')">
    <?= csrf_field() ?>
    <h3 style="font-family:var(--serif)">Restore backup</h3>
    <p class="muted">Warning: this replaces current data.</p>
    <input class="form-control mb-2" type="file" name="backup" accept=".json,application/json" required>
    <button class="btn btn-ghost">Restore</button>
  </form>
</div>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
