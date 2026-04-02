/**
 * billing.js — Core Billing Logic
 * Real-time calculations, item management, tax modal, save bill
 */

// ── State ─────────────────────────────────────────────────────
let itemCounter   = 0;
let allProducts   = [];
let allTaxes      = [];
let selectedTaxTarget = null; // which item's tax button was clicked
let discountType  = '%';

// ── Init ──────────────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', async () => {
  await loadProducts();
  await loadTaxes();
  addItem(); // start with one item row

  // Invoice date default
  const dateInput = document.getElementById('invoice-date');
  if (dateInput) dateInput.value = new Date().toISOString().split('T')[0];

  // Discount toggle
  document.querySelectorAll('.disc-toggle button').forEach(btn => {
    btn.addEventListener('click', () => {
      discountType = btn.dataset.type;
      document.querySelectorAll('.disc-toggle button').forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
      recalculate();
    });
  });

  // Discount input
  document.getElementById('discount-value')?.addEventListener('input', recalculate);

  // Save button
  document.getElementById('save-bill-btn')?.addEventListener('click', saveBill);

  // Tax modal close
  document.getElementById('tax-overlay')?.addEventListener('click', closeTaxModal);
  document.getElementById('close-tax-sheet')?.addEventListener('click', closeTaxModal);
});

// ── Load Products ─────────────────────────────────────────────
async function loadProducts() {
  try {
    const res = await API.get('/Shop/api/products.php?limit=200');
    if (res.success) allProducts = res.data;
  } catch (e) {
    console.warn('Could not load products', e);
  }
}

// ── Load Taxes ────────────────────────────────────────────────
async function loadTaxes() {
  try {
    const res = await API.get('/Shop/api/taxes.php');
    if (res.success) {
      allTaxes = res.data;
      renderTaxList();
    }
  } catch (e) {
    console.warn('Could not load taxes', e);
  }
}

// ── Add Item Row ──────────────────────────────────────────────
function addItem() {
  itemCounter++;
  const id = `item-${itemCounter}`;

  const card = document.createElement('div');
  card.className = 'item-card mb-4';
  card.id = id;
  card.setAttribute('data-id', itemCounter);
  card.setAttribute('data-tax-id', '');
  card.setAttribute('data-tax-rate', '0');
  card.setAttribute('data-tax-name', 'No Tax');
  card.setAttribute('data-product-id', '');

  card.innerHTML = `
    <!-- Card Header -->
    <div class="flex items-center justify-between mb-3">
      <span class="text-xs font-bold uppercase tracking-widest" style="color:var(--primary);opacity:0.7">Item #${itemCounter}</span>
      <button class="delete-btn" onclick="removeItem('${id}')" title="Remove item">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
          <polyline points="3 6 5 6 21 6"></polyline>
          <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"></path>
          <path d="M10 11v6"></path><path d="M14 11v6"></path>
        </svg>
      </button>
    </div>

    <!-- Product Search -->
    <div class="mb-3 relative">
      <label class="app-label">Product</label>
      <input type="text" class="app-input product-search" placeholder="Search product..." autocomplete="off"
             oninput="searchProducts(this, '${id}')" onfocus="searchProducts(this, '${id}')"
             onblur="setTimeout(() => closeDropdown('${id}'), 200)" />
      <div class="product-dropdown" id="dd-${id}" style="display:none"></div>
    </div>

    <!-- Qty + Unit -->
    <div class="grid grid-cols-2 gap-3 mb-3">
      <div>
        <label class="app-label">Quantity</label>
        <div class="qty-stepper">
          <button type="button" onclick="changeQty('${id}', -1)">−</button>
          <input type="number" class="qty-input" id="qty-${id}" value="1" min="0.01" step="0.01"
                 oninput="recalculate()" />
          <button type="button" onclick="changeQty('${id}', 1)">+</button>
        </div>
      </div>
      <div>
        <label class="app-label">Unit</label>
        <select class="app-input app-select unit-select" id="unit-${id}" onchange="recalculate()">
          <option value="Pcs">Pcs</option>
          <option value="Meter" selected>Meter</option>
          <option value="Kg">Kg</option>
          <option value="Yard">Yard</option>
          <option value="Roll">Roll</option>
        </select>
      </div>
    </div>

    <!-- Rate + Tax -->
    <div class="grid grid-cols-2 gap-3 mb-3">
      <div>
        <label class="app-label">Rate (₹)</label>
        <input type="number" class="app-input rate-input" id="rate-${id}" value="" min="0" step="0.01"
               placeholder="0.00" oninput="recalculate()" />
      </div>
      <div>
        <label class="app-label">Tax</label>
        <button class="app-input text-left tax-btn" id="tax-btn-${id}"
                onclick="openTaxModal('${id}')"
                style="cursor:pointer;display:flex;align-items:center;justify-content:space-between">
          <span id="tax-label-${id}">No Tax</span>
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <polyline points="6 9 12 15 18 9"></polyline>
          </svg>
        </button>
      </div>
    </div>

    <!-- Item Total -->
    <div class="flex justify-end items-center gap-2 pt-2 border-t" style="border-color:var(--border-solid)">
      <span class="text-xs" style="color:var(--text-muted)">Item Total:</span>
      <span class="font-bold text-base" style="color:var(--primary)" id="item-total-${id}">₹0.00</span>
    </div>
  `;

  document.getElementById('items-container').appendChild(card);
  card.querySelector('.product-search')?.focus();
  recalculate();
  updateFloatingSummary();
}

