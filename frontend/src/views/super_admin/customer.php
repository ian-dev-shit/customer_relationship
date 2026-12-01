<?php
$page_title = "Customer Accounts · SwiftFreight";

include_once '../../includes/header.php';
require_once '../../helpers/api_helper.php';

// Fetch Customer Accounts mula sa FastAPI endpoint
$customers_res  = make_api_request('/api/v1/admin/customer-accounts', 'GET');

// Handle single-wrapped or double-wrapped JSON response
$raw_list       = $customers_res['data'] ?? [];
$customers_list = isset($raw_list['data']) && is_array($raw_list['data']) ? $raw_list['data'] : $raw_list;

if (!is_array($customers_list)) {
    $customers_list = [];
}

// Command-palette search lands here with ?search=...
$search_query = trim((string) ($_GET['search'] ?? ''));
if ($search_query !== '') {
    $needle = strtolower($search_query);
    $customers_list = array_values(array_filter($customers_list, function ($customer) use ($needle) {
        $haystack = strtolower(implode(' ', [
            $customer['first_name'] ?? '',
            $customer['last_name'] ?? '',
            $customer['full_name'] ?? '',
            $customer['email'] ?? '',
            $customer['company_name'] ?? '',
        ]));
        return strpos($haystack, $needle) !== false;
    }));
}

$total_customers = count($customers_list);
?>

<!-- SIDEBAR INCLUDE -->
<?php include_once '../../includes/sidebar.php'; ?>

<!-- MAIN CONTENT AREA -->
<main class="flex-1 overflow-y-auto bg-[var(--color-canvas)] p-6 lg:p-8">

  <!-- TOP HEADER -->
  <?php include_once '../../components/top_header.php'; ?>

  <!-- FILTER PILLS -->
  <div class="mb-6 flex flex-wrap items-center gap-2">
    <button class="fs-btn fs-btn--primary fs-btn--sm">
      All accounts (<?= $total_customers ?>)
    </button>
    <?php if ($search_query !== ''): ?>
      <span class="fs-badge fs-badge--neutral fs-badge--plain">Search: “<?= htmlspecialchars($search_query) ?>”</span>
      <a href="customer.php" class="fs-btn fs-btn--ghost fs-btn--sm no-underline">
        <i class="fa-solid fa-rotate-left text-[11px]" aria-hidden="true"></i> Clear
      </a>
    <?php endif; ?>
  </div>

  <!-- TABLE CONTAINER CARD -->
  <div class="fs-card overflow-hidden">
    
    <!-- CARD HEADER -->
    <div class="fs-card__head flex items-center justify-between">
      <div>
        <h2 class="text-base font-semibold text-[var(--color-text)]">Customer accounts</h2>
        <p class="mt-0.5 text-xs text-[var(--color-text-muted)]">List of created portal accounts for clients</p>
      </div>
      <button type="button" onclick="window.location.reload()" class="fs-btn fs-btn--ghost fs-btn--sm">
        <i class="fa-solid fa-rotate-right"></i> Refresh List
      </button>
    </div>

    <!-- DATA TABLE -->
    <div class="overflow-x-auto">
      <table class="fs-table">
        <!-- TABLE HEADER -->
        <thead class="fs-thead">
          <tr>
            <th>Customer / Company</th>
            <th>Email Address</th>
            <th>Account Status</th>
            <th class="text-center">Action</th>
          </tr>
        </thead>

        <!-- TABLE BODY -->
        <tbody class="text-sm">
          <?php if (empty($customers_list)): ?>
            <tr>
              <td colspan="4" class="py-12 text-center text-[var(--color-text-muted)]">
                <i class="fa-solid fa-users-slash text-2xl mb-2 text-slate-300 block"></i>
                No customer accounts created yet.
              </td>
            </tr>
          <?php else: ?>
            <?php foreach ($customers_list as $user): ?>
              <?php 
                $firstName = $user['first_name'] ?? '';
                $lastName  = $user['last_name'] ?? '';
                $fullName  = trim("$firstName $lastName");

                if (empty($fullName)) {
                    $fullName = $user['full_name'] ?? 'Customer';
                }

                $email     = $user['email'] ?? 'N/A';
                $company   = !empty($user['company_name']) ? $user['company_name'] : 'Individual Client';
                $phone     = $user['phone_number'] ?? 'N/A';
                $createdAt = !empty($user['created_at']) ? date('M d, Y h:i A', strtotime($user['created_at'])) : 'N/A';
              ?>
              <tr>
                
                <!-- CUSTOMER / COMPANY -->
                <td class="fs-td">
                  <div class="flex items-center gap-3">
                    <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full border border-[var(--color-border)] bg-[var(--color-accent-050)] text-xs font-bold uppercase text-[var(--color-accent-500)]">
                      <?= !empty($fullName) ? substr($fullName, 0, 1) : 'C' ?>
                    </div>
                    <div>
                      <div class="font-semibold text-[var(--color-text)]"><?= htmlspecialchars($fullName) ?></div>
                      <div class="text-[11px] text-[var(--color-text-muted)]"><?= htmlspecialchars($company) ?></div>
                    </div>
                  </div>
                </td>

                <!-- EMAIL -->
                <td class="fs-td font-medium">
                  <?= htmlspecialchars($email) ?>
                </td>

                <!-- STATUS -->
                <td class="fs-td">
                  <span class="fs-badge fs-badge--success">
                    Active portal
                  </span>
                </td>

                <!-- ACTION BUTTON -->
                <td class="fs-td text-center">
                  <button 
                    type="button" 
                    onclick='viewCustomerDetails(<?= json_encode([
                      "first_name" => $firstName,
                      "last_name" => $lastName,
                      "email" => $email,
                      "company_name" => $company,
                      "phone_number" => $phone,
                      "created_at" => $createdAt
                    ]) ?>)'
                    class="fs-btn fs-btn--secondary fs-btn--sm">
                    <i class="fa-solid fa-eye text-[10px]" aria-hidden="true"></i> View details
                  </button>
                </td>

              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

  </div>

