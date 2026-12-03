<?php
// Dynamic Header Fallbacks
$pageTitle = $pageTitle ?? 'Dashboard';
$role = $userRole ?? $_SESSION['role'] ?? 'customer';
$userName = $displayName ?? $_SESSION['user_name'] ?? 'User';
$userInitials = $initials ?? strtoupper(substr($userName, 0, 2));
$hasNotifications = isset($new_inquiry) && $new_inquiry > 0;

// Role-scoped lookup + shortcuts for the command palette (Ctrl/Cmd+K).
if ($role === 'admin') {
    $searchUrl   = '/src/views/admin/customers.php?search=';
    $searchScope = 'accounts and tickets';
    $quickLinks  = [
        ['label' => 'Dashboard',        'href' => '/src/views/admin/dashboard.php',             'icon' => 'fa-gauge-high',      'hint' => 'Admin overview'],
        ['label' => 'Customer accounts','href' => '/src/views/admin/customers.php',             'icon' => 'fa-users',           'hint' => 'Accounts and portal access'],
        ['label' => 'Tickets',          'href' => '/src/views/admin/tickets.php',               'icon' => 'fa-ticket',          'hint' => 'Support and onboarding'],
        ['label' => 'Analytics',        'href' => '/src/views/admin/descriptive_analytics.php', 'icon' => 'fa-chart-line',      'hint' => 'Performance reports'],
    ];
} elseif ($role === 'super_admin') {
    $searchUrl   = '/src/views/super_admin/customer.php?search=';
    $searchScope = 'accounts';
    $quickLinks  = [
        ['label' => 'Dashboard',       'href' => '/src/views/super_admin/dashboard.php',   'icon' => 'fa-gauge-high',   'hint' => 'System overview'],
        ['label' => 'Customer accounts','href' => '/src/views/super_admin/customer.php',   'icon' => 'fa-users',        'hint' => 'Accounts and access'],
        ['label' => 'Restrictions',    'href' => '/src/views/super_admin/restriction.php', 'icon' => 'fa-shield-halved','hint' => 'Access controls'],
        ['label' => 'Audit logs',      'href' => '/src/views/super_admin/audit_logs.php',  'icon' => 'fa-clipboard-list','hint' => 'Security trail'],
    ];
} else {
    $searchUrl   = '/src/views/sales_agent/my_leads.php?search=';
    $searchScope = 'leads, quotes and codes';
    $quickLinks  = [
        ['label' => 'Sales dashboard', 'href' => '/src/views/sales_agent/dashboard.php',     'icon' => 'fa-gauge-high',      'hint' => 'Pipeline and KPIs'],
        ['label' => 'My leads',        'href' => '/src/views/sales_agent/my_leads.php',      'icon' => 'fa-address-book',    'hint' => 'Inquiries and follow-ups'],
        ['label' => 'SLA contracts',   'href' => '/src/views/sales_agent/sla_contracts.php', 'icon' => 'fa-file-contract',   'hint' => 'Contract lookup'],
        ['label' => 'SLA templates',   'href' => '/src/views/sales_agent/sla_templates.php', 'icon' => 'fa-file-shield',     'hint' => 'Reusable terms'],
    ];
}
?>