// ── Remove Item ───────────────────────────────────────────────
function removeItem(id) {
  const card = document.getElementById(id);
  if (!card) return;
  const container = document.getElementById('items-container');
  if (container.children.length <= 1) {
    Toast.show('At least one item is required', 'warning');
    return;
  }
  card.classList.add('removing');
  setTimeout(() => { card.remove(); recalculate(); }, 300);
}

// ── Qty Stepper ───────────────────────────────────────────────
function changeQty(id, delta) {
  const input = document.getElementById(`qty-${id}`);
  if (!input) return;
  let val = parseFloat(input.value) || 0;
  val = Math.max(0.01, val + delta);
  input.value = parseFloat(val.toFixed(2));
  // pulse animation
  input.style.transform = 'scale(1.2)';
  setTimeout(() => { input.style.transform = 'scale(1)'; input.style.transition = 'transform 0.15s ease'; }, 150);
  recalculate();
}

// ── Product Search ────────────────────────────────────────────
function searchProducts(inputEl, cardId) {
  const query = inputEl.value.toLowerCase().trim();
  const dd = document.getElementById(`dd-${cardId}`);
  const card = document.getElementById(cardId);
  if (card) card.setAttribute('data-product-id', ''); // Clear ID on manual typing

  if (!dd) return;

  const filtered = query
    ? allProducts.filter(p => p.name.toLowerCase().includes(query) || (p.category || '').toLowerCase().includes(query))
    : allProducts.slice(0, 20);

  if (!filtered.length) { dd.style.display = 'none'; return; }

  dd.innerHTML = filtered.map(p => `
    <div class="product-option" onmousedown="selectProduct('${cardId}', ${JSON.stringify(p).replace(/"/g, '&quot;')})">
      <div class="product-option-name">${p.name}</div>
      <div class="product-option-meta">${p.category || '—'} · ${p.unit} · ₹${parseFloat(p.rate).toFixed(2)}</div>
    </div>`).join('');
  dd.style.display = 'block';
}

function selectProduct(cardId, product) {
  const card = document.getElementById(cardId);
  if (!card) return;

  card.querySelector('.product-search').value = product.name;
  card.setAttribute('data-product-id', product.id);

  document.getElementById(`rate-${cardId}`).value = parseFloat(product.rate).toFixed(2);
  document.getElementById(`unit-${cardId}`).value = product.unit || 'Meter';

  // Set tax if product has one
  if (product.tax_id && product.tax_name) {
    card.setAttribute('data-tax-id', product.tax_id);
    card.setAttribute('data-tax-rate', product.tax_rate || 0);
    card.setAttribute('data-tax-name', `${product.tax_name} (${product.tax_rate}%)`);
    const taxLabel = document.getElementById(`tax-label-${cardId}`);
    if (taxLabel) taxLabel.textContent = `${product.tax_name} (${product.tax_rate}%)`;
  }

  closeDropdown(cardId);
  recalculate();
}

function closeDropdown(cardId) {
  const dd = document.getElementById(`dd-${cardId}`);
  if (dd) dd.style.display = 'none';
}

// ── Tax Modal ─────────────────────────────────────────────────
function openTaxModal(cardId) {
  selectedTaxTarget = cardId;
  document.getElementById('tax-overlay').classList.add('open');
  document.getElementById('tax-sheet').classList.add('open');
  // Highlight current selection
  const currentTaxId = document.getElementById(cardId)?.getAttribute('data-tax-id');
  document.querySelectorAll('.tax-item').forEach(item => {
    item.classList.toggle('selected', item.dataset.taxId === currentTaxId);
  });
}

function closeTaxModal() {
  document.getElementById('tax-overlay').classList.remove('open');
  document.getElementById('tax-sheet').classList.remove('open');
  selectedTaxTarget = null;
}

