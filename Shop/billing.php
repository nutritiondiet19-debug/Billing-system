<?php require_once 'includes/layout.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <?php renderHead('New Bill'); ?>
</head>
<body>

<?php renderSidebar('billing'); ?>

<!-- Main Content -->
<div class="main-content" style="margin-left:260px;min-height:100vh;transition:margin 0.4s ease;padding-bottom:100px">

  <!-- Sticky Header -->
  <header class="app-header px-5 py-3.5 flex items-center justify-between no-print">
    <div class="flex items-center gap-3">
      <button class="md:hidden neu-btn p-2" onclick="document.getElementById('sidebar').classList.toggle('open')">
        <i data-lucide="menu" class="w-5 h-5"></i>
      </button>
      <a href="index.php" class="neu-btn p-2 rounded-xl" style="color:var(--text-primary);text-decoration:none">
        <i data-lucide="arrow-left" class="w-5 h-5"></i>
      </a>
      <div>
        <h1 class="font-bold text-[1.3rem] text-gradient">Add Items to Sale</h1>
        <p class="text-xs" style="color:var(--text-muted)">Create a new invoice</p>
      </div>
    </div>
    <div class="flex items-center gap-3">
      <button class="dark-toggle" id="dark-toggle-header"></button>
    </div>
  </header>

  <main class="p-4 md:p-6 max-w-3xl mx-auto">

    <!-- ─── Customer Section ─────────────────────── -->
    <div class="glass-card p-4 mb-4">
      <div class="flex items-center gap-2 mb-3">
        <div class="w-8 h-8 rounded-lg flex items-center justify-center" style="background:rgba(108,99,255,0.12);color:var(--primary)">
          <i data-lucide="user" class="w-4 h-4"></i>
        </div>
        <h2 class="font-bold text-sm uppercase tracking-widest" style="color:var(--text-secondary)">Customer</h2>
      </div>
      <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
        <div class="relative">
          <label class="app-label">Customer Name</label>
          <input type="text" id="customer-search" class="app-input" placeholder="Search or Walk-in..." autocomplete="off" />
          <input type="hidden" id="customer-id" value="">
          <span id="customer-name-display" class="hidden">Walk-in Customer</span>
          <span id="customer-phone-display" class="hidden"></span>
          <div class="product-dropdown" id="customer-dropdown" style="display:none"></div>
        </div>
        <div>
          <label class="app-label">Invoice Date</label>
          <input type="date" id="invoice-date" class="app-input" />
        </div>
      </div>
    </div>

    <!-- ─── Items Container ──────────────────────── -->
    <div class="flex items-center justify-between mb-3">
      <div class="flex items-center gap-2">
        <div class="w-8 h-8 rounded-lg flex items-center justify-center" style="background:rgba(249,115,22,0.12);color:var(--accent)">
          <i data-lucide="shopping-bag" class="w-4 h-4"></i>
        </div>
        <h2 class="font-bold text-sm uppercase tracking-widest" style="color:var(--text-secondary)">Items</h2>
      </div>
    </div>

    <div id="items-container" class="space-y-4 mb-4"></div>

    <!-- Add Item Button -->
    <button onclick="addItem()" class="w-full py-3 rounded-2xl border-2 border-dashed flex items-center justify-center gap-2 font-semibold text-sm transition-all hover:scale-[1.01]"
            style="border-color:var(--primary);color:var(--primary);background:var(--primary-light)">
      <i data-lucide="plus-circle" class="w-5 h-5"></i> Add Item
    </button>

    <!-- ─── Discount Section ─────────────────────── -->
    <div class="glass-card p-4 mt-4 mb-4">
      <div class="flex items-center gap-2 mb-3">
        <div class="w-8 h-8 rounded-lg flex items-center justify-center" style="background:rgba(245,158,11,0.12);color:var(--warning)">
          <i data-lucide="percent" class="w-4 h-4"></i>
        </div>
        <h2 class="font-bold text-sm uppercase tracking-widest" style="color:var(--text-secondary)">Discount</h2>
      </div>
      <div class="flex items-center gap-3">
        <div class="disc-toggle">
          <button class="active" data-type="%">%</button>
          <button data-type="₹">₹</button>
        </div>
        <div class="flex-1">
          <input type="number" id="discount-value" class="app-input" placeholder="0" min="0" step="0.01" />
        </div>
      </div>
      <p class="text-xs mt-2 font-medium" id="disc-hint" style="color:var(--success)"></p>
    </div>

    <!-- ─── Payment Mode ─────────────────────────── -->
    <div class="glass-card p-4 mb-4">
      <div class="flex items-center gap-2 mb-3">
        <div class="w-8 h-8 rounded-lg flex items-center justify-center" style="background:rgba(16,185,129,0.12);color:var(--success)">
          <i data-lucide="wallet" class="w-4 h-4"></i>
        </div>
        <h2 class="font-bold text-sm uppercase tracking-widest" style="color:var(--text-secondary)">Payment</h2>
      </div>
      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="app-label">Payment Mode</label>
          <select id="payment-mode" class="app-input app-select">
            <option value="Cash">💵 Cash</option>
            <option value="UPI">📱 UPI</option>
            <option value="Card">💳 Card</option>
            <option value="Credit">📒 Credit</option>
          </select>
        </div>
        <div>
          <label class="app-label">Notes</label>
          <input type="text" id="notes" class="app-input" placeholder="Optional notes..." />
        </div>
      </div>
    </div>

    <!-- ─── Totals Summary ───────────────────────── -->
    <div class="totals-card mb-4">
      <div class="flex items-center gap-2 mb-3">
        <i data-lucide="calculator" class="w-5 h-5 opacity-80"></i>
        <span class="font-bold text-sm uppercase tracking-widest opacity-80">Bill Summary</span>
      </div>
      <div class="total-row">
        <span>Subtotal</span>
        <span id="summary-subtotal" class="font-semibold">₹0.00</span>
      </div>
      <div class="total-row">
        <span>Discount</span>
        <span id="summary-discount" class="font-semibold">−₹0.00</span>
      </div>
      <div class="total-row">
        <span>Tax</span>
        <span id="summary-tax" class="font-semibold">₹0.00</span>
      </div>
      <div class="total-row grand">
        <span>Grand Total</span>
        <span id="summary-grand">₹0.00</span>
      </div>
    </div>

  </main>

  <!-- ─── Floating Summary Bar ───────────────────── -->
  <div class="floating-summary no-print" id="floating-summary">
    <span style="color:var(--text-muted)"><i data-lucide="shopping-cart" class="w-4 h-4 inline-block mr-1" style="vertical-align:-3px"></i> <span id="float-items">0 items</span></span>
    <span style="color:var(--primary);font-weight:700;font-size:1.05rem" id="float-total">₹0.00</span>
  </div>

  <!-- ─── Sticky Save Button ─────────────────────── -->
  <div class="fixed bottom-0 left-0 right-0 p-4 z-50 no-print" style="margin-left:260px">
    <div class="max-w-3xl mx-auto">
      <button id="save-bill-btn" class="save-btn w-full py-4 flex items-center justify-center gap-2 text-base">
        <i data-lucide="save" class="w-5 h-5"></i> Save Bill &amp; Generate Invoice
      </button>
    </div>
  </div>
</div>

<!-- ─── Tax Bottom Sheet Modal ───────────────────── -->
<div class="bottom-sheet-overlay" id="tax-overlay"></div>
<div class="bottom-sheet" id="tax-sheet">
  <div class="sheet-handle"></div>
  <div class="px-5 pb-3 flex items-center justify-between">
    <h3 class="font-bold text-base" style="color:var(--text-primary)">Select Tax</h3>
    <button id="close-tax-sheet" class="neu-btn p-1.5 rounded-full" style="color:var(--text-muted)">
      <i data-lucide="x" class="w-5 h-5"></i>
    </button>
  </div>
  <div id="tax-list"></div>
</div>

<!-- Scripts -->
<script src="/Shop/assets/js/app.js"></script>
<script src="/Shop/assets/js/billing.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => { if (typeof lucide !== 'undefined') lucide.createIcons(); });
// Re-initialize icons when items are added
const origAddItem = addItem;
addItem = function() { origAddItem(); setTimeout(() => lucide.createIcons(), 50); };
</script>
</body>
</html>