<!-- TOP NAVIGATION HEADER -->
<header class="sticky top-0 z-20 mb-6 flex w-full items-center justify-between gap-4 border-b border-[var(--color-border)] bg-[var(--color-surface)] px-4 py-3 shadow-sm sm:px-6">
  <div class="flex min-w-0 items-center gap-3">
    <!-- Mobile Sidebar Toggle -->
    <button
      type="button"
      onclick="toggleSidebar()"
      class="fs-icon-btn shrink-0 md:hidden"
      aria-label="Toggle sidebar"
    >
      <i class="fa-solid fa-bars text-sm" aria-hidden="true"></i>
    </button>

    <div class="min-w-0">
      <h1 class="truncate text-sm font-semibold text-[var(--color-text)]">
        <?= htmlspecialchars($pageTitle) ?>
      </h1>
      <p class="hidden truncate text-[11px] text-[var(--color-text-muted)] sm:block">
        <?= htmlspecialchars(ucfirst(str_replace('_', ' ', (string) $role))) ?> workspace
      </p>
    </div>
  </div>

  <div class="flex shrink-0 items-center gap-2">
    <!-- GLOBAL LOOKUP (Ctrl/Cmd+K) -->
    <button
      type="button"
      data-fs-search-trigger
      data-search-url="<?= htmlspecialchars($searchUrl) ?>"
      data-search-scope="<?= htmlspecialchars($searchScope) ?>"
      data-quick-links="<?= htmlspecialchars(json_encode($quickLinks), ENT_QUOTES, 'UTF-8') ?>"
      class="hidden h-9 items-center gap-2 rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-surface-sunken)] px-3 text-xs text-[var(--color-text-muted)] transition-colors hover:border-[var(--color-border-strong)] sm:flex sm:w-56 lg:w-72"
      aria-label="Search <?= htmlspecialchars($searchScope) ?>"
      aria-haspopup="dialog"
    >
      <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
      <span class="flex-1 truncate text-left">Search <?= htmlspecialchars($searchScope) ?>…</span>
      <kbd class="rounded border border-[var(--color-border)] bg-[var(--color-surface)] px-1.5 py-0.5 font-mono text-[10px]">⌘K</kbd>
    </button>

    <!-- Compact lookup trigger for mobile -->
    <button
      type="button"
      data-fs-search-trigger-mobile
      onclick="document.querySelector('[data-fs-search-trigger]')?.click()"
      class="fs-icon-btn sm:hidden"
      aria-label="Search"
    >
      <i class="fa-solid fa-magnifying-glass text-sm" aria-hidden="true"></i>
    </button>

    <!-- ROLE-AWARE PRIMARY ACTION -->
    <?php if ($role === 'sales_agent' || $role === 'sales'): ?>
      <button type="button"
              onclick="typeof openLeadModal === 'function' ? openLeadModal() : (window.location.href='/src/views/sales_agent/my_leads.php')"
              class="fs-btn fs-btn--primary fs-btn--sm">
        <i class="fa-solid fa-plus" aria-hidden="true"></i>
        <span class="hidden sm:inline">New inquiry</span>
      </button>
    <?php elseif ($role === 'admin'): ?>
      <a href="/src/views/admin/tickets.php?action=new" class="fs-btn fs-btn--primary fs-btn--sm no-underline">
        <i class="fa-solid fa-plus" aria-hidden="true"></i>
        <span class="hidden sm:inline">Create ticket</span>
      </a>
    <?php elseif ($role === 'super_admin'): ?>
      <a href="/src/views/super_admin/create_customer.php" class="fs-btn fs-btn--primary fs-btn--sm no-underline">
        <i class="fa-solid fa-plus" aria-hidden="true"></i>
        <span class="hidden sm:inline">New account</span>
      </a>
    <?php else: ?>
      <a href="/src/views/sales_agent/my_leads.php" class="fs-btn fs-btn--primary fs-btn--sm no-underline">
        <i class="fa-solid fa-box-archive" aria-hidden="true"></i>
        <span class="hidden sm:inline">New booking</span>
      </a>
    <?php endif; ?>

    <!-- Theme Toggle -->
    <button
      type="button"
      data-theme-toggle
      onclick="window.FMSTheme && window.FMSTheme.toggle()"
      class="fs-icon-btn"
      title="Toggle dark mode"
      aria-label="Toggle dark mode"
      aria-pressed="false"
    >
      <i class="fa-solid fa-moon text-sm" aria-hidden="true"></i>
    </button>

    <!-- Notification Bell -->
    <button
      type="button"
      class="fs-icon-btn relative"
      title="Notifications"
      aria-label="Notifications"
    >
      <i class="fa-regular fa-bell text-sm" aria-hidden="true"></i>
      <?php if ($hasNotifications): ?>
        <span class="absolute right-1.5 top-1.5 h-2 w-2 rounded-full bg-[var(--status-critical-fg)] ring-2 ring-[var(--color-surface)]"></span>
      <?php endif; ?>
    </button>

    <!-- PROFILE PILL -->
    <div class="flex items-center gap-2.5 rounded-full border border-[var(--color-border)] bg-[var(--color-surface-sunken)] py-1 pl-3 pr-1">
      <div class="hidden leading-tight md:block">
        <div class="max-w-[10rem] truncate text-xs font-semibold text-[var(--color-text)]">
          <?= htmlspecialchars($userName) ?>
        </div>
        <div class="text-[10px] capitalize text-[var(--color-text-muted)]">
          <?= htmlspecialchars(str_replace('_', ' ', (string) $role)) ?>
        </div>
      </div>
      <div class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-[var(--color-brand-700)] text-[10px] font-bold text-white">
        <?= htmlspecialchars($userInitials) ?>
      </div>
    </div>
  </div>
</header>

<?php if ($role === 'sales_agent' || $role === 'sales'): ?>
  <!-- NEW INQUIRY / LEAD MODAL (available on every sales-agent page) -->
  <?php include_once __DIR__ . '/../views/sales_agent/components/leads/new_lead_modal.php'; ?>

  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <script src="/assets/js/components/alert.js"></script>
  <script src="/assets/js/sales_agent/new_leads.js"></script>
<?php endif; ?>