function selectTax(taxId, taxName, taxRate) {
  if (!selectedTaxTarget) return;
  const card = document.getElementById(selectedTaxTarget);
  if (!card) return;

  card.setAttribute('data-tax-id', taxId);
  card.setAttribute('data-tax-rate', taxRate);
  card.setAttribute('data-tax-name', taxRate > 0 ? `${taxName} (${taxRate}%)` : taxName);

  const taxLabel = document.getElementById(`tax-label-${selectedTaxTarget}`);
  if (taxLabel) taxLabel.textContent = taxRate > 0 ? `${taxName} (${taxRate}%)` : taxName;

  closeTaxModal();
  recalculate();

  // Visual ripple feedback
  const btn = document.getElementById(`tax-btn-${selectedTaxTarget}`);
  if (btn) { btn.style.borderColor = 'var(--primary)'; setTimeout(() => btn.style.borderColor = '', 800); }
}

function renderTaxList() {
  const container = document.getElementById('tax-list');
  if (!container) return;

  // Group by type
  const groups = { NONE: [], GST: [], IGST: [] };
  allTaxes.forEach(t => (groups[t.type] || []).push(t));

  let html = '';
  if (groups.NONE.length) {
    groups.NONE.forEach(t => {
      html += taxItemHTML(t);
    });
  }
  ['GST', 'IGST'].forEach(type => {
    if (groups[type].length) {
      html += `<div class="px-5 py-2 text-xs font-bold uppercase tracking-widest" style="color:var(--primary);background:var(--primary-light)">${type}</div>`;
      groups[type].forEach(t => { html += taxItemHTML(t); });
    }
  });
  container.innerHTML = html;
}

function taxItemHTML(t) {
  return `<div class="tax-item" data-tax-id="${t.id}"
    onclick="selectTax('${t.id}', '${t.name}', ${t.rate})">
    <span class="font-medium" style="color:var(--text-primary)">${t.name}</span>
    <span class="badge badge-primary">${t.rate > 0 ? t.rate + '%' : 'None'}</span>
  </div>`;
}

// ── Recalculate ───────────────────────────────────────────────
function recalculate() {
  let subtotal    = 0;
  let totalTax    = 0;

  document.querySelectorAll('.item-card').forEach(card => {
    const id       = card.id;
    const qty      = parseFloat(document.getElementById(`qty-${id}`)?.value) || 0;
    const rate     = parseFloat(document.getElementById(`rate-${id}`)?.value) || 0;
    const taxRate  = parseFloat(card.getAttribute('data-tax-rate')) || 0;
    const lineBase = qty * rate;
    const lineTax  = lineBase * (taxRate / 100);
    const lineTotal= lineBase + lineTax;

    const totalEl  = document.getElementById(`item-total-${id}`);
    if (totalEl) totalEl.textContent = formatCurrency(lineTotal);

    subtotal += lineBase;
    totalTax += lineTax;
  });

  // Discount
  const discVal  = parseFloat(document.getElementById('discount-value')?.value) || 0;
  let discAmt    = 0;
  if (discountType === '%') {
    discAmt = subtotal * (discVal / 100);
  } else {
    discAmt = Math.min(discVal, subtotal);
  }

  const grandTotal = Math.max(0, subtotal + totalTax - discAmt);

  // Update DOM
  setText('summary-subtotal',   formatCurrency(subtotal));
  setText('summary-discount',  `−${formatCurrency(discAmt)}`);
  setText('summary-tax',        formatCurrency(totalTax));
  setText('summary-grand',      formatCurrency(grandTotal));
  setText('float-items',        document.querySelectorAll('.item-card').length + ' items');
  setText('float-total',        formatCurrency(grandTotal));

  // Show discount calc hint
  const discHint = document.getElementById('disc-hint');
  if (discHint) {
    discHint.textContent = discAmt > 0 ? `Discount applied: −${formatCurrency(discAmt)}` : '';
  }

  updateFloatingSummary();
}

function setText(id, val) {
  const el = document.getElementById(id);
  if (el) el.textContent = val;
}

function updateFloatingSummary() {
  const bar = document.getElementById('floating-summary');
  if (!bar) return;
  const hasItems = document.querySelectorAll('.item-card').length > 0;
  bar.classList.toggle('visible', hasItems);
}