</main>

<!-- VIEW DETAILS MODAL -->
<div id="viewDetailsModal" class="fixed inset-0 z-50 hidden bg-slate-900/40 backdrop-blur-sm flex items-center justify-center p-4 transition-all">
  <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-slate-100 animate-in fade-in zoom-in-95 duration-200">
    
    <!-- MODAL HEADER -->
    <div class="flex items-center justify-between pb-4 border-b border-slate-100">
      <div class="flex items-center gap-3">
        <div class="w-10 h-10 rounded-2xl bg-indigo-50 border border-indigo-100 text-[var(--color-accent-500)] flex items-center justify-center text-lg font-bold">
          <i class="fa-solid fa-address-card"></i>
        </div>
        <div>
          <h3 class="text-base font-bold text-slate-900">Customer Details</h3>
          <p class="text-xs text-[var(--color-text-muted)]">Portal Account Information</p>
        </div>
      </div>
      <button type="button" onclick="closeDetailsModal()" class="w-8 h-8 rounded-full bg-slate-50 text-[var(--color-text-muted)] hover:text-slate-600 hover:bg-slate-100 flex items-center justify-center transition-colors">
        <i class="fa-solid fa-xmark"></i>
      </button>
    </div>

    <!-- MODAL BODY -->
    <div class="py-5 space-y-3.5">
      
      <!-- FIRST NAME & LAST NAME -->
      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="text-[10px] font-bold uppercase tracking-wider text-[var(--color-text-muted)] block mb-1">First Name</label>
          <div id="modal_first_name" class="text-xs font-bold text-slate-800 bg-slate-50 p-2.5 rounded-xl border border-slate-100">--</div>
        </div>
        <div>
          <label class="text-[10px] font-bold uppercase tracking-wider text-[var(--color-text-muted)] block mb-1">Last Name</label>
          <div id="modal_last_name" class="text-xs font-bold text-slate-800 bg-slate-50 p-2.5 rounded-xl border border-slate-100">--</div>
        </div>
      </div>

      <!-- EMAIL -->
      <div>
        <label class="text-[10px] font-bold uppercase tracking-wider text-[var(--color-text-muted)] block mb-1">Email Address</label>
        <div id="modal_email" class="text-xs font-semibold text-slate-800 bg-slate-50 p-2.5 rounded-xl border border-slate-100 flex items-center gap-2">
          <i class="fa-regular fa-envelope text-[var(--color-text-muted)]"></i>
          <span>--</span>
        </div>
      </div>

      <!-- COMPANY NAME -->
      <div>
        <label class="text-[10px] font-bold uppercase tracking-wider text-[var(--color-text-muted)] block mb-1">Company Name</label>
        <div id="modal_company" class="text-xs font-semibold text-slate-800 bg-slate-50 p-2.5 rounded-xl border border-slate-100 flex items-center gap-2">
          <i class="fa-solid fa-building text-[var(--color-text-muted)]"></i>
          <span>--</span>
        </div>
      </div>

      <!-- PHONE NUMBER & CREATED AT -->
      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="text-[10px] font-bold uppercase tracking-wider text-[var(--color-text-muted)] block mb-1">Phone Number</label>
          <div id="modal_phone" class="text-xs font-semibold text-slate-800 bg-slate-50 p-2.5 rounded-xl border border-slate-100 flex items-center gap-1.5">
            <i class="fa-solid fa-phone text-[var(--color-text-muted)] text-[10px]"></i>
            <span>--</span>
          </div>
        </div>
        <div>
          <label class="text-[10px] font-bold uppercase tracking-wider text-[var(--color-text-muted)] block mb-1">Date Created</label>
          <div id="modal_created_at" class="text-xs font-semibold text-slate-800 bg-slate-50 p-2.5 rounded-xl border border-slate-100 flex items-center gap-1.5">
            <i class="fa-regular fa-calendar-check text-[var(--color-text-muted)] text-[10px]"></i>
            <span>--</span>
          </div>
        </div>
      </div>

    </div>

    <!-- MODAL FOOTER -->
    <div class="pt-4 border-t border-slate-100 flex justify-end">
      <button 
        type="button" 
        onclick="closeDetailsModal()" 
        class="px-5 py-2.5 bg-[var(--color-accent-600)] hover:bg-[var(--color-accent-700)] text-white text-xs font-bold rounded-xl transition-all active:scale-95">
        Close
      </button>
    </div>

  </div>
</div>

<!-- JAVASCRIPT -->
<script src="../../../assets/js/view.js"></script>

<!-- FOOTER INCLUDE -->
<?php include_once '../../includes/footer.php'; ?>