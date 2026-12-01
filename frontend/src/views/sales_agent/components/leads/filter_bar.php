<?php
$current_status = $current_status ?? 'all';
$search_query   = $search_query ?? '';
$service_filter = $service_filter ?? '';

// Status filter tabs (labels only - counts require a backend stats route)
$statusTabs = [
    'all'         => 'All',
    'new_inquiry' => 'New',
    'qualifying'  => 'Qualifying',
    'quote_sent'  => 'Quote sent',
    'negotiation' => 'Negotiation',
];

$serviceOptions = ['Full Truckload (FTL)', 'Less Than Truckload (LTL)', 'Sea Freight', 'Air Freight'];
?>

<!-- FILTER BAR -->
<div class="fs-card mb-6 p-4 sm:p-5">

    <!-- STATUS FILTER TABS -->
    <div class="custom-scrollbar mb-4 flex items-center gap-2 overflow-x-auto pb-1">
        <?php foreach ($statusTabs as $key => $label):
            $isActive = ($current_status === $key);
        ?>
            <a href="<?= htmlspecialchars(leadsFilterUrl(['status' => $key])) ?>"
               class="fs-btn fs-btn--sm no-underline <?= $isActive
                    ? 'fs-btn--primary'
                    : 'fs-btn--secondary text-[var(--color-text-secondary)]' ?>"
               <?= $isActive ? 'aria-current="page"' : '' ?>>
                <?= htmlspecialchars($label) ?>
            </a>
        <?php endforeach; ?>
    </div>

    <!-- SEARCH + SERVICE FILTER -->
    <form method="GET" action="my_leads.php" class="flex flex-col gap-3 sm:flex-row">
        <input type="hidden" name="status" value="<?= htmlspecialchars($current_status) ?>">

        <div class="relative flex-1">
            <i class="fa-solid fa-magnifying-glass pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-xs text-[var(--color-text-muted)]" aria-hidden="true"></i>
            <input type="text" name="search" value="<?= htmlspecialchars($search_query) ?>"
                   placeholder="Search company, contact or inquiry code..."
                   aria-label="Search leads"
                   class="fs-input pl-9">
        </div>

        <select name="service_type" aria-label="Filter by service type" class="fs-select sm:w-56">
            <option value="">All service types</option>
            <?php foreach ($serviceOptions as $opt): ?>
                <option value="<?= htmlspecialchars($opt) ?>" <?= ($service_filter === $opt) ? 'selected' : '' ?>>
                    <?= htmlspecialchars($opt) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <button type="submit" class="fs-btn fs-btn--primary">
            <i class="fa-solid fa-magnifying-glass text-[11px]" aria-hidden="true"></i>
            <span class="hidden sm:inline">Search</span>
        </button>

        <?php if ($search_query !== '' || $service_filter !== ''): ?>
            <a href="<?= htmlspecialchars(leadsFilterUrl(['search' => '', 'service_type' => ''])) ?>"
               class="fs-btn fs-btn--ghost no-underline">
                <i class="fa-solid fa-rotate-left text-[11px]" aria-hidden="true"></i>
                <span class="hidden sm:inline">Clear</span>
            </a>
        <?php endif; ?>
    </form>

</div>