// ── Save Bill ─────────────────────────────────────────────────
async function saveBill() {
  const items = [];
  let valid = true;

  document.querySelectorAll('.item-card').forEach(card => {
    const id       = card.id;
    const name     = card.querySelector('.product-search')?.value?.trim();
    const qty      = parseFloat(document.getElementById(`qty-${id}`)?.value);
    const unit     = document.getElementById(`unit-${id}`)?.value;
    const rate     = parseFloat(document.getElementById(`rate-${id}`)?.value);
    const taxId    = card.getAttribute('data-tax-id') || null;
    const taxName  = card.getAttribute('data-tax-name') || 'No Tax';
    const taxRate  = parseFloat(card.getAttribute('data-tax-rate')) || 0;
    const taxAmt   = (qty * rate) * (taxRate / 100);
    const total    = (qty * rate) + taxAmt;
    const productId = card.getAttribute('data-product-id') || null;

    if (!name) { Toast.show('Please enter product name for all items', 'error'); valid = false; return; }
    if (!qty || qty <= 0) { Toast.show('Quantity must be > 0 for all items', 'error'); valid = false; return; }
    if (!rate || rate <= 0) { Toast.show('Rate must be > 0 for all items', 'error'); valid = false; return; }

    items.push({ product_id: productId, product_name: name, quantity: qty, unit, rate, tax_id: taxId, tax_name: taxName, tax_rate: taxRate, tax_amount: taxAmt, total });
  });

  if (!valid || !items.length) return;

  // Build payload
  const discVal = parseFloat(document.getElementById('discount-value')?.value) || 0;
  const subtotal = items.reduce((s, i) => s + (i.quantity * i.rate), 0);
  const discAmt  = discountType === '%' ? subtotal * (discVal / 100) : Math.min(discVal, subtotal);
  const taxTotal = items.reduce((s, i) => s + i.tax_amount, 0);
  const grandTotal = Math.max(0, subtotal + taxTotal - discAmt);

  const payload = {
    customer_id:     document.getElementById('customer-id')?.value || null,
    customer_name:   document.getElementById('customer-search')?.value?.trim() || 'Walk-in Customer',
    customer_phone:  document.getElementById('customer-phone-display')?.textContent || '',
    invoice_date:    document.getElementById('invoice-date')?.value || new Date().toISOString().split('T')[0],
    subtotal, discount_type: discountType, discount_value: discVal, discount_amount: discAmt,
    tax_total: taxTotal, grand_total: grandTotal,
    notes:          document.getElementById('notes')?.value || '',
    payment_mode:   document.getElementById('payment-mode')?.value || 'Cash',
    status:         'paid',
    items,
  };

  Loader.show('Saving bill...');
  try {
    const res = await API.post('/Shop/api/billing.php', payload);
    Loader.hide();
    if (res.success) {
      Toast.show(`✓ Bill Saved! Invoice ${res.invoice_no}`, 'success', 4000);
      setTimeout(() => { window.location.href = `invoice.php?id=${res.invoice_id}`; }, 1500);
    } else {
      Toast.show(res.error || 'Failed to save bill', 'error');
    }
  } catch (e) {
    Loader.hide();
    Toast.show('Network error. Please try again.', 'error');
    console.error(e);
  }
}

// ── Customer Search ───────────────────────────────────────────
const customerInput = document.getElementById('customer-search');
let allCustomers = [];

async function initCustomerSearch() {
  const res = await API.get('/Shop/api/customers.php?limit=100');
  if (res.success) allCustomers = res.data;
}

function searchCustomers(inputEl) {
  const query = inputEl.value.toLowerCase().trim();
  const dd = document.getElementById('customer-dropdown');
  if (!dd) return;

  const filtered = query
    ? allCustomers.filter(c => c.name.toLowerCase().includes(query) || (c.phone || '').includes(query))
    : allCustomers.slice(0, 10);

  if (!filtered.length) { dd.style.display = 'none'; return; }
  dd.innerHTML = filtered.map(c => `
    <div class="product-option" onmousedown="selectCustomer(${JSON.stringify(c).replace(/"/g, '&quot;')})">
      <div class="product-option-name">${c.name}</div>
      <div class="product-option-meta">${c.phone || 'No phone'}</div>
    </div>`).join('');
  dd.style.display = 'block';
}

function selectCustomer(customer) {
  const input = document.getElementById('customer-search');
  if (input) input.value = customer.name;
  const idField = document.getElementById('customer-id');
  if (idField) idField.value = customer.id;
  const nameDisplay = document.getElementById('customer-name-display');
  if (nameDisplay) nameDisplay.textContent = customer.name;
  const phoneDisplay = document.getElementById('customer-phone-display');
  if (phoneDisplay) phoneDisplay.textContent = customer.phone || '';
  const dd = document.getElementById('customer-dropdown');
  if (dd) dd.style.display = 'none';
}

document.addEventListener('DOMContentLoaded', () => {
  initCustomerSearch();
  document.getElementById('customer-search')?.addEventListener('input', function () { searchCustomers(this); });
  document.getElementById('customer-search')?.addEventListener('focus', function () { searchCustomers(this); });
  document.getElementById('customer-search')?.addEventListener('blur', () => {
    setTimeout(() => { const dd = document.getElementById('customer-dropdown'); if (dd) dd.style.display = 'none'; }, 200);
  });
});
