<?php
// Controller ang bahala sa pag-fetch ng tickets, metrics, at status updates.
require_once '../../controllers/super_admin/ticket_controller.php';

$page_title = "Customer Tickets · PRIORITY HANDLING";

include_once '../../includes/header.php';
?>

<!-- SIDEBAR INCLUDE -->
<?php include_once '../../includes/sidebar.php'; ?>

<!-- MAIN CONTENT AREA -->
<main class="flex-1 overflow-y-auto bg-[var(--color-canvas)] p-6 lg:p-8">

  <!-- TOP HEADER -->
  <?php include_once '../../components/top_header.php'; ?>

  <!-- FLASH ALERTS (mula sa ticket_controller PRG handler) -->
  <?php if (!empty($ticket_success)): ?>
    <div class="mb-6 p-4 rounded-xl text-xs font-semibold flex items-center gap-2 bg-emerald-50 border border-emerald-200 text-emerald-700">
      <i class="fa-solid fa-circle-check"></i>
      <span><?= htmlspecialchars($ticket_success) ?></span>
    </div>
  <?php endif; ?>
  <?php if (!empty($ticket_error)): ?>
    <div class="mb-6 p-4 rounded-xl text-xs font-semibold flex items-center gap-2 bg-rose-50 border border-rose-200 text-rose-700">
      <i class="fa-solid fa-triangle-exclamation"></i>
      <span><?= htmlspecialchars($ticket_error) ?></span>
    </div>
  <?php endif; ?>

  <!-- KPI CARDS STRIP -->
  <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">

    <!-- Total Tickets -->
    <div class="fs-kpi">
      <div class="flex items-center justify-between mb-3">
        <span class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">Total Tickets</span>
        <div class="w-8 h-8 bg-blue-50 text-[var(--color-accent-500)] rounded-lg flex items-center justify-center text-xs">
          <i class="fa-solid fa-ticket-simple"></i>
        </div>
      </div>
      <h3 class="text-xl font-extrabold text-slate-900"><?= (int) $total_tickets ?></h3>
      <p class="text-[11px] text-slate-500 mt-1">All customer tickets</p>
    </div>

    <!-- Pending Account -->
    <div class="fs-kpi">
      <div class="flex items-center justify-between mb-3">
        <span class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">Pending Account</span>
        <div class="w-8 h-8 bg-amber-50 text-amber-600 rounded-lg flex items-center justify-center text-xs">
          <i class="fa-solid fa-hourglass-half"></i>
        </div>
      </div>
      <h3 class="text-xl font-extrabold text-slate-900"><?= (int) $for_account_count ?></h3>
      <p class="text-[11px] text-amber-600 mt-1 font-medium">Waiting for portal account</p>
    </div>

    <!-- Accounts Created -->
    <div class="fs-kpi">
      <div class="flex items-center justify-between mb-3">
        <span class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">Accounts Created</span>
        <div class="w-8 h-8 bg-emerald-50 text-emerald-600 rounded-lg flex items-center justify-center text-xs">
          <i class="fa-solid fa-user-check"></i>
        </div>
      </div>
      <h3 class="text-xl font-extrabold text-slate-900"><?= (int) $created_count ?></h3>
      <p class="text-[11px] text-emerald-600 mt-1 font-medium">Portal accounts provisioned</p>
    </div>

    <!-- Urgent / Near Pickup -->
    <div class="fs-kpi">
      <div class="flex items-center justify-between mb-3">
        <span class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">Urgent Pickups</span>
        <div class="w-8 h-8 bg-rose-50 text-rose-600 rounded-lg flex items-center justify-center text-xs">
          <i class="fa-solid fa-triangle-exclamation"></i>
        </div>
      </div>
      <h3 class="text-xl font-extrabold text-rose-600"><?= (int) $urgent_count ?></h3>
      <p class="text-[11px] text-slate-500 mt-1">Pickup within 3 days or overdue</p>
    </div>

  </div>

  <!-- FILTER PILLS -->
  <div class="flex items-center gap-2 mb-6">
    <button type="button" data-filter-pill onclick="filterTickets('all', this)"
      class="fs-btn fs-btn--primary fs-btn--sm">
      All (<?= (int) $total_tickets ?>)
    </button>
    <button type="button" data-filter-pill onclick="filterTickets('for_account', this)"
      class="fs-btn fs-btn--secondary fs-btn--sm">
      Pending Account (<?= (int) $for_account_count ?>)
    </button>
    <button type="button" data-filter-pill onclick="filterTickets('created', this)"
      class="fs-btn fs-btn--secondary fs-btn--sm">
      Created (<?= (int) $created_count ?>)
    </button>
    <button type="button" data-filter-pill onclick="filterTickets('inactive', this)"
      class="fs-btn fs-btn--secondary fs-btn--sm">
      Inactive (<?= (int) $inactive_count ?>)
    </button>
  </div>

  <!-- TABLE CONTAINER CARD -->
  <div class="fs-card overflow-hidden">

    <!-- CARD HEADER -->
    <div class="fs-card__head flex items-center justify-between">
      <div>
        <h2 class="text-base font-semibold text-[var(--color-text)]">Customer tickets</h2>
        <p class="text-xs text-[var(--color-text-muted)] mt-0.5">Tickets waiting for customer portal account creation</p>
      </div>
      <button type="button" onclick="window.location.reload()" class="text-xs font-bold text-[var(--color-accent-500)] hover:text-indigo-800 flex items-center gap-1.5 transition-colors">
        <i class="fa-solid fa-rotate-right"></i> Refresh List
      </button>
    </div>

    <!-- DATA TABLE -->
    <div class="overflow-x-auto">
      <table class="fs-table">
        <!-- TABLE HEADER -->
        <thead class="fs-thead">
          <tr>
            <th>Company / Lead</th>
            <th>Contact Email</th>
            <th>Pickup Countdown</th>
            <th>Status</th>
            <th class="text-center">Action</th>
          </tr>
        </thead>

        <!-- TABLE BODY -->
        <tbody class="text-sm">
          <?php if (empty($tickets)): ?>
            <tr>
              <td colspan="5" class="fs-td py-12 text-center text-[var(--color-text-muted)]">
                <i class="fa-solid fa-circle-check text-2xl mb-2 text-emerald-500 block"></i>
                No customer tickets found.
              </td>
            </tr>
          <?php else: ?>
            <?php foreach ($tickets as $ticket): ?>
              <?php
                $ticketId      = $ticket['id'] ?? '';
                $contactPerson = $ticket['contact_person'] ?? 'Client Contact';
                $nameParts     = explode(' ', trim($contactPerson));
                $firstName     = $nameParts[0] ?? '';
                $lastName      = count($nameParts) > 1 ? end($nameParts) : '';
                $companyName   = $ticket['company_name'] ?? 'Individual Client';
                $email         = $ticket['email'] ?? 'N/A';
                $phone         = $ticket['phone_number'] ?? '';
                $status        = $ticket['ticket_status'] ?? '';
                $pickupISO     = $ticket['pickup_datetime'] ?? $ticket['pickup_date'] ?? '';
                $isUrgent      = !empty($ticket['is_urgent']);
              ?>
              <tr class="hover:bg-slate-50/80 transition-colors" data-ticket-row data-status="<?= htmlspecialchars($status) ?>">

                <!-- COMPANY / LEAD -->
                <td class="fs-td">
                  <div class="flex items-center gap-2.5">
                    <span class="w-2 h-2 rounded-full <?= $isUrgent ? 'bg-rose-500 animate-pulse' : 'bg-emerald-500' ?> shrink-0"></span>
                    <div>
                      <div class="font-bold text-slate-900"><?= htmlspecialchars($companyName) ?></div>
                      <div class="text-[11px] text-[var(--color-text-muted)]">Contact: <?= htmlspecialchars($contactPerson) ?></div>
                    </div>
                  </div>
                </td>

                <!-- EMAIL -->
                <td class="fs-td font-medium">
                  <?= htmlspecialchars($email) ?>
                </td>

                <!-- PICKUP COUNTDOWN -->
                <td class="fs-td">
                  <?php if (!empty($pickupISO)): ?>
                    <span class="pickup-timer inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-bold transition-all shadow-sm bg-slate-100 text-slate-600 border border-slate-200"
                          data-pickup="<?= htmlspecialchars($pickupISO) ?>">
                      <i class="fa-solid fa-spinner fa-spin text-[9px]"></i> Loading...
                    </span>
                  <?php else: ?>
                    <span class="text-[var(--color-text-muted)]">N/A</span>
                  <?php endif; ?>
                </td>

                <!-- STATUS BADGE -->
                <td class="fs-td">
                  <span class="fs-badge <?= getTicketStatusBadge($status) ?>">
                    <?= htmlspecialchars(ucwords(str_replace('_', ' ', $status ?: 'unknown'))) ?>
                  </span>
                </td>

                <!-- ACTION -->
                <td class="fs-td">
                  <div class="flex items-center justify-center gap-2">

                    <!-- CREATE ACCOUNT (for_account lamang) -->
                    <?php if ($status === 'for_account'): ?>
                      <button
                        type="button"
                        onclick='openCreateModal(<?= json_encode([
                          "ticket_id" => $ticketId,
                          "email" => $email,
                          "company_name" => $companyName
                        ], JSON_HEX_APOS) ?>)'
                        class="px-4 py-2 bg-[var(--color-accent-600)] hover:bg-[var(--color-accent-700)] text-white font-bold rounded-xl text-xs transition-all shadow-sm active:scale-95 inline-flex items-center gap-1.5">
                        <i class="fa-solid fa-user-plus text-[11px]"></i> Create Account
                      </button>
                    <?php endif; ?>

                    <!-- STATUS UPDATE (dinederetso sa ticket_controller PRG handler) -->
                    <form method="post" class="inline-flex items-center">
                      <input type="hidden" name="action" value="update_ticket_status">
                      <input type="hidden" name="ticket_id" value="<?= htmlspecialchars($ticketId) ?>">
                      <select name="ticket_status" onchange="this.form.submit()"
                        class="px-2.5 py-2 bg-slate-100 hover:bg-slate-200 text-slate-600 font-bold rounded-xl text-xs border border-slate-200 focus:outline-none focus:border-indigo-500 transition-all cursor-pointer">
                        <?php foreach ($ticket_status_options as $opt): ?>
                          <option value="<?= htmlspecialchars($opt) ?>" <?= $opt === $status ? 'selected' : '' ?>>
                            <?= htmlspecialchars(ucwords(str_replace('_', ' ', $opt))) ?>
                          </option>
                        <?php endforeach; ?>
                      </select>
                    </form>

                  </div>
                </td>

              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

  </div>

