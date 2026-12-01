<?php
$page_title = "Audit Trail · PRIORITY HANDLING";

include_once '../../includes/header.php';
?>

<!-- SIDEBAR INCLUDE -->
<?php include_once '../../includes/sidebar.php'; ?>

<!-- MAIN CONTENT AREA -->
<main class="flex-1 overflow-y-auto bg-[var(--color-canvas)] p-6 lg:p-8">

  <!-- TOP HEADER & NAVBAR -->
  <?php include_once '../../components/top_header.php'; ?>

  <!-- PAGE HEADER & FILTERS -->
  <div class="mt-6 flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
      <div>
          <div class="flex items-center gap-3">
              <div class="flex h-10 w-10 items-center justify-center rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-accent-050)] text-[var(--color-accent-500)]">
                  <i class="fa-solid fa-list-check text-lg"></i>
              </div>
              <div>
                  <h1 class="fs-page-title">Audit trail logs</h1>
                  <p class="fs-page-sub">Track system logins and actions executed by admins, sales agents, and customers.</p>
              </div>
          </div>
      </div>

      <!-- FILTER CONTROLS -->
      <div class="flex items-center gap-3">
          <select id="roleFilter" onchange="fetchAuditLogs()" class="fs-select w-auto">
              <option value="">All Roles</option>
              <option value="super_admin">Super Admin</option>
              <option value="admin">Admin</option>
              <option value="sales_agent">Sales Agent</option>
              <option value="customer">Customer</option>
          </select>

          <button onclick="fetchAuditLogs()" class="fs-btn fs-btn--secondary fs-btn--sm">
              <i class="fa-solid fa-rotate"></i> Refresh
          </button>
      </div>
  </div>

  <!-- AUDIT LOGS TABLE CONTAINER -->
  <div class="fs-card p-6">
      <div class="overflow-x-auto">
          <table class="fs-table">
              <thead class="fs-thead">
                  <tr>
                      <th>Timestamp</th>
                      <th>User Email</th>
                      <th>Role</th>
                      <th>Action</th>
                      <th>Module</th>
                      <th>Details</th>
                  </tr>
              </thead>
              <tbody id="auditTableBody" class="text-sm">
                  <tr>
                      <td colspan="6" class="fs-td py-10 text-center text-[var(--color-text-muted)]">
                          <i class="fa-solid fa-circle-notch fa-spin text-xl mb-2"></i>
                          <p>Fetching audit logs...</p>
                      </td>
                  </tr>
              </tbody>
          </table>
      </div>
  </div>

</main>

<script src="../../../assets/js/super_admin/audith.js"></script>

<!-- FOOTER INCLUDE -->
<?php include_once '../../includes/footer.php'; ?>

