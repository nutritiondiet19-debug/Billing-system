<?php
require_once 'includes/layout.php';
require_once 'config/db.php';

$db = getDB();
$customers = $db->query("SELECT * FROM customers ORDER BY name")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <?php renderHead('Customers'); ?>
</head>
<body>

<?php renderSidebar('customers'); ?>

<div class="main-content" style="margin-left:260px;min-height:100vh;transition:margin 0.4s ease">

  <header class="app-header px-5 py-3.5 flex items-center justify-between no-print">
    <div class="flex items-center gap-3">
      <button class="md:hidden neu-btn p-2" onclick="document.getElementById('sidebar').classList.toggle('open')">
        <i data-lucide="menu" class="w-5 h-5"></i>
      </button>
      <div>
        <h1 class="font-bold text-lg" style="color:var(--text-primary)">Customers</h1>
        <p class="text-xs" style="color:var(--text-muted)"><?= count($customers) ?> customers</p>
      </div>
    </div>
    <div class="flex items-center gap-3">
      <button class="dark-toggle"></button>
      <button onclick="openCustModal()" class="save-btn px-5 py-2 text-sm flex items-center gap-2">
        <i data-lucide="user-plus" class="w-4 h-4"></i> Add Customer
      </button>
    </div>
  </header>

  <main class="p-4 md:p-6">

    <!-- Search -->
    <div class="glass-card p-4 mb-4">
      <div class="relative">
        <i data-lucide="search" class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2" style="color:var(--text-muted)"></i>
        <input type="text" id="cust-search" class="app-input" style="padding-left:36px" placeholder="Search by name or phone..." oninput="filterCust()" />
      </div>
    </div>

    <!-- Customer Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4" id="cust-grid">
      <?php foreach ($customers as $c): ?>
      <div class="glass-card p-4 cust-card" data-search="<?= strtolower($c['name'] . ' ' . $c['phone'] . ' ' . $c['email']) ?>">
        <div class="flex items-start justify-between mb-3">
          <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl flex items-center justify-center text-lg font-bold"
                 style="background:var(--grad-accent);color:white"><?= strtoupper(substr($c['name'], 0, 1)) ?></div>
            <div>
              <div class="font-semibold" style="color:var(--text-primary)"><?= htmlspecialchars($c['name']) ?></div>
              <div class="text-xs" style="color:var(--text-muted)"><?= htmlspecialchars($c['phone'] ?: 'No phone') ?></div>
            </div>
          </div>
          <div class="flex items-center gap-1">
            <button onclick='editCust(<?= json_encode($c) ?>)' class="neu-btn p-1.5 rounded-lg" title="Edit">
              <i data-lucide="pencil" class="w-3.5 h-3.5" style="color:var(--primary)"></i>
            </button>
            <button onclick="deleteCust(<?= $c['id'] ?>)" class="delete-btn" style="width:28px;height:28px" title="Delete">
              <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
            </button>
          </div>
        </div>
        <?php if ($c['email']): ?><div class="text-xs mb-1" style="color:var(--text-muted)">📧 <?= htmlspecialchars($c['email']) ?></div><?php endif; ?>
        <?php if ($c['address']): ?><div class="text-xs mb-1" style="color:var(--text-muted)">📍 <?= htmlspecialchars($c['address']) ?></div><?php endif; ?>
        <?php if ($c['gstin']): ?><span class="badge badge-primary mt-1">GSTIN: <?= htmlspecialchars($c['gstin']) ?></span><?php endif; ?>
      </div>
      <?php endforeach; ?>
    </div>
    <?php if (empty($customers)): ?>
    <div class="glass-card p-10 text-center" style="color:var(--text-muted)">
      <i data-lucide="users" class="w-12 h-12 mx-auto mb-3 opacity-30"></i>
      <p>No customers yet. Add your first customer!</p>
    </div>
    <?php endif; ?>

  </main>
</div>

