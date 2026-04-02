/**
 * app.js — Global Utilities
 * Dark mode, Toast, Loader, API helpers
 */

// ── Dark Mode ────────────────────────────────────────────────
const DarkMode = (() => {
  const key = 'textile_theme';

  function init() {
    const saved = localStorage.getItem(key);
    const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
    const isDark = saved ? saved === 'dark' : prefersDark;
    apply(isDark);
    // Sync all toggles on page
    document.querySelectorAll('.dark-toggle').forEach(t => t.classList.toggle('on', isDark));
  }

  function apply(dark) {
    document.documentElement.setAttribute('data-theme', dark ? 'dark' : 'light');
    localStorage.setItem(key, dark ? 'dark' : 'light');
  }

  function toggle() {
    const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
    apply(!isDark);
    document.querySelectorAll('.dark-toggle').forEach(t => t.classList.toggle('on', !isDark));
  }

  function isDark() {
    return document.documentElement.getAttribute('data-theme') === 'dark';
  }

  return { init, toggle, isDark };
})();

// ── Toast Notifications ──────────────────────────────────────
const Toast = (() => {
  let container = null;

  function getContainer() {
    if (!container) {
      container = document.createElement('div');
      container.className = 'toast-container';
      document.body.appendChild(container);
    }
    return container;
  }

  function show(message, type = 'success', duration = 3500) {
    const icons = {
      success: `<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>`,
      error:   `<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>`,
      warning: `<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>`,
    };
    const colors = { success: '#10b981', error: '#ef4444', warning: '#f59e0b' };

    const toast = document.createElement('div');
    toast.className = `toast ${type}`;
    toast.style.color = colors[type] || colors.success;
    toast.innerHTML = `
      <span style="flex-shrink:0">${icons[type] || icons.success}</span>
      <span style="color: var(--text-primary); flex:1">${message}</span>
      <button onclick="this.parentElement.remove()" style="border:none;background:transparent;cursor:pointer;color:var(--text-muted);font-size:18px;line-height:1;margin-left:8px">×</button>
    `;

    getContainer().appendChild(toast);
    setTimeout(() => {
      toast.classList.add('hiding');
      setTimeout(() => toast.remove(), 300);
    }, duration);
  }

  return { show };
})();

// ── Global Loader ────────────────────────────────────────────
const Loader = (() => {
  let overlay = null;

  function getOverlay() {
    if (!overlay) {
      overlay = document.createElement('div');
      overlay.className = 'loader-overlay';
      overlay.innerHTML = `
        <div style="display:flex;flex-direction:column;align-items:center;gap:16px">
          <div class="loader-ring"></div>
          <span style="color:white;font-family:var(--font-sans);font-size:0.9rem;opacity:0.8" id="loader-text">Saving...</span>
        </div>`;
      document.body.appendChild(overlay);
    }
    return overlay;
  }

  function show(text = 'Saving...') {
    const el = getOverlay();
    const textEl = el.querySelector('#loader-text');
    if (textEl) textEl.textContent = text;
    el.classList.add('active');
  }

  function hide() {
    getOverlay().classList.remove('active');
  }

  return { show, hide };
})();

// ── API Helper ───────────────────────────────────────────────
const API = {
  async get(url) {
    const res = await fetch(url);
    return res.json();
  },
  async post(url, data) {
    const res = await fetch(url, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(data),
    });
    return res.json();
  },
  async put(url, data) {
    const res = await fetch(url, {
      method: 'PUT',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(data),
    });
    return res.json();
  },
  async delete(url) {
    const res = await fetch(url, { method: 'DELETE' });
    return res.json();
  },
};

// ── Number Formatter ─────────────────────────────────────────
function formatCurrency(val) {
  return '₹' + parseFloat(val || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

// ── Debounce ─────────────────────────────────────────────────
function debounce(fn, ms = 300) {
  let timer;
  return (...args) => {
    clearTimeout(timer);
    timer = setTimeout(() => fn(...args), ms);
  };
}

// ── Confirm Dialog ────────────────────────────────────────────
function confirmAction(message = 'Are you sure?') {
  return new Promise(resolve => {
    const modal = document.createElement('div');
    modal.style.cssText = `position:fixed;inset:0;z-index:800;display:flex;align-items:center;justify-content:center;background:rgba(15,14,26,0.6);backdrop-filter:blur(4px)`;
    modal.innerHTML = `
      <div style="background:var(--surface-solid);border-radius:var(--radius-md);padding:28px;max-width:340px;width:90%;box-shadow:var(--shadow-lg);font-family:var(--font-sans)">
        <p style="color:var(--text-primary);font-size:0.95rem;font-weight:500;margin-bottom:20px">${message}</p>
        <div style="display:flex;gap:10px;justify-content:flex-end">
          <button id="c-no"  style="padding:9px 20px;border-radius:var(--radius-full);border:1.5px solid var(--border-solid);background:transparent;color:var(--text-secondary);font-family:var(--font-sans);cursor:pointer;font-weight:500">Cancel</button>
          <button id="c-yes" style="padding:9px 20px;border-radius:var(--radius-full);border:none;background:var(--danger);color:white;font-family:var(--font-sans);cursor:pointer;font-weight:600">Delete</button>
        </div>
      </div>`;
    document.body.appendChild(modal);
    modal.querySelector('#c-yes').onclick = () => { modal.remove(); resolve(true); };
    modal.querySelector('#c-no').onclick  = () => { modal.remove(); resolve(false); };
    modal.onclick = (e) => { if (e.target === modal) { modal.remove(); resolve(false); } };
  });
}

// ── Init on DOM Ready ─────────────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
  DarkMode.init();
  document.querySelectorAll('.dark-toggle').forEach(btn => {
    btn.addEventListener('click', DarkMode.toggle);
  });
  // Active nav links
  const path = window.location.pathname;
  document.querySelectorAll('.sidebar-link').forEach(link => {
    if (link.getAttribute('href') && path.includes(link.getAttribute('href').replace('.php', ''))) {
      link.classList.add('active');
    }
  });
});
