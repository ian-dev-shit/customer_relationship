<?php
$sla_exists   = $sla_exists ?? false;
$sla_contract = $sla_contract ?? null;
$inquiry_id   = trim($_GET['inquiry_id'] ?? '');

$has_lookup  = ($inquiry_id !== '');
$contract_no = is_array($sla_contract) ? ($sla_contract['contract_no'] ?? '—') : '—';
$status      = is_array($sla_contract) ? ($sla_contract['status'] ?? '—') : '—';
$pdf_path    = is_array($sla_contract) ? ($sla_contract['pdf_path'] ?? '') : '';

if (!$has_lookup) {
    $result_label = '—';
    $result_class = 'text-[var(--color-text)]';
    $result_hint  = 'Enter an inquiry ID to begin';
} elseif ($sla_exists) {
    $result_label = 'Found';
    $result_class = 'text-[var(--status-success-fg)]';
    $result_hint  = 'Existing SLA contract';
} else {
    $result_label = 'Not found';
    $result_class = 'text-[var(--status-critical-fg)]';
    $result_hint  = 'No SLA contract';
}
?>
<!-- SLA STAT STRIP -->
<div class="mb-8 grid grid-cols-2 gap-4 lg:grid-cols-4">

    <!-- 1. Lookup result -->
    <div class="fs-kpi">
        <span class="fs-kpi__label">Lookup result</span>
        <span id="stat-result" class="fs-kpi__value <?php echo $result_class; ?>"><?php echo htmlspecialchars($result_label); ?></span>
        <span class="fs-kpi__hint"><?php echo htmlspecialchars($result_hint); ?></span>
    </div>

    <!-- 2. Contract number -->
    <div class="fs-kpi">
        <span class="fs-kpi__label">Contract no.</span>
        <span id="stat-contract-no" class="fs-kpi__value truncate text-xl"><?php echo htmlspecialchars($contract_no === '' ? '—' : $contract_no); ?></span>
        <span class="fs-kpi__hint">SLA reference</span>
    </div>

    <!-- 3. Contract status -->
    <div class="fs-kpi">
        <span class="fs-kpi__label">Status</span>
        <span id="stat-status" class="fs-kpi__value capitalize"><?php echo htmlspecialchars($status === '' ? '—' : $status); ?></span>
        <span class="fs-kpi__hint">Current state</span>
    </div>

    <!-- 4. PDF ready -->
    <div class="fs-kpi">
        <span class="fs-kpi__label">PDF ready</span>
        <span id="stat-pdf" class="fs-kpi__value <?php echo !empty($pdf_path) ? 'text-[var(--status-success-fg)]' : 'text-[var(--color-text)]'; ?>"><?php echo !empty($pdf_path) ? 'Yes' : '—'; ?></span>
        <span class="fs-kpi__hint">Generated document</span>
    </div>

</div>