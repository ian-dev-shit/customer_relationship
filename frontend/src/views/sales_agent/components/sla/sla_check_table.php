<?php
$sla_exists   = $sla_exists ?? false;
$sla_contract = $sla_contract ?? null;
$sla_success  = $sla_success ?? null;
$sla_error    = $sla_error ?? null;
$inquiry_id   = trim($_GET['inquiry_id'] ?? '');

$has_lookup = ($inquiry_id !== '');
$has_result = ($has_lookup && $sla_exists && is_array($sla_contract));

/**
 * Status badge styles para sa SLA contract
 * (kapareho ng getLeadStatusBadge() pattern sa leads.php).
 */
if (!function_exists('getSlaStatusBadge')) {
    function getSlaStatusBadge($status)
    {
        switch (strtolower(trim((string) $status))) {
            case 'active':
                return 'fs-badge--success';
            case 'pending':
                return 'fs-badge--warning';
            case 'expired':
            case 'overdue':
                return 'fs-badge--critical';
            case 'cancelled':
            case 'canceled':
                return 'fs-badge--neutral';
            default:
                return 'fs-badge--info';
        }
    }
}

$created_label = '—';
if ($has_result && !empty($sla_contract['created_at'])) {
    $created_label = date('d M Y', strtotime($sla_contract['created_at']));
}
?>

<!-- SLA CHECK TABLE CARD -->
<div class="fs-card overflow-hidden" id="slaCheckCard">

    <!-- CARD HEADER -->
    <div class="fs-card__head flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
        <div>
            <h3 class="text-base font-semibold text-[var(--color-text)]">SLA contract lookup</h3>
            <p class="text-xs text-[var(--color-text-muted)]">I-type ang Inquiry ID para i-check kung may existing na SLA contract</p>
        </div>

        <!-- LOOKUP FORM (targets GET /api/sales/sla/check/{inquiry_id}) -->
        <form id="slaLookupForm" method="GET" action="sla_contracts.php" class="flex items-center gap-2 w-full sm:w-auto">
            <input type="text" id="slaInquiryInput" name="inquiry_id" value="<?php echo htmlspecialchars($inquiry_id); ?>" placeholder="Inquiry ID..."
                   class="fs-input flex-1 sm:w-64" />
            <button type="submit" class="fs-btn fs-btn--primary whitespace-nowrap">
                <i class="fa-solid fa-magnifying-glass text-[11px]"></i>
                <span>Check</span>
            </button>
        </form>
    </div>

    <?php if (!empty($sla_success)): ?>
        <!-- SUCCESS BANNER -->
        <div class="m-5 mb-0 flex items-start gap-2.5 p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs">
            <i class="fa-solid fa-circle-check mt-0.5"></i>
            <span><?php echo htmlspecialchars($sla_success); ?></span>
        </div>
    <?php endif; ?>

    <?php if (!empty($sla_error)): ?>
        <!-- ERROR BANNER -->
        <div class="m-5 mb-0 flex items-start gap-2.5 p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs">
            <i class="fa-solid fa-triangle-exclamation mt-0.5"></i>
            <span><?php echo htmlspecialchars($sla_error); ?></span>
        </div>
    <?php endif; ?>

    <!-- INFO / EMPTY STATE (server-side, JS-updatable) -->
    <div id="slaEmptyState" class="<?php echo $has_result ? 'hidden' : ''; ?> p-10 text-center">
        <?php if ($has_lookup && !$sla_exists): ?>
            <div class="w-12 h-12 rounded-2xl bg-rose-50 text-rose-500 flex items-center justify-center mx-auto mb-3">
                <i class="fa-solid fa-file-circle-xmark text-lg"></i>
            </div>
            <h4 class="text-sm font-semibold text-[var(--color-text)]">Walang SLA Contract na nahanap</h4>
            <p class="mt-1 text-xs text-[var(--color-text-muted)]">Walang existing na SLA contract para sa Inquiry ID <span class="font-semibold text-slate-700"><?php echo htmlspecialchars($inquiry_id); ?></span>.</p>
        <?php else: ?>
            <div class="w-12 h-12 rounded-2xl bg-slate-100 text-[var(--color-text-muted)] flex items-center justify-center mx-auto mb-3">
                <i class="fa-solid fa-file-shield text-lg"></i>
            </div>
            <h4 class="text-sm font-semibold text-[var(--color-text)]">Mag-check ng SLA Contract</h4>
            <p class="mt-1 text-xs text-[var(--color-text-muted)]">I-type ang Inquiry ID sa itaas at pindutin ang "Check" para makita ang detalye.</p>
        <?php endif; ?>
    </div>

    <!-- RESULT TABLE -->
    <div id="slaTableWrap" class="<?php echo $has_result ? '' : 'hidden'; ?> overflow-x-auto">
        <table class="fs-table">
            <thead class="fs-thead">
                <tr>
                    <th>Contract No</th>
                    <th>Inquiry ID</th>
                    <th>Status</th>
                    <th>Created</th>
                    <th>PDF</th>
                    <th class="text-center">Actions</th>
                </tr>
            </thead>
            <tbody id="slaTableBody" class="text-sm">
                <?php if ($has_result): $status_raw = $sla_contract['status'] ?? '—'; ?>
                    <tr>
                        <td class="fs-td font-semibold text-[var(--color-text)]"><?php echo htmlspecialchars($sla_contract['contract_no'] ?? '—'); ?></td>
                        <td class="fs-td"><?php echo htmlspecialchars($inquiry_id); ?></td>
                        <td class="fs-td">
                            <span class="fs-badge <?php echo getSlaStatusBadge($status_raw); ?> capitalize">
                                <?php echo htmlspecialchars($status_raw); ?>
                            </span>
                        </td>
                        <td class="fs-td"><?php echo htmlspecialchars($created_label); ?></td>
                        <td class="fs-td max-w-[220px]">
                            <?php if (!empty($sla_contract['pdf_path'])): ?>
                                <span class="inline-flex items-center gap-1.5 max-w-[220px] truncate" title="<?php echo htmlspecialchars($sla_contract['pdf_path']); ?>">
                                    <i class="fa-solid fa-file-pdf text-rose-500"></i>
                                    <span class="truncate"><?php echo htmlspecialchars(basename($sla_contract['pdf_path'])); ?></span>
                                </span>
                            <?php else: ?>
                                <span class="text-[var(--color-text-muted)] italic">Not generated</span>
                            <?php endif; ?>
                        </td>
                        <td class="fs-td text-center">
                            <?php if (!empty($sla_contract['pdf_path'])): ?>
                                <button type="button" data-copy-pdf="<?php echo htmlspecialchars($sla_contract['pdf_path']); ?>" onclick="copySlaPdfPath(this)"
                                        class="fs-btn fs-btn--secondary fs-btn--sm">
                                    <i class="fa-regular fa-copy"></i> Copy Path
                                </button>
                            <?php else: ?>
                                <span class="text-slate-300">—</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

</div>