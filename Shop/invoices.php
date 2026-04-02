<?php
require_once 'includes/layout.php';
require_once 'config/db.php';

$db = getDB();
$invoices = $db->query("SELECT * FROM invoices ORDER BY created_at DESC LIMIT 50")->fetchAll();
$stats = $db->query("SELECT COUNT(*) as total, COALESCE(SUM(grand_total),0) as revenue FROM invoices")->fetch();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <?php renderHead('Invoices'); ?>
</head>
<body>

<?php renderSidebar('invoices'); ?>

<div class="main-content" style="margin-left:260px;min-height:100vh;transition:margin 0.4s ease">

  <header class="app-header px-5 py-3.5 flex items-center justify-between no-print">
    <div class="flex items-center gap-3">
      <button class="md:hidden neu-btn p-2" onclick="document.getElementById('sidebar').classList.toggle('open')">
        <i data-lucide="menu" class="w-5 h-5"></i>
      </button>
      <div>
        <h1 class="font-bold text-lg" style="color:var(--text-primary)">Invoices</h1>
        <p class="text-xs" style="color:var(--text-muted)"><?= $stats['total'] ?> invoices · ₹<?= number_format($stats['revenue'], 2) ?> total revenue</p>
      </div>
    </div>
    <div class="flex items-center gap-3">
      <button class="dark-toggle"></button>
      <a href="billing.php" class="save-btn px-5 py-2 text-sm flex items-center gap-2 no-underline" style="text-decoration:none">
        <i data-lucide="plus" class="w-4 h-4"></i> New Bill
      </a>
    </div>
  </header>

  <main class="p-4 md:p-6">

    <!-- Search -->
    <div class="glass-card p-4 mb-4">
      <div class="flex items-center gap-3">
        <div class="flex-1 relative">
          <i data-lucide="search" class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2" style="color:var(--text-muted)"></i>
          <input type="text" id="inv-search" class="app-input" style="padding-left:36px" placeholder="Search invoices..." oninput="filterInvoices()" />
        </div>
        <select id="inv-status" class="app-input app-select" style="width:140px" onchange="filterInvoices()">
          <option value="">All Status</option>
          <option value="paid">Paid</option>
          <option value="unpaid">Unpaid</option>
          <option value="partial">Partial</option>
        </select>
      </div>
    </div>

    <!-- Invoices Table -->
    <div class="glass-card overflow-hidden">
      <?php if (empty($invoices)): ?>
        <div class="p-10 text-center" style="color:var(--text-muted)">
          <i data-lucide="file-text" class="w-12 h-12 mx-auto mb-3 opacity-30"></i>
          <p>No invoices found.</p>
        </div>
      <?php else: ?>
      <div class="overflow-x-auto">
        <table class="app-table" id="inv-table">
          <thead>
            <tr>
              <th>Invoice</th>
              <th>Customer</th>
              <th>Date</th>
              <th>Amount</th>
              <th>Status</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($invoices as $inv): ?>
            <tr class="inv-row" data-search="<?= strtolower($inv['invoice_no'] . ' ' . $inv['customer_name']) ?>" data-status="<?= $inv['status'] ?>">
              <td class="font-bold" style="color:var(--primary)"><?= htmlspecialchars($inv['invoice_no']) ?></td>
              <td><?= htmlspecialchars($inv['customer_name'] ?: 'Walk-in') ?></td>
              <td><?= date('d M Y', strtotime($inv['invoice_date'])) ?></td>
              <td class="font-bold">₹<?= number_format($inv['grand_total'], 2) ?></td>
              <td><span class="badge badge-<?= $inv['status'] === 'paid' ? 'success' : ($inv['status'] === 'unpaid' ? 'danger' : 'warning') ?>"><?= ucfirst($inv['status']) ?></span></td>
              <td>
                <div class="flex items-center gap-2">
                  <a href="invoice.php?id=<?= $inv['id'] ?>" class="badge badge-primary" style="text-decoration:none;cursor:pointer">View</a>
                  <button onclick="deleteInvoice(<?= $inv['id'] ?>)" class="badge badge-danger" style="cursor:pointer;border:none">Delete</button>
                </div>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php endif; ?>
    </div>

  </main>
</div>

<script src="/Shop/assets/js/app.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => { if (typeof lucide !== 'undefined') lucide.createIcons(); });

function filterInvoices() {
  const q = document.getElementById('inv-search').value.toLowerCase();
  const s = document.getElementById('inv-status').value;
  document.querySelectorAll('.inv-row').forEach(row => {
    const matchSearch = !q || row.dataset.search.includes(q);
    const matchStatus = !s || row.dataset.status === s;
    row.style.display = matchSearch && matchStatus ? '' : 'none';
  });
}

async function deleteInvoice(id) {
  const ok = await confirmAction('Delete this invoice?');
  if (!ok) return;
  const res = await API.delete(`/Shop/api/invoices.php?id=${id}`);
  if (res.success) { Toast.show('Invoice deleted', 'success'); location.reload(); }
  else Toast.show(res.error || 'Error', 'error');
}
</script>
</body>
</html>
