    </main>
  </div>
</div>

<nav class="bottom-nav d-lg-none">
  <a href="<?= e(url('modules/dashboard/index.php')) ?>" class="<?= ($active ?? '') === 'dashboard' ? 'active' : '' ?>"><i class="bi bi-grid-1x2"></i><span>Home</span></a>
  <a href="<?= e(url('modules/expenses/index.php')) ?>" class="<?= ($active ?? '') === 'expenses' ? 'active' : '' ?>"><i class="bi bi-wallet2"></i><span>Spend</span></a>
  <a href="<?= e(url('modules/income/index.php')) ?>" class="<?= ($active ?? '') === 'income' ? 'active' : '' ?>"><i class="bi bi-plus-circle"></i><span>Income</span></a>
  <a href="<?= e(url('modules/reports/index.php')) ?>" class="<?= ($active ?? '') === 'reports' ? 'active' : '' ?>"><i class="bi bi-bar-chart"></i><span>Reports</span></a>
  <button type="button" id="moreNav"><i class="bi bi-three-dots"></i><span>More</span></button>
</nav>

<div class="toast-stack" id="toastStack"></div>

<div class="modal fade" id="confirmModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content lux-modal">
      <div class="modal-header border-0">
        <h5 class="modal-title">Please confirm</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body" id="confirmText">Are you sure?</div>
      <div class="modal-footer border-0">
        <button type="button" class="btn btn-ghost" data-bs-dismiss="modal">Cancel</button>
        <button type="button" class="btn btn-gold" id="confirmYes">Yes, continue</button>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/gsap@3.12.5/dist/gsap.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.6/dist/chart.umd.min.js"></script>
<script src="<?= e(asset('js/app.js')) ?>?v=6"></script>
<script src="<?= e(asset('js/charts.js')) ?>?v=5"></script>
<?php if (!empty($pageScripts)) echo $pageScripts; ?>
</body>
</html>
