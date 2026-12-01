<?php
// 1. I-import 
require_once __DIR__ . '/../services/SidebarService.php';

use App\services\SidebarService;

$sidebarService = new SidebarService();
$sidebar = $sidebarService->getSidebarData();

// 2. Extract Variables para sa HTML View
$userRole    = $sidebar['userRole'];
$agentId     = $sidebar['agentId'];
$displayName = $sidebar['displayName'];
$initials    = $sidebar['initials'];
$activePage  = $sidebar['activePage'];
$portalLabel = $sidebar['portalLabel'];
$navSections = $sidebar['navSections'];
?>
<!-- MOBILE OVERLAY BACKDROP -->
<div id="sidebarOverlay" class="fixed inset-0 bg-slate-950/60 z-30 hidden md:hidden backdrop-blur-sm transition-opacity"></div>

<!-- SIDEBAR NAVIGATION CONTAINER -->
<aside id="sidebar" class="group w-20 hover:w-64 bg-[var(--color-brand-900)] text-slate-300 min-h-screen flex flex-col justify-between p-4 border-r border-slate-800 shrink-0 z-40 transition-all duration-300 ease-in-out -translate-x-full md:translate-x-0 fixed md:relative overflow-x-hidden">
    <div class="space-y-6">
        
        <!-- Brand Logo & Dynamic Badge -->
        <div class="flex items-center gap-3 px-1.5 py-2">
            <div class="w-10 h-10 rounded-xl overflow-hidden bg-white border border-white/10 shadow-lg shadow-blue-500/20 flex items-center justify-center shrink-0">
                <img src="../../../assets/image/new_logo.png" alt="Priority Handling logo" class="w-full h-full object-contain p-1">
            </div>
            <div class="leading-none opacity-0 group-hover:opacity-100 transition-opacity duration-300 whitespace-nowrap overflow-hidden">
                <h1 class="text-[12px] font-black tracking-wider text-white uppercase">PRIORITY <span class="text-[var(--color-accent-300)]">HANDLING</span></h1>
                <span class="text-[10px] text-[var(--color-accent-300)] uppercase tracking-widest font-bold"><?= $portalLabel ?></span>
            </div>
        </div>

        <!-- Dynamic Navigation Links Loop -->
        <nav class="space-y-4 text-xs font-medium">
            <?php foreach ($navSections as $sectionTitle => $items): ?>
                <div>
                    <span class="text-[11px] font-bold text-slate-500 uppercase tracking-wider px-2 block mb-2 opacity-0 group-hover:opacity-100 transition-opacity duration-200 whitespace-nowrap overflow-hidden">
                        <?= htmlspecialchars($sectionTitle) ?>
                    </span>
                    <ul class="space-y-1">
                        <?php foreach ($items as $key => $item): 
                            $isActive = ($activePage === $key);
                            $hasSubmenu = isset($item['submenu']) && is_array($item['submenu']);
                            $linkClass = $isActive 
                                ? 'fs-nav-active font-semibold'
                                : 'text-[var(--color-text-muted)] hover:text-white fs-nav-idle rounded-lg';
                            $iconClass = $isActive ? 'text-[var(--color-accent-300)]' : 'text-[var(--color-text-muted)]';
                        ?>
                            <li>
                                <?php if ($hasSubmenu): ?>
                                    <!-- DROPDOWN ITEM -->
                                    <button type="button" onclick="toggleSubmenu('sub-<?= $key ?>', 'arrow-<?= $key ?>')" class="w-full flex items-center justify-between px-3 py-2 <?= $linkClass ?> transition-colors group/btn">
                                        <span class="flex items-center gap-3 shrink-0">
                                            <i class="fa-solid <?= $item['icon'] ?> text-sm <?= $iconClass ?> w-5 text-center"></i> 
                                            <span class="opacity-0 group-hover:opacity-100 transition-opacity duration-300 whitespace-nowrap overflow-hidden">
                                                <?= htmlspecialchars($item['label']) ?>
                                            </span>
                                        </span>
                                        <i id="arrow-<?= $key ?>" class="fa-solid fa-chevron-down text-[10px] text-slate-500 opacity-0 group-hover:opacity-100 transition-transform duration-200"></i>
                                    </button>
                                    
                                    <!-- SUBMENU LIST -->
                                    <ul id="sub-<?= $key ?>" class="hidden pl-8 pr-2 py-1 space-y-1 opacity-0 group-hover:opacity-100 transition-all">
                                        <?php foreach ($item['submenu'] as $subKey => $subItem): 
                                            $isSubActive = ($activePage === $subKey);
                                            $subLinkClass = $isSubActive ? 'text-white font-semibold bg-white/10' : 'text-[var(--color-text-muted)] hover:text-white hover:bg-white/5';
                                            $subIconClass = $isSubActive ? 'text-[var(--color-accent-300)]' : 'text-slate-500 group-hover/sub:text-slate-300';
                                        ?>
                                            <li>
                                                <a href="<?= $subItem['url'] ?>" class="flex items-center gap-2.5 py-1.5 px-2.5 text-xs <?= $subLinkClass ?> rounded-lg transition-colors whitespace-nowrap group/sub">
                                                    <?php if (isset($subItem['icon'])): ?>
                                                        <i class="fa-solid <?= $subItem['icon'] ?> text-xs <?= $subIconClass ?> w-4 text-center shrink-0"></i>
                                                    <?php endif; ?>
                                                    <span><?= htmlspecialchars($subItem['label']) ?></span>
                                                </a>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>

                                <?php else: ?>
                                    <!-- STANDARD ITEM -->
                                    <a href="<?= $item['url'] ?>" class="flex items-center justify-between px-3 py-2 <?= $linkClass ?> transition-colors">
                                        <span class="flex items-center gap-3 shrink-0">
                                            <i class="fa-solid <?= $item['icon'] ?> text-sm <?= $iconClass ?> w-5 text-center"></i> 
                                            <span class="opacity-0 group-hover:opacity-100 transition-opacity duration-300 whitespace-nowrap overflow-hidden">
                                                <?= htmlspecialchars($item['label']) ?>
                                            </span>
                                        </span>
                                        <?php if (isset($item['badge'])): ?>
                                            <span class="<?= $item['badgeColor'] ?? 'bg-white/10 text-[var(--color-accent-300)]' ?> font-bold px-1.5 py-0.5 rounded text-[10px] opacity-0 group-hover:opacity-100 transition-opacity duration-300">
                                                <?= $item['badge'] ?>
                                            </span>
                                        <?php endif; ?>
                                    </a>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endforeach; ?>
        </nav>
    </div>

    <!-- Sidebar Bottom Footer -->
    <div class="space-y-4 pt-4 border-t border-slate-800/80">
        <?php if ($userRole === 'customer'): ?>
            <!-- SLA Widget (Customer Only) -->
            <div class="bg-slate-900/60 p-3 rounded-xl border border-slate-800 text-xs opacity-0 group-hover:opacity-100 transition-opacity duration-300 overflow-hidden">
                <div class="flex justify-between items-center text-[10px] font-semibold text-[var(--color-text-muted)] mb-1.5 whitespace-nowrap">
                    <span>SLA compliance</span>
                    <span class="text-emerald-400 font-bold">94%</span>
                </div>
                <div class="w-full bg-slate-800 h-1.5 rounded-full overflow-hidden">
                    <div class="bg-emerald-500 h-full w-[94%] rounded-full"></div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Profile Card & Logout Button -->
        <div class="flex items-center justify-between p-2 bg-slate-900/80 border border-slate-800 rounded-xl">
            <div class="flex items-center gap-2.5 min-w-0">
                <!-- Dynamic Initials -->
                <div class="w-9 h-9 bg-white/10 text-white font-bold rounded-lg flex items-center justify-center text-xs border border-white/15 shrink-0">
                    <?= htmlspecialchars($initials) ?>
                </div>
                
                <!-- Dynamic Name -->
                <div class="leading-tight min-w-0 flex-1 opacity-0 group-hover:opacity-100 transition-opacity duration-300 whitespace-nowrap overflow-hidden">
                    <h4 class="text-xs font-bold text-white truncate">
                        <?= htmlspecialchars($displayName) ?>
                    </h4>
                    <span class="text-[11px] text-[var(--color-text-muted)] block truncate">
                        <?= $userRole === 'sales_agent' 
                            ? 'Sales Agent • ' . htmlspecialchars($agentId) 
                            : htmlspecialchars($displayName) . ' • Acct #' . htmlspecialchars($agentId) ?>
                    </span>
                </div>
            </div>
            
            <!-- Theme Toggle + Logout -->
            <div class="flex items-center gap-1 shrink-0 opacity-0 group-hover:opacity-100 transition-opacity duration-300">
                <button type="button" data-theme-toggle onclick="window.FMSTheme && window.FMSTheme.toggle()" title="Toggle dark mode" class="text-[var(--color-text-muted)] hover:text-white p-1.5 transition-colors">
                    <i class="fa-solid fa-moon text-sm"></i>
                </button>
                <a href="logout.php" id="logoutBtn" title="Logout" class="text-[var(--color-text-muted)] hover:text-red-400 p-1.5 transition-colors">
                    <i class="fa-solid fa-arrow-right-from-bracket text-sm"></i>
                </a>
            </div>
        </div>
    </div>
</aside>

<script>
    function toggleSubmenu(id, arrowId) {
        const submenu = document.getElementById(id);
        const arrow = document.getElementById(arrowId);
        submenu.classList.toggle('hidden');
        arrow.classList.toggle('rotate-180');
    }
</script>