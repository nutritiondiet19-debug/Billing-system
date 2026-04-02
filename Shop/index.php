<?php
require_once 'includes/layout.php';
require_once 'config/db.php';

$db = getDB();

// Fetch stats
$stats = $db->query("SELECT 
    COUNT(*) as total_invoices,
    COALESCE(SUM(grand_total), 0) as total_sales,
    COALESCE(SUM(CASE WHEN DATE(created_at) = CURDATE() THEN grand_total ELSE 0 END), 0) as today_sales,
    COALESCE(SUM(CASE WHEN DATE(created_at) >= DATE_SUB(CURDATE(), INTERVAL 30 DAY) THEN grand_total ELSE 0 END), 0) as monthly_sales
    FROM invoices")->fetch();

$totalCustomers = $db->query("SELECT COUNT(*) FROM customers")->fetchColumn();
$totalProducts  = $db->query("SELECT COUNT(*) FROM products WHERE is_active = 1")->fetchColumn();
$recentInvoices = $db->query("SELECT * FROM invoices ORDER BY created_at DESC LIMIT 8")->fetchAll();
$shop = getShopSettings();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <?php renderHead('Dashboard'); ?>
</head>
<body>

<?php renderSidebar('index'); ?>

<!-- Main Content -->
<div class="main-content" style="margin-left:260px;min-height:100vh;transition:margin 0.4s ease">

  <!-- Header -->
  <header class="app-header px-6 py-4 flex items-center justify-between no-print">
    <div class="flex items-center gap-3">
      <button class="md:hidden neu-btn p-2" onclick="document.getElementById('sidebar').classList.toggle('open')">
        <i data-lucide="menu" class="w-5 h-5"></i>
      </button>
      <div>
        <h1 class="font-bold text-lg" style="color:var(--text-primary)">Dashboard</h1>
        <p class="text-xs" style="color:var(--text-muted)"><?php echo date('l, d F Y'); ?></p>
      </div>
    </div>
    <div class="flex items-center gap-3">
      <button class="dark-toggle" id="dark-toggle-header"></button>
      <a href="billing.php" class="save-btn px-5 py-2 text-sm flex items-center gap-2 no-underline">
        <i data-lucide="plus" class="w-4 h-4"></i> New Bill
      </a>
    </div>
  </header>

  <main class="p-6">

    <!-- Stat Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
      <?php
      $statCards = [
        ['label' => "Today's Sales", 'value' => '₹' . number_format($stats['today_sales'], 2), 'icon' => 'trending-up', 'color' => '#6c63ff', 'bg' => 'rgba(108,99,255,0.12)'],
        ['label' => 'Monthly Sales', 'value' => '₹' . number_format($stats['monthly_sales'], 2), 'icon' => 'bar-chart-2', 'color' => '#10b981', 'bg' => 'rgba(16,185,129,0.12)'],
        ['label' => 'Total Invoices', 'value' => number_format($stats['total_invoices']), 'icon' => 'file-text', 'color' => '#f97316', 'bg' => 'rgba(249,115,22,0.12)'],
        ['label' => 'Customers', 'value' => number_format($totalCustomers), 'icon' => 'users', 'color' => '#a78bfa', 'bg' => 'rgba(167,139,250,0.12)'],
      ];
      foreach ($statCards as $card): ?>
      <div class="stat-card">
        <div class="flex items-center justify-between mb-3">
          <div class="stat-icon" style="background:<?= $card['bg'] ?>;color:<?= $card['color'] ?>">
            <i data-lucide="<?= $card['icon'] ?>" class="w-6 h-6"></i>
          </div>
        </div>
        <div class="font-bold text-xl" style="color:var(--text-primary)"><?= $card['value'] ?></div>
        <div class="text-xs mt-1" style="color:var(--text-muted)"><?= $card['label'] ?></div>
      </div>
      <?php endforeach; ?>
    </div>

    <!-- Quick Actions -->
    <div class="glass-card p-5 mb-6">
      <h2 class="font-bold text-sm mb-4 uppercase tracking-widest" style="color:var(--text-secondary)">Quick Actions</h2>
      <div class="flex flex-wrap gap-3">
        <?php
        $actions = [
          ['href' => 'billing.php',   'icon' => 'plus-circle',  'label' => 'New Bill',       'color' => '#6c63ff'],
          ['href' => 'products.php',  'icon' => 'package',      'label' => 'Add Product',    'color' => '#10b981'],
          ['href' => 'customers.php', 'icon' => 'user-plus',    'label' => 'Add Customer',   'color' => '#f97316'],
          ['href' => 'invoices.php',  'icon' => 'list',         'label' => 'All Invoices',   'color' => '#a78bfa'],
        ];
        foreach ($actions as $a): ?>
        <a href="<?= $a['href'] ?>" class="flex items-center gap-2 px-4 py-2.5 rounded-xl font-medium text-sm transition-all hover:scale-105"
           style="background:<?= $a['color'] ?>18;color:<?= $a['color'] ?>;border:1px solid <?= $a['color'] ?>30;text-decoration:none">
          <i data-lucide="<?= $a['icon'] ?>" class="w-4 h-4"></i><?= $a['label'] ?>
        </a>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- Recent Invoices -->
    <div class="glass-card overflow-hidden">
      <div class="px-5 py-4 border-b flex items-center justify-between" style="border-color:var(--border-solid)">
        <h2 class="font-bold text-sm uppercase tracking-widest" style="color:var(--text-secondary)">Recent Invoices</h2>
        <a href="invoices.php" class="text-xs font-semibold" style="color:var(--primary)">View All →</a>
      </div>
      <?php if (empty($recentInvoices)): ?>
        <div class="p-10 text-center" style="color:var(--text-muted)">
          <i data-lucide="file-text" class="w-12 h-12 mx-auto mb-3 opacity-30"></i>
          <p class="text-sm">No invoices yet. <a href="billing.php" style="color:var(--primary)">Create the first one!</a></p>
        </div>
      <?php else: ?>
      <div class="overflow-x-auto">
        <table class="app-table">
          <thead>
            <tr>
              <th>Invoice No</th>
              <th>Customer</th>
              <th>Date</th>
              <th>Amount</th>
              <th>Status</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($recentInvoices as $inv): ?>
            <tr>
              <td class="font-semibold" style="color:var(--primary)"><?= htmlspecialchars($inv['invoice_no']) ?></td>
              <td><?= htmlspecialchars($inv['customer_name'] ?: 'Walk-in') ?></td>
              <td><?= date('d M Y', strtotime($inv['invoice_date'])) ?></td>
              <td class="font-bold">₹<?= number_format($inv['grand_total'], 2) ?></td>
              <td><span class="badge badge-<?= $inv['status'] === 'paid' ? 'success' : ($inv['status'] === 'unpaid' ? 'danger' : 'warning') ?>"><?= ucfirst($inv['status']) ?></span></td>
              <td>
                <a href="invoice.php?id=<?= $inv['id'] ?>" class="text-xs font-semibold px-3 py-1 rounded-full" style="background:var(--primary-light);color:var(--primary);text-decoration:none">View</a>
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
</script>
</body>
</html>