<!-- Customer Modal -->
<div class="bottom-sheet-overlay" id="cust-overlay" onclick="closeCustModal()"></div>
<div class="bottom-sheet" id="cust-sheet" style="max-width:480px">
  <div class="sheet-handle"></div>
  <div class="px-5 pb-3 flex items-center justify-between">
    <h3 class="font-bold text-base" id="cust-modal-title" style="color:var(--text-primary)">Add Customer</h3>
    <button onclick="closeCustModal()" class="neu-btn p-1.5 rounded-full" style="color:var(--text-muted)">
      <i data-lucide="x" class="w-5 h-5"></i>
    </button>
  </div>
  <form id="cust-form" class="px-5 pb-5 space-y-3" onsubmit="saveCust(event)">
    <input type="hidden" id="cust-edit-id" value="">
    <div>
      <label class="app-label">Name *</label>
      <input type="text" id="cust-name" class="app-input" required placeholder="Customer name" />
    </div>
    <div class="grid grid-cols-2 gap-3">
      <div>
        <label class="app-label">Phone</label>
        <input type="text" id="cust-phone" class="app-input" placeholder="9876543210" />
      </div>
      <div>
        <label class="app-label">Email</label>
        <input type="email" id="cust-email" class="app-input" placeholder="email@example.com" />
      </div>
    </div>
    <div>
      <label class="app-label">Address</label>
      <input type="text" id="cust-address" class="app-input" placeholder="Address" />
    </div>
    <div>
      <label class="app-label">GSTIN</label>
      <input type="text" id="cust-gstin" class="app-input" placeholder="GSTIN (optional)" />
    </div>
    <button type="submit" class="save-btn w-full py-3 mt-3 flex items-center justify-center gap-2">
      <i data-lucide="check" class="w-4 h-4"></i> <span id="cust-btn-label">Add Customer</span>
    </button>
  </form>
</div>

<script src="/Shop/assets/js/app.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => { if (typeof lucide !== 'undefined') lucide.createIcons(); });

function filterCust() {
  const q = document.getElementById('cust-search').value.toLowerCase();
  document.querySelectorAll('.cust-card').forEach(card => {
    card.style.display = !q || card.dataset.search.includes(q) ? '' : 'none';
  });
}

function openCustModal() {
  document.getElementById('cust-edit-id').value = '';
  document.getElementById('cust-form').reset();
  document.getElementById('cust-modal-title').textContent = 'Add Customer';
  document.getElementById('cust-btn-label').textContent = 'Add Customer';
  document.getElementById('cust-overlay').classList.add('open');
  document.getElementById('cust-sheet').classList.add('open');
}

function editCust(c) {
  document.getElementById('cust-edit-id').value = c.id;
  document.getElementById('cust-name').value = c.name;
  document.getElementById('cust-phone').value = c.phone || '';
  document.getElementById('cust-email').value = c.email || '';
  document.getElementById('cust-address').value = c.address || '';
  document.getElementById('cust-gstin').value = c.gstin || '';
  document.getElementById('cust-modal-title').textContent = 'Edit Customer';
  document.getElementById('cust-btn-label').textContent = 'Update Customer';
  document.getElementById('cust-overlay').classList.add('open');
  document.getElementById('cust-sheet').classList.add('open');
}

function closeCustModal() {
  document.getElementById('cust-overlay').classList.remove('open');
  document.getElementById('cust-sheet').classList.remove('open');
}

async function saveCust(e) {
  e.preventDefault();
  const id = document.getElementById('cust-edit-id').value;
  const data = {
    name: document.getElementById('cust-name').value,
    phone: document.getElementById('cust-phone').value,
    email: document.getElementById('cust-email').value,
    address: document.getElementById('cust-address').value,
    gstin: document.getElementById('cust-gstin').value,
  };
  Loader.show(id ? 'Updating...' : 'Adding...');
  let res;
  if (id) res = await API.put(`/Shop/api/customers.php?id=${id}`, data);
  else res = await API.post('/Shop/api/customers.php', data);
  Loader.hide();
  if (res.success) { Toast.show(res.message, 'success'); setTimeout(() => location.reload(), 800); }
  else Toast.show(res.error || 'Error', 'error');
}

async function deleteCust(id) {
  const ok = await confirmAction('Delete this customer?');
  if (!ok) return;
  const res = await API.delete(`/Shop/api/customers.php?id=${id}`);
  if (res.success) { Toast.show('Customer deleted', 'success'); location.reload(); }
  else Toast.show(res.error || 'Error', 'error');
}
</script>
</body>
</html>
