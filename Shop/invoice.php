<?php
require_once 'includes/layout.php';
require_once 'config/db.php';

$id = $_GET['id'] ?? null;
if (!$id) { header('Location: index.php'); exit; }

$db = getDB();
$inv = $db->prepare("SELECT i.*, s.shop_name, s.shop_address, s.shop_phone, s.shop_email, s.shop_gst 
                     FROM invoices i, settings s WHERE i.id = :id LIMIT 1");
$inv->execute([':id' => $id]);
$invoice = $inv->fetch();
if (!$invoice) { header('Location: index.php'); exit; }

$items = $db->prepare("SELECT * FROM invoice_items WHERE invoice_id = :id ORDER BY id");
$items->execute([':id' => $id]);
$invoiceItems = $items->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <?php renderHead('Invoice ' . $invoice['invoice_no']); ?>
  <style>
    @media print {
      body { background: white !important; margin: 0; }
      .no-print { display: none !important; }
      .main-content { margin-left: 0 !important; }
      .invoice-container { box-shadow: none !important; border: none !important; max-width: 100% !important; }
    }
    .invoice-container {
      max-width: 800px;
      margin: 0 auto;
      background: var(--surface-solid);
      border-radius: var(--radius-md);
      box-shadow: var(--shadow-lg);
      overflow: hidden;
    }
    .inv-header { background: var(--grad-primary); color: white; padding: 28px 32px; text-align: center; }
    .inv-divider { border-top: 2px dashed var(--border-solid); margin: 0 32px; }
    .inv-table { width: 100%; border-collapse: collapse; font-size: 0.88rem; }
    .inv-table th { background: var(--primary-light); color: var(--primary); font-weight: 600; text-transform: uppercase; font-size: 0.72rem; letter-spacing: 0.5px; padding: 10px 14px; text-align: left; }
    .inv-table td { padding: 10px 14px; border-bottom: 1px solid var(--border-solid); }
    .inv-totals td { padding: 6px 14px; font-size: 0.88rem; }
    .inv-totals .grand td { font-weight: 700; font-size: 1.1rem; color: var(--primary); border-top: 2px solid var(--primary); }
  </style>
</head>
<body>

<?php renderSidebar('invoice'); ?>

<div class="main-content" style="margin-left:260px;min-height:100vh;transition:margin 0.4s ease">

  <!-- Header -->
  <header class="app-header px-5 py-3.5 flex items-center justify-between no-print">
    <div class="flex items-center gap-3">
      <button class="md:hidden neu-btn p-2" onclick="document.getElementById('sidebar').classList.toggle('open')">
        <i data-lucide="menu" class="w-5 h-5"></i>
      </button>
      <a href="invoices.php" class="neu-btn p-2 rounded-xl" style="color:var(--text-primary);text-decoration:none">
        <i data-lucide="arrow-left" class="w-5 h-5"></i>
      </a>
      <div>
        <h1 class="font-bold text-lg" style="color:var(--text-primary)">Invoice <?= htmlspecialchars($invoice['invoice_no']) ?></h1>
        <p class="text-xs" style="color:var(--text-muted)">Generated on <?= date('d M Y, h:i A', strtotime($invoice['created_at'])) ?></p>
      </div>
    </div>
    <div class="flex items-center gap-3">
      <button class="dark-toggle" id="dark-toggle-header"></button>
      <button onclick="window.print()" class="save-btn px-5 py-2 text-sm flex items-center gap-2">
        <i data-lucide="printer" class="w-4 h-4"></i> Print
      </button>
    </div>
  </header>

  <main class="p-4 md:p-6">
    <div class="invoice-container">

      <!-- Shop Header -->
      <div class="inv-header">
        <h1 class="text-2xl font-bold mb-1"><?= htmlspecialchars($invoice['shop_name'] ?? 'Textile Shop') ?></h1>
        <p class="text-sm opacity-80"><?= htmlspecialchars($invoice['shop_address'] ?? '') ?></p>
        <p class="text-xs opacity-70 mt-1">
          <?php if ($invoice['shop_phone']): ?>📞 <?= htmlspecialchars($invoice['shop_phone']) ?> &nbsp;<?php endif; ?>
          <?php if ($invoice['shop_gst']): ?>GSTIN: <?= htmlspecialchars($invoice['shop_gst']) ?><?php endif; ?>
        </p>
      </div>

      <!-- Invoice Meta -->
      <div class="px-8 py-5 grid grid-cols-2 gap-4 text-sm">
        <div>
          <p class="app-label">Invoice No</p>
          <p class="font-bold" style="color:var(--primary)"><?= htmlspecialchars($invoice['invoice_no']) ?></p>
        </div>
        <div class="text-right">
          <p class="app-label">Date</p>
          <p class="font-semibold" style="color:var(--text-primary)"><?= date('d M Y', strtotime($invoice['invoice_date'])) ?></p>
        </div>
        <div>
          <p class="app-label">Customer</p>
          <p class="font-semibold" style="color:var(--text-primary)"><?= htmlspecialchars($invoice['customer_name'] ?: 'Walk-in Customer') ?></p>
          <?php if ($invoice['customer_phone']): ?><p class="text-xs" style="color:var(--text-muted)"><?= htmlspecialchars($invoice['customer_phone']) ?></p><?php endif; ?>
        </div>
        <div class="text-right">
          <p class="app-label">Payment</p>
          <p class="font-semibold" style="color:var(--text-primary)"><?= ucfirst($invoice['payment_mode'] ?? 'Cash') ?></p>
          <span class="badge badge-<?= $invoice['status'] === 'paid' ? 'success' : ($invoice['status'] === 'unpaid' ? 'danger' : 'warning') ?>"><?= ucfirst($invoice['status']) ?></span>
        </div>
      </div>

      <div class="inv-divider"></div>

      <!-- Items Table -->
      <div class="px-8 py-4">
        <table class="inv-table">
          <thead>
            <tr>
              <th>#</th>
              <th>Product</th>
              <th>Qty</th>
              <th>Rate</th>
              <th>Tax</th>
              <th class="text-right">Total</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($invoiceItems as $i => $item): ?>
            <tr>
              <td><?= $i + 1 ?></td>
              <td class="font-medium"><?= htmlspecialchars($item['product_name']) ?></td>
              <td><?= $item['quantity'] ?> <?= $item['unit'] ?></td>
              <td>₹<?= number_format($item['rate'], 2) ?></td>
              <td><?= $item['tax_rate'] > 0 ? $item['tax_name'] . ' (' . $item['tax_rate'] . '%)' : '—' ?></td>
              <td class="text-right font-semibold">₹<?= number_format($item['total'], 2) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <div class="inv-divider"></div>

      <!-- Totals -->
      <div class="px-8 py-4">
        <table class="inv-totals" style="margin-left:auto;width:280px">
          <tr>
            <td style="color:var(--text-secondary)">Subtotal</td>
            <td class="text-right font-semibold">₹<?= number_format($invoice['subtotal'], 2) ?></td>
          </tr>
          <?php if ($invoice['discount_amount'] > 0): ?>
          <tr>
            <td style="color:var(--text-secondary)">Discount (<?= $invoice['discount_type'] === '%' ? $invoice['discount_value'] . '%' : '₹' . number_format($invoice['discount_value'], 2) ?>)</td>
            <td class="text-right font-semibold" style="color:var(--danger)">−₹<?= number_format($invoice['discount_amount'], 2) ?></td>
          </tr>
          <?php endif; ?>
          <?php if ($invoice['tax_total'] > 0): ?>
          <tr>
            <td style="color:var(--text-secondary)">Tax</td>
            <td class="text-right font-semibold">₹<?= number_format($invoice['tax_total'], 2) ?></td>
          </tr>
          <?php endif; ?>
          <tr class="grand">
            <td>Grand Total</td>
            <td class="text-right">₹<?= number_format($invoice['grand_total'], 2) ?></td>
          </tr>
        </table>
      </div>

      <?php if ($invoice['notes']): ?>
      <div class="inv-divider"></div>
      <div class="px-8 py-4">
        <p class="app-label">Notes</p>
        <p class="text-sm" style="color:var(--text-secondary)"><?= htmlspecialchars($invoice['notes']) ?></p>
      </div>
      <?php endif; ?>

      <!-- Footer -->
      <div class="px-8 py-6 text-center" style="border-top:1px solid var(--border-solid)">
        <p class="text-xs" style="color:var(--text-muted)">Thank you for your business!</p>
        <p class="text-xs mt-1" style="color:var(--text-muted)"><?= htmlspecialchars($invoice['shop_name'] ?? '') ?> · <?= htmlspecialchars($invoice['shop_phone'] ?? '') ?></p>
      </div>

    </div>
  </main>
</div>

<script src="/Shop/assets/js/app.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
  if (typeof lucide !== 'undefined') lucide.createIcons();
  // Auto-trigger print if from billing redirect
  if (window.location.search.includes('print=1')) {
    setTimeout(() => window.print(), 600);
  }
});
</script>
</body>
</html>
