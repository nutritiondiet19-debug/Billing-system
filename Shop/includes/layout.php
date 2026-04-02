<?php
// Shared layout helpers
function getShopSettings(): array {
    static $settings = null;
    if ($settings === null) {
        try {
            require_once dirname(__DIR__) . '/config/db.php';
            $db = getDB();
            $settings = $db->query("SELECT * FROM settings LIMIT 1")->fetch() ?: [];
        } catch (Exception $e) {
            $settings = ['shop_name' => 'Textile Shop'];
        }
    }
    return $settings;
}

function getPageTitle(string $subtitle = ''): string {
    $shop = getShopSettings();
    $name = $shop['shop_name'] ?? 'Textile Shop';
    return $subtitle ? "$subtitle — $name" : $name;
}

function renderHead(string $title = '', string $extra = ''): void {
    $pageTitle = getPageTitle($title);
    echo <<<HTML
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Premium Textile Shop Billing Application">
    <title>{$pageTitle}</title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
      tailwind.config = {
        darkMode: ['attribute', '[data-theme="dark"]'],
        theme: {
          extend: {
            fontFamily: { sans: ['Poppins', 'sans-serif'] },
            colors: {
              primary: { DEFAULT: '#6c63ff', dark: '#5b52e0', light: '#ede9ff' },
              accent:  { DEFAULT: '#f97316' },
            }
          }
        }
      }
    </script>
    <!-- Custom CSS -->
    <link rel="stylesheet" href="/Shop/assets/css/app.css">
    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.js"></script>
    {$extra}
HTML;
}

function renderSidebar(string $activePage = ''): void {
    $shop = getShopSettings();
    $name = htmlspecialchars($shop['shop_name'] ?? 'Textile Shop');
    $links = [
        ['href' => '/Shop/index.php',     'icon' => 'layout-dashboard', 'label' => 'Dashboard'],
        ['href' => '/Shop/billing.php',   'icon' => 'receipt',           'label' => 'New Bill'],
        ['href' => '/Shop/invoices.php',  'icon' => 'file-text',         'label' => 'Invoices'],
        ['href' => '/Shop/taxes.php',     'icon' => 'percent',           'label' => 'Taxes'],
        ['href' => '/Shop/products.php',  'icon' => 'package',           'label' => 'Products'],
        ['href' => '/Shop/customers.php', 'icon' => 'users',             'label' => 'Customers'],
    ];
    $linksHTML = '';
    foreach ($links as $link) {
        $active = stripos($_SERVER['REQUEST_URI'], basename($link['href'])) !== false ? 'active' : '';
        $linksHTML .= <<<LINK
        <a href="{$link['href']}" class="sidebar-link {$active}">
          <i data-lucide="{$link['icon']}" class="w-5 h-5"></i>
          <span>{$link['label']}</span>
        </a>
LINK;
    }
    echo <<<HTML
    <aside class="sidebar" id="sidebar">
      <div class="p-5 border-b" style="border-color:var(--glass-border)">
        <div class="flex items-center gap-3">
          <div class="w-10 h-10 rounded-xl flex items-center justify-center text-white text-lg font-bold"
               style="background:var(--grad-primary)">T</div>
          <div>
            <div class="font-bold text-sm" style="color:var(--text-primary)">{$name}</div>
            <div class="text-xs" style="color:var(--text-muted)">Billing App</div>
          </div>
        </div>
      </div>
      <nav class="flex-1 py-4">{$linksHTML}</nav>
      <div class="p-5 border-t" style="border-color:var(--glass-border)">
        <div class="flex items-center justify-between">
          <span class="text-xs" style="color:var(--text-muted)">Dark Mode</span>
          <button class="dark-toggle" id="dark-toggle-sidebar"></button>
        </div>
      </div>
    </aside>
HTML;
}
