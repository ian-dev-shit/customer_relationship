<?php
$leads_list  = $leads_list ?? [];
$leads_error = $leads_error ?? null;
$page        = $page ?? 1;
$limit       = $limit ?? 10;
$has_prev    = $has_prev ?? false;
$has_next    = $has_next ?? false;

/**
 * Render a field value, o isang muted na "None" kung walang laman.
 * Itinuturing ding walang laman ang mga placeholder tulad ng "string"/"null"/"N/A".
 */
if (!function_exists('noneText')) {
    function noneText($value)
    {
        $s = is_scalar($value) ? trim((string) $value) : '';
        $placeholders = ['', 'string', 'null', 'undefined', 'n/a', 'none'];

        if (in_array(strtolower($s), $placeholders, true)) {
            return '<span class="italic text-[var(--color-text-muted)]">None</span>';
        }

        return htmlspecialchars($s);
    }
}

/** Age / SLA tone: the only place where urgency colour is applied. */
if (!function_exists('leadAgeMeta')) {
    function leadAgeMeta(?int $daysOld, bool $isClosed): array
    {
        if ($isClosed) {
            return ['label' => 'Closed', 'tone' => 'fs-badge--neutral'];
        }
        if ($daysOld === null) {
            return ['label' => 'No date', 'tone' => 'fs-badge--neutral'];
        }
        if ($daysOld <= 1) {
            return ['label' => 'Fresh', 'tone' => 'fs-badge--success'];
        }
        if ($daysOld <= 3) {
            return ['label' => $daysOld . 'd', 'tone' => 'fs-badge--warning'];
        }
        return ['label' => $daysOld . 'd overdue', 'tone' => 'fs-badge--critical'];
    }
}
?>

