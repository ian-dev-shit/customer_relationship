<?php

require_once '../../controllers/sales_agent/dashboard_controller.php';

$page_title = "Sales Agent Dashboard · PRIORITY HANDLING";

include_once '../../includes/header.php';
?>

<!-- SIDEBAR INCLUDE -->
<?php include_once '../../includes/sidebar.php'; ?>

<!-- MAIN CONTENT AREA -->
<main class="flex-1 overflow-y-auto bg-[var(--color-canvas)] p-6 lg:p-8">

    <!-- TOP HEADER & NAVBAR -->
    <?php include_once '../../components/top_header.php'; ?>

    <!-- PAGE HEADING -->
    <div class="mb-8">
        <h1 class="fs-page-title">Sales dashboard &amp; pipeline</h1>
        <p class="fs-page-sub">Welcome back, <?php echo htmlspecialchars($_SESSION['first_name'] ?? 'Agent'); ?>. Here is your live pipeline and performance.</p>
    </div>

    <!-- INCLUDE KPI CARDS COMPONENT -->
    <?php include_once 'components/dashboard/kpi_cards.php'; ?>

    <!-- INCLUDE KANBAN BOARD COMPONENT -->
    <?php include_once 'components/dashboard/kanban_board.php'; ?>

</main>

<!-- FOOTER INCLUDE -->
<?php include_once '../../includes/footer.php'; ?>

<!-- SALES AGENT CUSTOM JS -->
<script src="../../../assets/js/sales_agent/kanban.js"></script>