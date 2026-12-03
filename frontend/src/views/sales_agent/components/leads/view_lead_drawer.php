<!-- RIGHT DRAWER: LEAD DETAILS & MANAGEMENT -->
<div id="viewModal" class="fixed inset-0 z-50 hidden" role="dialog" aria-modal="true" aria-labelledby="modalCompany">

  <!-- Backdrop -->
  <div class="absolute inset-0 bg-slate-900/40 backdrop-blur-sm" onclick="closeViewModal()"></div>

  <!-- Drawer Panel -->
  <div class="lm-panel absolute inset-y-0 right-0 flex w-screen max-w-md flex-col border-l border-[var(--color-border)] bg-[var(--color-surface)] shadow-2xl">

    <!-- HEADER: identity + current state -->
    <div class="border-b border-[var(--color-border)] px-6 py-4">
      <div class="flex items-center justify-between gap-3">
        <div class="flex min-w-0 items-center gap-3">
          <div id="modalAvatar" class="flex h-10 w-10 shrink-0 items-center justify-center rounded-[var(--radius-md)] bg-[var(--color-brand-700)] text-sm font-bold text-white shadow-sm">--</div>
          <div class="min-w-0">
            <h3 class="truncate text-base font-semibold text-[var(--color-text)]" id="modalCompany">Company Name</h3>
            <p class="font-mono text-xs text-[var(--color-text-muted)]" id="modalCode">INQ-CODE</p>
          </div>
        </div>
        <button type="button" onclick="closeViewModal()" class="fs-icon-btn" aria-label="Close lead details">
          <i class="fa-solid fa-xmark text-lg" aria-hidden="true"></i>
        </button>
      </div>

      <div class="mt-3 flex flex-wrap items-center gap-2">
        <span id="modalStatusBadge" class="fs-badge fs-badge--info">New inquiry</span>
        <span id="modalSlaBadge" class="fs-badge fs-badge--neutral">No date</span>
      </div>

      <div class="mt-3">
        <label class="fs-label" for="modalStatusSelect">Update status</label>
        <select id="modalStatusSelect" class="fs-select" aria-label="Lead status">
          <option value="new_inquiry">New inquiry</option>
          <option value="qualifying">Qualifying</option>
          <option value="quote_sent">Quote sent</option>
          <option value="negotiation">Negotiation</option>
          <option value="closed_won">Closed won</option>
          <option value="closed_lost">Closed lost</option>
        </select>
      </div>
    </div>

    <!-- PIPELINE STEPPER -->
    <div class="border-b border-[var(--color-border)] bg-[var(--color-surface)] px-6 py-3">
      <div class="flex items-center justify-between gap-1">
        <div class="lm-step text-center" data-stage="new_inquiry">
          <div class="lm-dot mx-auto text-xs"><i class="fa-solid fa-seedling"></i></div>
          <div class="lm-label mt-1 text-[11px] font-medium text-[var(--color-text-muted)]">New</div>
        </div>
        <div class="lm-step text-center" data-stage="qualifying">
          <div class="lm-dot mx-auto text-xs"><i class="fa-solid fa-magnifying-glass"></i></div>
          <div class="lm-label mt-1 text-[11px] font-medium text-[var(--color-text-muted)]">Qualify</div>
        </div>
        <div class="lm-step text-center" data-stage="quote_sent">
          <div class="lm-dot mx-auto text-xs"><i class="fa-solid fa-file-invoice-dollar"></i></div>
          <div class="lm-label mt-1 text-[11px] font-medium text-[var(--color-text-muted)]">Quote</div>
        </div>
        <div class="lm-step text-center" data-stage="negotiation">
          <div class="lm-dot mx-auto text-xs"><i class="fa-solid fa-handshake"></i></div>
          <div class="lm-label mt-1 text-[11px] font-medium text-[var(--color-text-muted)]">Negotiate</div>
        </div>
        <div class="lm-step text-center" data-stage="closed_won">
          <div class="lm-dot mx-auto text-xs"><i class="fa-solid fa-trophy"></i></div>
          <div class="lm-label mt-1 text-[11px] font-medium text-[var(--color-text-muted)]">Won</div>
        </div>
        <div class="lm-step text-center" data-stage="closed_lost">
          <div class="lm-dot mx-auto text-xs"><i class="fa-solid fa-xmark"></i></div>
          <div class="lm-label mt-1 text-[11px] font-medium text-[var(--color-text-muted)]">Lost</div>
        </div>
      </div>
    </div>

    <!-- BODY -->
    <div class="flex-1 overflow-y-auto px-6 py-5 space-y-6">

      <!-- SUMMARY CHIPS -->
      <div class="grid grid-cols-3 gap-2">
        <div class="rounded-xl border border-slate-100 bg-slate-50/50 p-2.5 text-center">
          <span class="block text-[9px] font-semibold tracking-wider text-[var(--color-text-muted)] uppercase">Service</span>
          <span id="modalService" class="block mt-0.5 truncate text-xs font-semibold text-slate-700">--</span>
        </div>
        <div class="rounded-xl border border-slate-100 bg-slate-50/50 p-2.5 text-center">
          <span class="block text-[9px] font-semibold tracking-wider text-[var(--color-text-muted)] uppercase">Route</span>
          <span id="modalRoute" class="block mt-0.5 truncate text-xs font-semibold text-slate-700">--</span>
        </div>
        <div class="rounded-xl border border-emerald-100 bg-emerald-50/30 p-2.5 text-center">
          <span class="block text-[9px] font-semibold tracking-wider text-emerald-600/70 uppercase">Value</span>
          <span id="modalValueChip" class="block mt-0.5 truncate text-xs font-bold text-emerald-600">&#8369;0.00</span>
        </div>
      </div>

      <!-- CONTACT DETAILS -->
      <div class="space-y-2 rounded-2xl border border-slate-100 bg-slate-50/30 p-3.5 text-xs">
        <div class="flex items-center justify-between text-slate-600 py-1">
          <span class="text-[var(--color-text-muted)]">Contact Person</span>
          <span class="font-semibold text-slate-800" id="modalContact">--</span>
        </div>
        <div class="flex items-center justify-between text-slate-600 py-1 border-t border-slate-100">
          <span class="text-[var(--color-text-muted)]">Email</span>
          <span class="font-semibold text-slate-800 truncate max-w-[200px]" id="modalEmail">--</span>
        </div>
        <div class="flex items-center justify-between text-slate-600 py-1 border-t border-slate-100">
          <span class="text-[var(--color-text-muted)]">Phone</span>
          <span class="font-semibold text-slate-800" id="modalPhone">--</span>
        </div>
        <div class="flex items-center justify-between text-slate-600 py-1 border-t border-slate-100">
          <span class="text-[var(--color-text-muted)]">Platform</span>
          <span class="font-semibold text-slate-800" id="modalPlatform">--</span>
        </div>
        <div class="flex items-center justify-between text-slate-600 py-1 border-t border-slate-100">
          <span class="text-[var(--color-text-muted)]">Handling Type</span>
          <span class="font-semibold text-slate-800" id="modalHandling">--</span>
        </div>
        <div class="flex items-center justify-between text-slate-600 py-1 border-t border-slate-100">
          <span class="text-[var(--color-text-muted)]">Service</span>
          <span class="font-semibold text-slate-800" id="modalServices">--</span>
        </div>
      </div>

      <!-- DIRECT ACTIONS -->
      <a id="drawerEmailBtn" href="#" target="_blank" rel="noopener"
         class="fs-btn fs-btn--secondary w-full no-underline">
        <i class="fa-solid fa-envelope text-[var(--color-accent-500)]" aria-hidden="true"></i> Email client
      </a>

      <hr class="border-[var(--color-border)]">

      <!-- UPDATE STATUS & DETAILS -->
      <form id="statusUpdateForm" onsubmit="handleStatusUpdate(event)" class="space-y-4">
        <input type="hidden" id="modalLeadId" value="">

        <!-- CONTRACT DETAILS -->
        <div class="space-y-3 rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-accent-050)] p-3.5">
          <span class="block text-xs font-semibold text-[var(--color-brand-400)]"><i class="fa-solid fa-file-contract mr-1" aria-hidden="true"></i> Contract details</span>
          <div>
            <label class="fs-label">Contract Type</label>
            <select id="modalContractTypeSelect"
                    class="fs-select">
              <option value="standard_tc">Standard T&amp;C</option>
              <option value="sla">SLA</option>
            </select>
          </div>
          <div id="slaReasonField" class="hidden">
            <label class="fs-label">SLA Reason</label>
            <textarea id="modalSlaReasonInput" rows="2" placeholder="Reason for SLA..."
                      class="fs-textarea"></textarea>
          </div>
        </div>

        <div>
          <label class="fs-label">Agreed Price / Quote (&#8369;)</label>
          <input type="number" step="0.01" id="modalPriceInput" placeholder="0.00"
                 class="fs-input fs-num">
        </div>

        <div>
          <label class="fs-label">Cargo Details</label>
          <textarea id="modalCargo" name="cargo_details" rows="2" placeholder="Cargo description..."
                    class="fs-textarea"></textarea>
        </div>

        <!-- PICKUP DETAILS (shows only when status = closed_won) -->
        <div id="pickupFieldsSection" class="hidden space-y-3 rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-accent-050)] p-3.5">
          <span class="block text-xs font-semibold text-[var(--color-brand-400)]"><i class="fa-solid fa-truck-ramp-box mr-1" aria-hidden="true"></i> Pickup details</span>
          <div>
            <label class="fs-label">Pickup Address</label>
            <textarea id="modalPickupAddress" name="pickup_address" rows="2" placeholder="Enter complete pickup address..."
                      class="fs-textarea"></textarea>
          </div>
          <div>
            <label class="fs-label">Pickup Date &amp; Time</label>
            <input type="datetime-local" id="modalPickupDateTime" name="pickup_datetime"
                   class="fs-input">
          </div>
        </div>

        </form>

    </div>

    <!-- STICKY FOOTER: primary action always reachable -->
    <div class="flex items-center justify-end gap-2 border-t border-[var(--color-border)] bg-[var(--color-surface)] px-6 py-3">
      <button type="button" onclick="closeViewModal()" class="fs-btn fs-btn--ghost">Cancel</button>
      <button type="submit" form="statusUpdateForm" class="fs-btn fs-btn--primary">
        <i class="fa-solid fa-floppy-disk text-[11px]" aria-hidden="true"></i> Save changes
      </button>
    </div>
  </div>
</div>
