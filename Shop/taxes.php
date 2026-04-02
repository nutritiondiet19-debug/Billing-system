<?php
require_once 'includes/layout.php';
require_once 'config/db.php';

$db = getDB();
$taxes = $db->query("SELECT * FROM taxes WHERE is_active = 1 ORDER BY type, rate")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <?php renderHead('Manage Taxes'); ?>
</head>
<body>

<?php renderSidebar('taxes'); ?>

<div class="main-content" style="margin-left:260px;min-height:100vh;transition:margin 0.4s ease">

  <header class="app-header px-5 py-3.5 flex items-center justify-between no-print">
    <div class="flex items-center gap-3">
      <button class="md:hidden neu-btn p-2" onclick="document.getElementById('sidebar').classList.toggle('open')">
        <i data-lucide="menu" class="w-5 h-5"></i>
      </button>
      <div>
        <h1 class="font-bold text-lg" style="color:var(--text-primary)">Taxes</h1>
        <p class="text-xs" style="color:var(--text-muted)"><?= count($taxes) ?> tax configurations</p>
      </div>
    </div>
    <div class="flex items-center gap-3">
      <button class="dark-toggle"></button>
      <button onclick="openTaxModal()" class="save-btn px-5 py-2 text-sm flex items-center gap-2">
        <i data-lucide="plus" class="w-4 h-4"></i> Add Tax
      </button>
    </div>
  </header>

  <main class="p-4 md:p-6 max-w-3xl mx-auto">
    <!-- Tax Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
      <?php foreach ($taxes as $t): ?>
      <div class="glass-card p-4">
        <div class="flex items-start justify-between">
          <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl flex items-center justify-center font-bold"
                 style="background:var(--primary-light);color:var(--primary)">%</div>
            <div>
              <div class="font-semibold" style="color:var(--text-primary)"><?= htmlspecialchars($t['name']) ?></div>
              <div class="text-xs mt-1 font-bold" style="color:var(--primary)"><?= $t['rate'] ?>% <?= $t['type'] ?></div>
            </div>
          </div>
          <button onclick="deleteTax(<?= $t['id'] ?>)" class="delete-btn" style="width:28px;height:28px" title="Delete">
            <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
          </button>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </main>
</div>

<!-- Tax Manage Modal -->
<div class="bottom-sheet-overlay" id="tax-overlay-manage" onclick="closeTaxModal()"></div>
<div class="bottom-sheet" id="tax-sheet-manage" style="max-width:480px">
  <div class="sheet-handle"></div>
  <div class="px-5 pb-3 flex items-center justify-between">
    <h3 class="font-bold text-base" style="color:var(--text-primary)">Add New Tax</h3>
    <button onclick="closeTaxModal()" class="neu-btn p-1.5 rounded-full" style="color:var(--text-muted)">
      <i data-lucide="x" class="w-5 h-5"></i>
    </button>
  </div>
  <form id="tax-form" class="px-5 pb-5 space-y-3" onsubmit="saveTax(event)">
    <div>
      <label class="app-label">Tax Name *</label>
      <input type="text" id="tax-name" class="app-input" required placeholder="e.g. GST 18%" />
    </div>
    <div class="grid grid-cols-2 gap-3">
      <div>
        <label class="app-label">Rate (%) *</label>
        <input type="number" id="tax-rate" class="app-input" required min="0" step="0.01" placeholder="18" />
      </div>
      <div>
        <label class="app-label">Type</label>
        <select id="tax-type" class="app-input app-select">
          <option value="GST">GST</option>
          <option value="IGST">IGST</option>
          <option value="NONE">NONE</option>
        </select>
      </div>
    </div>
    <button type="submit" class="save-btn w-full py-3 mt-3 flex items-center justify-center gap-2">
      <i data-lucide="check" class="w-4 h-4"></i> Add Tax
    </button>
  </form>
</div>

<script src="/Shop/assets/js/app.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => { if (typeof lucide !== 'undefined') lucide.createIcons(); });

function openTaxModal() {
  document.getElementById('tax-form').reset();
  document.getElementById('tax-overlay-manage').classList.add('open');
  document.getElementById('tax-sheet-manage').classList.add('open');
}

function closeTaxModal() {
  document.getElementById('tax-overlay-manage').classList.remove('open');
  document.getElementById('tax-sheet-manage').classList.remove('open');
}

async function saveTax(e) {
  e.preventDefault();
  const data = {
    name: document.getElementById('tax-name').value,
    rate: document.getElementById('tax-rate').value,
    type: document.getElementById('tax-type').value,
  };
  Loader.show('Adding...');
  const res = await API.post('/Shop/api/taxes.php', data);
  Loader.hide();
  if (res.success) { Toast.show(res.message, 'success'); setTimeout(() => location.reload(), 800); }
  else Toast.show(res.error || 'Error', 'error');
}

async function deleteTax(id) {
  const ok = await confirmAction('Delete this tax option?');
  if (!ok) return;
  const res = await API.delete(`/Shop/api/taxes.php?id=${id}`);
  if (res.success) { Toast.show('Tax removed', 'success'); location.reload(); }
  else Toast.show(res.error || 'Error', 'error');
}
</script>
</body>
</html>