</main>

<!-- CREATE CUSTOMER ACCOUNT MODAL -->
<div id="accountModal" class="fixed inset-0 z-50 hidden bg-slate-900/40 backdrop-blur-sm flex items-center justify-center p-4">
  <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-slate-100 transform transition-all">

    <!-- MODAL HEADER -->
    <div class="flex items-center justify-between pb-4 mb-4 border-b border-slate-100">
      <div>
        <h3 class="text-lg font-black text-slate-900 italic">Create Portal Account</h3>
        <p class="text-xs text-[var(--color-text-muted)]">Generate customer login credentials</p>
      </div>
      <button type="button" onclick="closeCreateModal()" class="text-[var(--color-text-muted)] hover:text-slate-600 text-sm">
        <i class="fa-solid fa-xmark"></i>
      </button>
    </div>

    <!-- FORM -->
    <form id="createAccountForm" onsubmit="submitCreateAccount(event)">
      <input type="hidden" id="modal_ticket_id" name="ticket_id">

      <div class="space-y-3.5 text-xs">

        <div>
          <label class="block font-bold text-slate-700 mb-1">Email Address</label>
          <input type="email" id="modal_email" name="email" readonly class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-slate-600 font-semibold focus:outline-none">
        </div>

        <div>
          <label class="block font-bold text-slate-700 mb-1">Company Name</label>
          <input type="text" id="modal_company_name" name="company_name" readonly class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-slate-600 font-semibold focus:outline-none">
        </div>

        <div>
          <div class="flex items-center justify-between mb-1">
            <label class="block font-bold text-slate-700">Generated Password</label>
            <button type="button" onclick="generatePassword()" class="text-[10px] font-bold text-[var(--color-accent-500)] hover:underline">Auto Generate</button>
          </div>
          <input type="text" id="modal_password" name="password" required class="w-full px-3.5 py-2.5 bg-white border border-slate-200 rounded-xl font-mono text-[var(--color-accent-500)] font-bold focus:outline-none focus:border-indigo-500">
        </div>

      </div>

      <!-- MODAL ACTIONS -->
      <div class="mt-6 flex items-center justify-end gap-3 pt-4 border-t border-slate-100">
        <button type="button" onclick="closeCreateModal()" class="px-4 py-2.5 text-xs font-bold text-slate-500 hover:text-slate-700 transition-colors">
          Cancel
        </button>
        <button type="submit" id="submitBtn" class="px-5 py-2.5 bg-[var(--color-accent-600)] hover:bg-[var(--color-accent-700)] text-white font-bold rounded-xl text-xs transition-all shadow-md inline-flex items-center gap-2">
          <span>Create Account</span>
          <i class="fa-solid fa-arrow-right text-[10px]"></i>
        </button>
      </div>

    </form>

  </div>
</div>

<!-- FILTER PILL LOGIC -->
<script>
  function filterTickets(status, btn) {
    document.querySelectorAll('[data-ticket-row]').forEach(row => {
      const show = status === 'all' || row.getAttribute('data-status') === status;
      row.classList.toggle('hidden', !show);
    });

    document.querySelectorAll('[data-filter-pill]').forEach(pill => {
      pill.className = 'fs-btn fs-btn--secondary fs-btn--sm';
    });

    btn.className = 'px-5 py-2 bg-[var(--color-accent-600)] text-white rounded-full text-xs font-bold shadow-sm shadow-indigo-200';
  }
</script>

<!-- JAVASCRIPT LOGIC FOR COUNTDOWN ENGINE -->
<script src="../../../assets/js/admin/countdown.js"></script>

<!-- SUPER ADMIN TICKET MODAL LOGIC -->
<script src="../../../assets/js/super_admin/tickets.js"></script>

<!-- FOOTER INCLUDE -->
<?php include_once '../../includes/footer.php'; ?>
