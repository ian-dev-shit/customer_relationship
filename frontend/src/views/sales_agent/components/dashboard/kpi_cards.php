<?php
/**
 * Exception-first ops bar.
 *
 * The dashboard was previously four equal-weight vanity counters. Now the
 * first thing an agent sees is money at risk (open pipeline) and work that is
 * already late (SLA breach), with stage health underneath.
 *
 * $kanban_columns is provided by dashboard_controller.php, so this component
 * can derive real pipeline value and stale follow-ups without a new endpoint.
 */
$kpis = $kpis ?? [];
$kanban_columns = $kanban_columns ?? [];

$openColumns = ['new_inquiry', 'qualifying', 'quote_sent', 'negotiation'];
$openCount = 0;
$pipelineValue = 0.0;
$staleCount = 0;

foreach ($openColumns as $columnKey) {
    foreach (($kanban_columns[$columnKey] ?? []) as $item) {
        $openCount++;
        $pipelineValue += (float) ($item['estimated_amount'] ?? $item['estimated_price'] ?? 0);

        $createdAt = !empty($item['created_at']) ? strtotime($item['created_at']) : null;
        if ($createdAt && (time() - $createdAt) > 3 * 86400) {
            $staleCount++;
        }
    }
}

$activeLeads = (int) ($kpis['active_leads'] ?? $openCount);
$qualifying  = (int) ($kpis['qualifying_opportunities'] ?? 0);
$won         = (int) ($kpis['total_closed_won'] ?? 0);
$lost        = (int) ($kpis['total_closed_lost'] ?? 0);
$closed      = $won + $lost;
$winRate     = $closed > 0 ? round(($won / $closed) * 100) : 0;

if (!function_exists('fsMoneyCompact')) {
    function fsMoneyCompact(float $value): string
    {
        if ($value >= 1000000) {
            return '&#8369;' . number_format($value / 1000000, 2) . 'M';
        }
        if ($value >= 1000) {
            return '&#8369;' . number_format($value / 1000, 1) . 'K';
        }
        return '&#8369;' . number_format($value, 0);
    }
}
?>

<div class="mb-8 grid grid-cols-1 gap-6 lg:grid-cols-3">

    <!-- LEFT: 2x2 OPS TILES -->
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:col-span-1">

        <!-- 1. OPEN PIPELINE VALUE -->
        <div class="fs-kpi">
            <span class="fs-kpi__label">Open pipeline</span>
            <span class="fs-kpi__value"><?= fsMoneyCompact($pipelineValue) ?></span>
            <span class="fs-kpi__hint"><?= $openCount ?> open · <?= $qualifying ?> qualifying</span>
        </div>

        <!-- 2. OVERDUE FOLLOW-UPS (the only tile allowed saturation) -->
        <div class="fs-kpi <?= $staleCount > 0 ? 'fs-kpi--critical' : '' ?>">
            <span class="fs-kpi__label">Overdue follow-ups</span>
            <span class="fs-kpi__value"><?= $staleCount ?></span>
            <?php if ($staleCount > 0): ?>
                <a href="my_leads.php?status=all"
                   class="fs-kpi__hint font-semibold underline decoration-1 underline-offset-2">
                    Older than 3 days · review now →
                </a>
            <?php else: ?>
                <span class="fs-kpi__hint">Nothing older than 3 days</span>
            <?php endif; ?>
        </div>

        <!-- 3. ACTIVE LEADS -->
        <div class="fs-kpi">
            <span class="fs-kpi__label">Active leads</span>
            <span class="fs-kpi__value"><?= $activeLeads ?></span>
            <span class="fs-kpi__hint">In the working pipeline</span>
        </div>

        <!-- 4. WON / LOST + WIN RATE -->
        <div class="fs-kpi">
            <span class="fs-kpi__label">Closed deals</span>
            <span class="fs-kpi__value">
                <span class="text-[var(--status-success-fg)]"><?= $won ?></span>
                <span class="text-base font-normal text-[var(--color-text-muted)]">won</span>
                <span class="mx-1 text-base font-normal text-[var(--color-text-muted)]">/</span>
                <span class="text-[var(--status-critical-fg)]"><?= $lost ?></span>
                <span class="text-base font-normal text-[var(--color-text-muted)]">lost</span>
            </span>
            <span class="fs-kpi__hint">Win rate <strong class="text-[var(--color-text)]"><?= $winRate ?>%</strong></span>
        </div>

    </div>

    <!-- RIGHT: TREND CHART -->
    <div class="flex flex-col justify-between rounded-[var(--radius-lg)] border border-[var(--color-border)] bg-[var(--color-surface)] p-6 shadow-[var(--shadow-card)] lg:col-span-2">
        <div class="mb-2 flex items-start justify-between gap-3">
            <div>
                <h4 class="text-sm font-semibold text-[var(--color-text)]">Opportunities &amp; conversion trend</h4>
                <p class="mt-0.5 text-xs text-[var(--color-text-muted)]">Qualifying opportunities per month</p>
            </div>
            <span class="fs-badge fs-badge--neutral fs-badge--plain">Monthly</span>
        </div>

        <div id="opportunitiesApexChart" class="h-60 w-full"></div>
    </div>

</div>

<script>
document.addEventListener("DOMContentLoaded", () => {
    const options = {
        series: [{
            name: 'Qualifying opportunities',
            data: [12, 19, 15, 25, 22, 30, 35, 40, 38, 45, 50, <?php echo (int) ($kpis['qualifying_opportunities'] ?? 55); ?>]
        }],
        chart: {
            type: 'line',
            height: '240px',
            toolbar: { show: false },
            fontFamily: 'inherit'
        },
        stroke: { curve: 'smooth', width: 3 },
        colors: ['#1F4FC7'],
        fill: {
            type: 'gradient',
            gradient: {
                shadeIntensity: 1,
                opacityFrom: 0.28,
                opacityTo: 0.0,
                stops: [0, 90, 100]
            }
        },
        dataLabels: { enabled: false },
        grid: {
            borderColor: '#E2E7EF',
            strokeDashArray: 4,
            xaxis: { lines: { show: false } },
            yaxis: { lines: { show: true } }
        },
        xaxis: {
            categories: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
            labels: { style: { colors: '#5B6B82', fontSize: '10px' } },
            axisBorder: { show: false },
            axisTicks: { show: false }
        },
        yaxis: {
            labels: { style: { colors: '#5B6B82', fontSize: '10px' } }
        },
        tooltip: {
            theme: 'light',
            y: { formatter: function (val) { return val + " opportunities"; } }
        }
    };

    const chart = new ApexCharts(document.querySelector("#opportunitiesApexChart"), options);
    chart.render();
});
</script>