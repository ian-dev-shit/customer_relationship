<?php
$page_title = "Super Admin Restrictions · PRIORITY HANDLING";

include_once '../../includes/header.php';

?>

<!-- SIDEBAR INCLUDE -->
<?php include_once '../../includes/sidebar.php'; ?>

<!-- MAIN CONTENT AREA -->
<main class="flex-1 overflow-y-auto bg-[var(--color-canvas)] p-6 lg:p-8">

  <!-- TOP HEADER & NAVBAR -->
  <?php include_once '../../components/top_header.php'; ?>
<!-- PAGE HEADER & CONTROLS -->
    <div class="mt-6 flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
        <div>
            <div class="flex items-center gap-3">
                <div class="flex h-10 w-10 items-center justify-center rounded-[var(--radius-md)] border border-[var(--status-critical-border)] bg-[var(--status-critical-bg)] text-[var(--status-critical-fg)]">
                    <i class="fa-solid fa-user-lock text-lg"></i>
                </div>
                <div>
                    <h1 class="fs-page-title">Account restrictions</h1>
                    <p class="fs-page-sub">Monitor failed login attempts and unrestrict locked staff accounts.</p>
                </div>
            </div>
        </div>

        <!-- ACTION CONTROLS -->
        <div class="flex items-center gap-3">
            <label class="inline-flex cursor-pointer items-center gap-2 rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-surface)] px-3 py-2 text-xs font-semibold text-[var(--color-text-secondary)] shadow-sm">
                <input type="checkbox" id="onlyRestrictedToggle" checked onchange="fetchRestrictedUsers()" class="rounded border-[var(--color-border-strong)] text-[var(--color-accent-500)] focus:ring-0">
                <span>Show Only Restricted</span>
            </label>

            <button onclick="fetchRestrictedUsers()" class="fs-btn fs-btn--secondary fs-btn--sm">
                <i class="fa-solid fa-rotate"></i> Refresh
            </button>
        </div>
    </div>

    <!-- ALERT NOTIFICATION BOX -->
    <div id="alertBox" class="hidden mb-6 p-4 rounded-xl text-xs font-semibold flex items-center justify-between transition-all"></div>

    <!-- RESTRICTED ACCOUNTS TABLE CONTAINER -->
    <div class="fs-card p-6">
        <div class="overflow-x-auto">
            <table class="fs-table">
                <thead class="fs-thead">
                    <tr>
                        <th>User Email</th>
                        <th class="text-center">Failed Attempts</th>
                        <th>Status</th>
                        <th>Last Attempt Date</th>
                        <th>Restricted Until</th>
                        <th class="text-center">Action</th>
                    </tr>
                </thead>
                <tbody id="restrictedTableBody" class="text-sm">
                    <tr>
                        <td colspan="6" class="fs-td py-10 text-center text-[var(--color-text-muted)]">
                            <i class="fa-solid fa-circle-notch fa-spin text-xl mb-2"></i>
                            <p>Fetching restricted accounts list...</p>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

</main>

<!-- FOOTER INCLUDE -->
<?php include_once '../../includes/footer.php'; ?>

<!-- JAVASCRIPT LOGIC -->
<script src="../../../assets/js/super_admin/restriction.js"></script>

<!-- FOOTER INCLUDE -->
<?php include_once '../../includes/footer.php'; ?>