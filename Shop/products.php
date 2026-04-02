<?php
require_once 'includes/layout.php';
require_once 'config/db.php';

$db = getDB();
$products = $db->query("SELECT p.*, t.name as tax_name, t.rate as tax_rate 
                        FROM products p LEFT JOIN taxes t ON p.tax_id = t.id 
                        WHERE p.is_active = 1 ORDER BY p.name")->fetchAll();
$taxes = $db->query("SELECT * FROM taxes WHERE is_active = 1 ORDER BY type, rate")->fetchAll();
$categories = $db->query("SELECT DISTINCT category FROM products WHERE is_active = 1 AND category != '' ORDER BY category")->fetchAll(PDO::FETCH_COLUMN);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <?php renderHead('Products'); ?>
</head>
<body>

<?php renderSidebar('products'); ?>

<div class="main-content" style="margin-left:260px;min-height:100vh;transition:margin 0.4s ease">

  <header class="app-header px-5 py-3.5 flex items-center justify-between no-print">
    <div class="flex items-center gap-3">
      <button class="md:hidden neu-btn p-2" onclick="document.getElementById('sidebar').classList.toggle('open')">
        <i data-lucide="menu" class="w-5 h-5"></i>
      </button>
      <div>
        <h1 class="font-bold text-lg" style="color:var(--text-primary)">Products</h1>
        <p class="text-xs" style="color:var(--text-muted)"><?= count($products) ?> products</p>
      </div>
    </div>
    <div class="flex items-center gap-3">
      <button class="dark-toggle"></button>
      <button onclick="openProductModal()" class="save-btn px-5 py-2 text-sm flex items-center gap-2">
        <i data-lucide="plus" class="w-4 h-4"></i> Add Product
      </button>
    </div>
  </header>

  <main class="p-4 md:p-6">

    <!-- Search & Filter -->
    <div class="glass-card p-4 mb-4">
      <div class="flex items-center gap-3">
        <div class="flex-1 relative">
          <i data-lucide="search" class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2" style="color:var(--text-muted)"></i>
          <input type="text" id="prod-search" class="app-input" style="padding-left:36px" placeholder="Search products..." oninput="filterProducts()" />
        </div>
        <select id="prod-cat" class="app-input app-select" style="width:160px" onchange="filterProducts()">
          <option value="">All Categories</option>
          <?php foreach ($categories as $cat): ?>
          <option value="<?= strtolower($cat) ?>"><?= htmlspecialchars($cat) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>

    <!-- Products Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4" id="products-grid">
      <?php foreach ($products as $p): ?>
      <div class="glass-card p-4 prod-card" data-search="<?= strtolower($p['name'] . ' ' . $p['category'] . ' ' . $p['sku']) ?>" data-cat="<?= strtolower($p['category']) ?>">
        <div class="flex items-start justify-between mb-3">
          <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl flex items-center justify-center text-lg font-bold"
                 style="background:var(--grad-primary);color:white"><?= strtoupper(substr($p['name'], 0, 1)) ?></div>
            <div>
              <div class="font-semibold" style="color:var(--text-primary)"><?= htmlspecialchars($p['name']) ?></div>
              <div class="text-xs" style="color:var(--text-muted)"><?= htmlspecialchars($p['category'] ?: '—') ?> · <?= $p['unit'] ?></div>
            </div>
          </div>
          <div class="flex items-center gap-1">
            <button onclick='editProduct(<?= json_encode($p) ?>)' class="neu-btn p-1.5 rounded-lg" title="Edit">
              <i data-lucide="pencil" class="w-3.5 h-3.5" style="color:var(--primary)"></i>
            </button>
            <button onclick="deleteProduct(<?= $p['id'] ?>)" class="delete-btn" style="width:28px;height:28px" title="Delete">
              <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
            </button>
          </div>
        </div>
        <div class="flex items-center justify-between text-sm">
          <span class="font-bold text-lg" style="color:var(--primary)">₹<?= number_format($p['rate'], 2) ?></span>
          <span class="badge badge-primary"><?= $p['tax_name'] ? $p['tax_name'] . ' (' . $p['tax_rate'] . '%)' : 'No Tax' ?></span>
        </div>
        <div class="flex items-center justify-between mt-2 text-xs" style="color:var(--text-muted)">
          <span>Stock: <?= $p['stock'] ?> <?= $p['unit'] ?></span>
          <?php if ($p['sku']): ?><span>SKU: <?= htmlspecialchars($p['sku']) ?></span><?php endif; ?>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php if (empty($products)): ?>
    <div class="glass-card p-10 text-center" style="color:var(--text-muted)">
      <i data-lucide="package" class="w-12 h-12 mx-auto mb-3 opacity-30"></i>
      <p>No products yet. Add your first product!</p>
    </div>
    <?php endif; ?>

  </main>
</div>

<!-- Product Modal -->
<div class="bottom-sheet-overlay" id="prod-overlay" onclick="closeProductModal()"></div>
<div class="bottom-sheet" id="prod-sheet" style="max-width:540px">
  <div class="sheet-handle"></div>
  <div class="px-5 pb-3 flex items-center justify-between">
    <h3 class="font-bold text-base" id="prod-modal-title" style="color:var(--text-primary)">Add Product</h3>
    <button onclick="closeProductModal()" class="neu-btn p-1.5 rounded-full" style="color:var(--text-muted)">
      <i data-lucide="x" class="w-5 h-5"></i>
    </button>
  </div>
  <form id="prod-form" class="px-5 pb-5 space-y-3" onsubmit="saveProduct(event)">
    <input type="hidden" id="prod-edit-id" value="">
    <div class="grid grid-cols-2 gap-3">
      <div class="col-span-2">
        <label class="app-label">Product Name *</label>
        <input type="text" id="prod-name" class="app-input" required placeholder="e.g. Cotton Fabric" />
      </div>
      <div>
        <label class="app-label">Category</label>
        <input type="text" id="prod-category" class="app-input" placeholder="e.g. Cotton" />
      </div>
      <div>
        <label class="app-label">SKU</label>
        <input type="text" id="prod-sku" class="app-input" placeholder="e.g. CTN-001" />
      </div>
      <div>
        <label class="app-label">Unit</label>
        <select id="prod-unit" class="app-input app-select">
          <option>Meter</option><option>Pcs</option><option>Kg</option><option>Yard</option><option>Roll</option>
        </select>
      </div>
      <div>
        <label class="app-label">Rate (₹)</label>
        <input type="number" id="prod-rate" class="app-input" min="0" step="0.01" required placeholder="0.00" />
      </div>
      <div>
        <label class="app-label">Stock</label>
        <input type="number" id="prod-stock" class="app-input" min="0" step="0.01" placeholder="0" />
      </div>
      <div>
        <label class="app-label">Tax</label>
        <select id="prod-tax" class="app-input app-select">
          <option value="">No Tax</option>
          <?php foreach ($taxes as $t): ?>
          <option value="<?= $t['id'] ?>"><?= htmlspecialchars($t['name']) ?> (<?= $t['rate'] ?>%)</option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
    <button type="submit" class="save-btn w-full py-3 mt-3 flex items-center justify-center gap-2">
      <i data-lucide="check" class="w-4 h-4"></i> <span id="prod-btn-label">Add Product</span>
    </button>
  </form>
</div>

<script src="/Shop/assets/js/app.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => { if (typeof lucide !== 'undefined') lucide.createIcons(); });

function filterProducts() {
  const q = document.getElementById('prod-search').value.toLowerCase();
  const c = document.getElementById('prod-cat').value;
  document.querySelectorAll('.prod-card').forEach(card => {
    const ms = !q || card.dataset.search.includes(q);
    const mc = !c || card.dataset.cat === c;
    card.style.display = ms && mc ? '' : 'none';
  });
}

function openProductModal() {
  document.getElementById('prod-edit-id').value = '';
  document.getElementById('prod-form').reset();
  document.getElementById('prod-modal-title').textContent = 'Add Product';
  document.getElementById('prod-btn-label').textContent = 'Add Product';
  document.getElementById('prod-overlay').classList.add('open');
  document.getElementById('prod-sheet').classList.add('open');
}

function editProduct(p) {
  document.getElementById('prod-edit-id').value = p.id;
  document.getElementById('prod-name').value = p.name;
  document.getElementById('prod-category').value = p.category || '';
  document.getElementById('prod-sku').value = p.sku || '';
  document.getElementById('prod-unit').value = p.unit;
  document.getElementById('prod-rate').value = p.rate;
  document.getElementById('prod-stock').value = p.stock;
  document.getElementById('prod-tax').value = p.tax_id || '';
  document.getElementById('prod-modal-title').textContent = 'Edit Product';
  document.getElementById('prod-btn-label').textContent = 'Update Product';
  document.getElementById('prod-overlay').classList.add('open');
  document.getElementById('prod-sheet').classList.add('open');
}

function closeProductModal() {
  document.getElementById('prod-overlay').classList.remove('open');
  document.getElementById('prod-sheet').classList.remove('open');
}

async function saveProduct(e) {
  e.preventDefault();
  const id = document.getElementById('prod-edit-id').value;
  const data = {
    name: document.getElementById('prod-name').value,
    category: document.getElementById('prod-category').value,
    sku: document.getElementById('prod-sku').value,
    unit: document.getElementById('prod-unit').value,
    rate: document.getElementById('prod-rate').value,
    stock: document.getElementById('prod-stock').value,
    tax_id: document.getElementById('prod-tax').value || null,
  };
  Loader.show(id ? 'Updating...' : 'Adding...');
  let res;
  if (id) res = await API.put(`/Shop/api/products.php?id=${id}`, data);
  else res = await API.post('/Shop/api/products.php', data);
  Loader.hide();
  if (res.success) { Toast.show(res.message, 'success'); setTimeout(() => location.reload(), 800); }
  else Toast.show(res.error || 'Error', 'error');
}

async function deleteProduct(id) {
  const ok = await confirmAction('Delete this product?');
  if (!ok) return;
  const res = await API.delete(`/Shop/api/products.php?id=${id}`);
  if (res.success) { Toast.show('Product deleted', 'success'); location.reload(); }
  else Toast.show(res.error || 'Error', 'error');
}
</script>
</body>
</html>