<!-- LEADS TABLE CARD -->
<div class="fs-card overflow-hidden">

    <!-- CARD HEADER -->
    <div class="fs-card__head flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
        <div>
            <h3 class="text-base font-semibold text-[var(--color-text)]">Inquiry leads</h3>
            <p class="mt-0.5 text-xs text-[var(--color-text-muted)]">Manage status updates, quotes and follow-ups</p>
        </div>
        <div class="flex w-fit items-center gap-2 rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-surface-sunken)] px-3 py-1.5 text-xs text-[var(--color-text-secondary)]">
            <span class="fs-dot fs-dot--success" aria-hidden="true"></span>
            <span class="fs-num"><?= count($leads_list) ?> shown</span>
            <span class="text-[var(--color-text-muted)]" aria-hidden="true">·</span>
            <span>Page <?= (int) $page ?></span>
        </div>
    </div>

    <?php if (!empty($leads_error)): ?>
        <!-- ERROR STATE -->
        <div class="p-10 text-center">
            <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-[var(--radius-lg)] bg-[var(--status-critical-bg)] text-[var(--status-critical-fg)]">
                <i class="fa-solid fa-triangle-exclamation text-lg" aria-hidden="true"></i>
            </div>
            <h4 class="text-sm font-semibold text-[var(--color-text)]">Couldn't load leads</h4>
            <p class="mx-auto mt-1 max-w-md text-xs text-[var(--color-text-muted)]"><?= htmlspecialchars($leads_error) ?></p>
            <a href="my_leads.php" class="fs-btn fs-btn--primary mt-4">
                <i class="fa-solid fa-rotate-right text-[11px]" aria-hidden="true"></i> Retry
            </a>
        </div>

    <?php elseif (empty($leads_list)): ?>
        <!-- EMPTY STATE -->
        <div class="p-10 text-center">
            <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-[var(--radius-lg)] bg-[var(--color-surface-sunken)] text-[var(--color-text-muted)]">
                <i class="fa-solid fa-inbox text-lg" aria-hidden="true"></i>
            </div>
            <h4 class="text-sm font-semibold text-[var(--color-text)]">No inquiries found</h4>
            <p class="mt-1 text-xs text-[var(--color-text-muted)]">Try changing the status filter or search keyword.</p>
            <button type="button" onclick="openLeadModal()" class="fs-btn fs-btn--primary mt-4">
                <i class="fa-solid fa-plus text-[11px]" aria-hidden="true"></i> Add new lead
            </button>
        </div>

    <?php else: ?>

        <!-- DESKTOP TABLE — decision order: client → lane → status → SLA → value → action -->
        <div class="hidden max-h-[calc(100vh-19rem)] overflow-auto md:block">
            <table class="fs-table">
                <thead class="fs-thead">
                    <tr>
                        <th scope="col">Client / Inquiry</th>
                        <th scope="col">Lane</th>
                        <th scope="col">Status</th>
                        <th scope="col">SLA</th>
                        <th scope="col" class="text-right">Est. value</th>
                        <th scope="col" class="text-right"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($leads_list as $lead):
                        $leadJson = htmlspecialchars(json_encode($lead, JSON_HEX_APOS | JSON_HEX_QUOT), ENT_QUOTES, 'UTF-8');

                        $statusRaw   = $lead['status'] ?? 'new_inquiry';
                        $statusClean = strtolower(trim($statusRaw));
                        $isClosed    = in_array($statusClean, ['closed_won', 'closed_lost']);

                        $createdAt = !empty($lead['created_at']) ? strtotime($lead['created_at']) : null;
                        $daysOld   = $createdAt ? (int) floor((time() - $createdAt) / 86400) : null;
                        $age       = leadAgeMeta($daysOld, $isClosed);

                        $amountRaw = $lead['estimated_amount'] ?? $lead['estimated_price'] ?? null;
                        $hasAmount = ($amountRaw !== null && $amountRaw !== '' && (float) $amountRaw > 0);

                        $origin      = trim((string) ($lead['origin'] ?? ''));
                        $destination = trim((string) ($lead['destination'] ?? ''));
                        $service     = trim((string) ($lead['service_type'] ?? ''));
                        $handling    = trim((string) ($lead['handling'] ?? ''));
                        $statusLabel = function_exists('getLeadStatusLabel')
                            ? getLeadStatusLabel($statusRaw)
                            : ucfirst(str_replace('_', ' ', $statusRaw));
                    ?>
                        <tr>
                            <!-- CLIENT / INQUIRY (primary identity) -->
                            <td class="fs-td">
                                <div class="font-semibold text-[var(--color-text)]">
                                    <?= noneText($lead['company_name'] ?? null) ?>
                                </div>
                                <div class="mt-0.5 flex flex-wrap items-center gap-x-2 gap-y-0.5 text-xs">
                                    <span class="text-[var(--color-text-secondary)]"><?= noneText($lead['contact_person'] ?? null) ?></span>
                                    <span class="font-mono text-[11px] text-[var(--color-text-muted)]">
                                        <?= htmlspecialchars($lead['inquiry_code'] ?? 'INQ-' . substr($lead['id'] ?? '', 0, 8)) ?>
                                    </span>
                                </div>
                            </td>

                            <!-- LANE -->
                            <td class="fs-td">
                                <div class="flex items-center gap-1.5 text-[var(--color-text)]">
                                    <?php if ($origin !== '' && $destination !== ''): ?>
                                        <span><?= htmlspecialchars($origin) ?></span>
                                        <span class="text-[var(--color-text-muted)]" aria-hidden="true">→</span>
                                        <span><?= htmlspecialchars($destination) ?></span>
                                    <?php else: ?>
                                        <span class="italic text-[var(--color-text-muted)]">No lane</span>
                                    <?php endif; ?>
                                </div>
                                <div class="mt-0.5 truncate text-xs text-[var(--color-text-muted)]">
                                    <?= $service !== '' ? htmlspecialchars($service) : 'Service not set' ?>
                                    <?php if ($handling !== ''): ?> · <?= htmlspecialchars($handling) ?><?php endif; ?>
                                </div>
                            </td>

                            <!-- STATUS -->
                            <td class="fs-td">
                                <span class="fs-badge <?= getLeadStatusBadge($statusRaw) ?>">
                                    <?= htmlspecialchars($statusLabel) ?>
                                </span>
                            </td>

                            <!-- SLA -->
                            <td class="fs-td">
                                <span class="fs-badge <?= $age['tone'] ?>"
                                      <?= $createdAt ? 'title="Submitted ' . date('M d, Y h:i A', $createdAt) . '"' : '' ?>>
                                    <?= htmlspecialchars($age['label']) ?>
                                </span>
                            </td>

                            <!-- VALUE -->
                            <td class="fs-td text-right">
                                <?php if ($hasAmount): ?>
                                    <span class="fs-num font-semibold text-[var(--color-text)]">
                                        &#8369;<?= number_format((float) $amountRaw, 2) ?>
                                    </span>
                                <?php else: ?>
                                    <span class="italic text-[var(--color-text-muted)]">None</span>
                                <?php endif; ?>
                            </td>

                            <!-- ACTIONS -->
                            <td class="fs-td">
                                <div class="flex items-center justify-end gap-1.5">
                                    <button type="button" onclick='openQuotationModal(<?= $leadJson ?>)'
                                            class="fs-btn fs-btn--primary fs-btn--sm"
                                            aria-label="Create quotation for <?= htmlspecialchars($lead['company_name'] ?? 'this lead') ?>">
                                        <i class="fa-solid fa-file-invoice-dollar text-[11px]" aria-hidden="true"></i>
                                        <span class="hidden lg:inline">Quote</span>
                                    </button>
                                    <button type="button" onclick='openViewModal(<?= $leadJson ?>)'
                                            class="fs-icon-btn"
                                            title="View and manage"
                                            aria-label="View and manage <?= htmlspecialchars($lead['company_name'] ?? 'this lead') ?>">
                                        <i class="fa-solid fa-eye text-xs" aria-hidden="true"></i>
                                    </button>
                                    <button type="button" onclick='openContactModal(<?= $leadJson ?>)'
                                            class="fs-icon-btn"
                                            title="Email or call"
                                            aria-label="Contact <?= htmlspecialchars($lead['contact_person'] ?? 'this lead') ?>">
                                        <i class="fa-solid fa-address-book text-xs" aria-hidden="true"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- MOBILE CARDS -->
        <div class="divide-y divide-[var(--color-border)] md:hidden">
            <?php foreach ($leads_list as $lead):
                $leadJson     = htmlspecialchars(json_encode($lead, JSON_HEX_APOS | JSON_HEX_QUOT), ENT_QUOTES, 'UTF-8');
                $statusRaw    = $lead['status'] ?? 'new_inquiry';
                $statusClean  = strtolower(trim($statusRaw));
                $isClosed     = in_array($statusClean, ['closed_won', 'closed_lost']);
                $createdAt    = !empty($lead['created_at']) ? strtotime($lead['created_at']) : null;
                $daysOld      = $createdAt ? (int) floor((time() - $createdAt) / 86400) : null;
                $age          = leadAgeMeta($daysOld, $isClosed);

                $amountRaw    = $lead['estimated_amount'] ?? $lead['estimated_price'] ?? null;
                $hasAmount    = ($amountRaw !== null && $amountRaw !== '' && (float) $amountRaw > 0);
                $statusLabel  = function_exists('getLeadStatusLabel')
                    ? getLeadStatusLabel($statusRaw)
                    : ucfirst(str_replace('_', ' ', $statusRaw));
            ?>
                <button type="button" class="w-full p-4 text-left transition-colors active:bg-[var(--color-surface-sunken)]"
                        onclick='openViewModal(<?= $leadJson ?>)'>
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <div class="truncate font-semibold text-[var(--color-text)]"><?= noneText($lead['company_name'] ?? null) ?></div>
                            <div class="truncate text-xs text-[var(--color-text-muted)]"><?= noneText($lead['contact_person'] ?? null) ?></div>
                        </div>
                        <span class="fs-badge <?= getLeadStatusBadge($statusRaw) ?>"><?= htmlspecialchars($statusLabel) ?></span>
                    </div>

                    <div class="mt-3 flex items-center justify-between text-xs">
                        <span class="font-mono font-semibold text-[var(--color-text-secondary)]"><?= htmlspecialchars($lead['inquiry_code'] ?? 'INQ') ?></span>
                        <span class="fs-num font-semibold text-[var(--color-text)]">
                            <?= $hasAmount ? '&#8369;' . number_format((float) $amountRaw, 2) : '<span class="italic font-normal text-[var(--color-text-muted)]">None</span>' ?>
                        </span>
                    </div>

                    <div class="mt-2 flex items-center justify-between text-[11px]">
                        <span class="text-[var(--color-text-muted)]"><?= noneText($lead['service_type'] ?? null) ?></span>
                        <span class="fs-badge <?= $age['tone'] ?>"><?= htmlspecialchars($age['label']) ?></span>
                    </div>

                    <div class="mt-3 space-y-1.5 border-t border-[var(--color-border)] pt-3 text-[11px] text-[var(--color-text-secondary)]">
                        <div class="flex items-center gap-2">
                            <i class="fa-solid fa-envelope w-3.5 text-center text-[var(--color-text-muted)]" aria-hidden="true"></i>
                            <span class="truncate"><?= noneText($lead['email'] ?? null) ?></span>
                        </div>
                        <div class="flex items-center gap-2">
                            <i class="fa-solid fa-phone w-3.5 text-center text-[var(--color-text-muted)]" aria-hidden="true"></i>
                            <span class="truncate"><?= noneText($lead['phone_number'] ?? $lead['phone'] ?? null) ?></span>
                        </div>
                        <div class="flex items-start gap-2">
                            <i class="fa-solid fa-box-open mt-0.5 w-3.5 text-center text-[var(--color-text-muted)]" aria-hidden="true"></i>
                            <span class="line-clamp-2"><?= noneText($lead['cargo_details'] ?? $lead['initial_inquiry_text'] ?? null) ?></span>
                        </div>
                    </div>
                </button>
            <?php endforeach; ?>
        </div>

        <!-- PAGINATION FOOTER -->
        <div class="flex items-center justify-between border-t border-[var(--color-border)] p-4 text-xs text-[var(--color-text-secondary)]">
            <div>Page <strong class="fs-num"><?= (int) $page ?></strong></div>
            <div class="flex items-center gap-2">
                <?php if ($has_prev): ?>
                    <a href="<?= htmlspecialchars(leadsFilterUrl(['page' => $page - 1])) ?>" class="fs-btn fs-btn--secondary fs-btn--sm no-underline">
                        <i class="fa-solid fa-chevron-left text-[10px]" aria-hidden="true"></i> Previous
                    </a>
                <?php else: ?>
                    <span class="fs-btn fs-btn--ghost fs-btn--sm cursor-not-allowed opacity-50">
                        <i class="fa-solid fa-chevron-left text-[10px]" aria-hidden="true"></i> Previous
                    </span>
                <?php endif; ?>

                <?php if ($has_next): ?>
                    <a href="<?= htmlspecialchars(leadsFilterUrl(['page' => $page + 1])) ?>" class="fs-btn fs-btn--secondary fs-btn--sm no-underline">
                        Next <i class="fa-solid fa-chevron-right text-[10px]" aria-hidden="true"></i>
                    </a>
                <?php else: ?>
                    <span class="fs-btn fs-btn--ghost fs-btn--sm cursor-not-allowed opacity-50">
                        Next <i class="fa-solid fa-chevron-right text-[10px]" aria-hidden="true"></i>
                    </span>
                <?php endif; ?>
            </div>
        </div>

    <?php endif; ?>
</div>