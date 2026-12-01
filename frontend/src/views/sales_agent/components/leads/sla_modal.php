<?php
/**
 * SLA CONTRACT MODAL
 *
 * Binubuksan mula sa lead drawer kapag pinili ang "SLA" sa Contract Type.
 * Ang submit ay dumadaan sa frontend controller:
 *   frontend/src/controllers/sales_agent/sla_route.php  (action=create_sla)
 * na siyang tumatawag sa backend:
 *   POST /api/sales/sla/contract
 *
 * Existing-contract check at template list ay kinukuha via AJAX sa
 * sla_modal.js (GET /api/sales/sla/check/{inquiry_id} at
 * GET /api/sales/sla-templates/?active_only=true).
 */
$sla_today     = date('Y-m-d');
$sla_next_year = date('Y-m-d', strtotime('+1 year'));

$input_class = 'w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 placeholder-slate-400 focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 transition-all';
$label_class = 'block text-[11px] font-bold text-slate-600 mb-1';
?>

<!-- SLA CONTRACT MODAL -->
<div id="slaModal" role="dialog" aria-modal="true" aria-label="SLA contract"
     class="fixed inset-0 z-[60] hidden items-center justify-center p-4">

    <!-- Backdrop -->
    <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm" onclick="closeSlaModal()"></div>

    <!-- Panel -->
    <div class="relative bg-white rounded-2xl shadow-2xl w-full max-w-4xl max-h-[92vh] flex flex-col border border-slate-100 overflow-hidden">

        <!-- HEADER -->
        <div class="flex items-start justify-between gap-4 px-6 py-4 border-b border-slate-100 bg-slate-50/60">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-2xl bg-indigo-50 border border-indigo-100 text-[var(--color-accent-500)] flex items-center justify-center text-lg">
                    <i class="fa-solid fa-file-contract"></i>
                </div>
                <div>
                    <h3 class="text-base font-bold text-slate-900">Service Level Agreement (SLA)</h3>
                    <p class="text-xs text-[var(--color-text-muted)]">
                        <span id="slaInquiryCode" class="font-mono font-semibold text-[var(--color-text-muted)]">—</span>
                        <span class="mx-1">•</span>
                        <span id="slaInquiryCompany">—</span>
                    </p>
                </div>
            </div>
            <button type="button" onclick="closeSlaModal()"
                    class="w-8 h-8 rounded-full bg-white border border-slate-200 text-[var(--color-text-muted)] hover:text-slate-600 hover:bg-slate-50 flex items-center justify-center transition-colors">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <!-- BODY -->
        <div class="flex-1 overflow-y-auto">

            <!-- 1. LOADING STATE -->
            <div id="slaLoadingState" class="p-12 text-center">
                <div class="w-10 h-10 rounded-full border-2 border-[var(--color-border)] border-t-[var(--color-accent-600)] animate-spin mx-auto mb-3"></div>
                <p class="text-xs font-semibold text-slate-500">Checking existing SLA contract...</p>
            </div>

            <!-- 2. ERROR STATE -->
            <div id="slaErrorState" class="hidden p-10 text-center">
                <div class="w-12 h-12 rounded-2xl bg-rose-50 text-rose-500 flex items-center justify-center mx-auto mb-3">
                    <i class="fa-solid fa-triangle-exclamation text-lg"></i>
                </div>
                <h4 class="text-sm font-bold text-slate-800">Hindi ma-check ang SLA contract</h4>
                <p id="slaErrorText" class="text-xs text-slate-500 mt-1 max-w-md mx-auto"></p>
                <button type="button" onclick="retrySlaCheck()"
                        class="inline-flex items-center gap-2 mt-4 px-4 py-2 bg-[var(--color-accent-600)] hover:bg-[var(--color-accent-700)] text-white rounded-xl text-xs font-bold transition active:scale-95">
                    <i class="fa-solid fa-rotate-right text-[11px]"></i> Retry
                </button>
            </div>

            <!-- 3. EXISTING CONTRACT (READ-ONLY) -->
            <div id="slaExistingState" class="hidden p-6 space-y-4">
                <div class="flex items-start gap-3 p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-700">
                    <i class="fa-solid fa-circle-check mt-0.5"></i>
                    <div>
                        <p class="text-xs font-bold">Existing SLA contract found</p>
                        <p class="text-[11px] text-emerald-600 mt-0.5">Naka-lock ang creation para hindi makagawa ng duplicate.</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                    <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-3">
                        <span class="block text-[10px] font-semibold text-[var(--color-text-muted)] uppercase">Contract No</span>
                        <span id="slaExistingContractNo" class="font-mono font-bold text-slate-800">—</span>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-3">
                        <span class="block text-[10px] font-semibold text-[var(--color-text-muted)] uppercase">Status</span>
                        <span id="slaExistingStatus" class="font-bold text-slate-800 capitalize">—</span>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-3">
                        <span class="block text-[10px] font-semibold text-[var(--color-text-muted)] uppercase">Created</span>
                        <span id="slaExistingCreated" class="font-bold text-slate-800">—</span>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-3">
                        <span class="block text-[10px] font-semibold text-[var(--color-text-muted)] uppercase">PDF</span>
                        <span id="slaExistingPdf" class="font-bold text-slate-800 break-all">—</span>
                    </div>
                </div>

                <div class="flex justify-end pt-2">
                    <button type="button" onclick="closeSlaModal()"
                            class="px-5 py-2.5 rounded-xl bg-[var(--color-accent-600)] text-white text-xs font-bold hover:bg-slate-800 transition active:scale-95">
                        Close
                    </button>
                </div>
            </div>

            <!-- 4. CREATE FORM -->
            <form id="slaForm" method="POST" class="hidden p-6 space-y-5">
                <input type="hidden" name="action" value="create_sla">
                <input type="hidden" name="inquiry_id" id="slaInquiryId" value="">

                <!-- CONTRACT BASICS -->
                <div class="space-y-3">
                    <h4 class="text-xs font-bold text-slate-800 flex items-center gap-2">
                        <i class="fa-solid fa-file-signature text-indigo-500"></i> Contract Basics
                    </h4>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="<?= $label_class ?>">SLA Template (optional)</label>
                            <select name="template_id" id="slaTemplateSelect" class="<?= $input_class ?>">
                                <option value="">Manual / No template</option>
                            </select>
                        </div>
                        <div>
                            <label class="<?= $label_class ?>">Start Date <span class="text-rose-500">*</span></label>
                            <input type="date" name="start_date" id="slaStartDate"
                                   value="<?= htmlspecialchars($sla_today) ?>" required class="<?= $input_class ?>">
                        </div>
                        <div>
                            <label class="<?= $label_class ?>">End Date <span class="text-rose-500">*</span></label>
                            <input type="date" name="end_date" id="slaEndDate"
                                   value="<?= htmlspecialchars($sla_next_year) ?>" required class="<?= $input_class ?>">
                        </div>
                        <div>
                            <label class="<?= $label_class ?>">Notice Days</label>
                            <input type="number" min="0" name="notice_days" value="30" class="<?= $input_class ?>">
                        </div>
                        <div class="flex items-center gap-2 pt-5">
                            <input type="checkbox" name="auto_renew" id="slaAutoRenew" value="1" checked
                                   class="w-4 h-4 rounded border-slate-300 text-[var(--color-accent-500)] focus:ring-indigo-500">
                            <label for="slaAutoRenew" class="text-xs font-semibold text-slate-600">Auto-renew contract</label>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="<?= $label_class ?>">SLA Reason</label>
                            <textarea name="sla_reason" id="slaReasonInput" rows="2"
                                      placeholder="Reason for requesting an SLA..."
                                      class="<?= $input_class ?>"></textarea>
                        </div>
                    </div>
                </div>

                <!-- ROUTE & COMMERCIAL -->
                <div class="space-y-3">
                    <h4 class="text-xs font-bold text-slate-800 flex items-center gap-2">
                        <i class="fa-solid fa-route text-indigo-500"></i> Route &amp; Commercial Terms
                    </h4>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="<?= $label_class ?>">Transport Mode <span class="text-rose-500">*</span></label>
                            <select name="mode" id="slaMode" required class="<?= $input_class ?>">
                                <option value="AIR">AIR</option>
                                <option value="LAND">LAND</option>
                                <option value="SEA">SEA</option>
                            </select>
                        </div>
                        <div>
                            <label class="<?= $label_class ?>">Currency</label>
                            <select name="currency" class="<?= $input_class ?>">
                                <option value="PHP">PHP</option>
                                <option value="USD">USD</option>
                                <option value="EUR">EUR</option>
                            </select>
                        </div>
                        <div>
                            <label class="<?= $label_class ?>">Origin <span class="text-rose-500">*</span></label>
                            <input type="text" name="origin" id="slaOrigin" required
                                   placeholder="Origin" class="<?= $input_class ?>">
                        </div>
                        <div>
                            <label class="<?= $label_class ?>">Destination <span class="text-rose-500">*</span></label>
                            <input type="text" name="destination" id="slaDestination" required
                                   placeholder="Destination" class="<?= $input_class ?>">
                        </div>
                        <div>
                            <label class="<?= $label_class ?>">Rate <span class="text-rose-500">*</span></label>
                            <input type="number" step="0.01" min="0" name="rate" id="slaRate" required
                                   placeholder="0.00" class="<?= $input_class ?>">
                        </div>
                        <div>
                            <label class="<?= $label_class ?>">Rate Basis <span class="text-rose-500">*</span></label>
                            <input type="text" name="rate_basis" id="slaRateBasis" value="per kg" required
                                   placeholder="e.g. per kg, per shipment" class="<?= $input_class ?>">
                        </div>
                        <div>
                            <label class="<?= $label_class ?>">Fuel Surcharge (%)</label>
                            <input type="number" step="0.01" min="0" name="fuel_surcharge_pct"
                                   placeholder="Optional" class="<?= $input_class ?>">
                        </div>
                        <div>
                            <label class="<?= $label_class ?>">Payment Terms <span class="text-rose-500">*</span></label>
                            <input type="text" name="payment_terms" id="slaPaymentTerms" value="NET 30" required
                                   placeholder="e.g. NET 30" class="<?= $input_class ?>">
                        </div>
                    </div>
                </div>

                <!-- PERFORMANCE METRICS -->
                <div class="space-y-3">
                    <h4 class="text-xs font-bold text-slate-800 flex items-center gap-2">
                        <i class="fa-solid fa-gauge-high text-indigo-500"></i> Performance Metrics
                    </h4>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                        <div>
                            <label class="<?= $label_class ?>">Transit Days <span class="text-rose-500">*</span></label>
                            <input type="number" min="1" name="transit_days" value="3" required class="<?= $input_class ?>">
                        </div>
                        <div>
                            <label class="<?= $label_class ?>">Pickup Window (hrs) <span class="text-rose-500">*</span></label>
                            <input type="number" min="1" name="pickup_window_hours" value="4" required class="<?= $input_class ?>">
                        </div>
                        <div>
                            <label class="<?= $label_class ?>">On-Time Target (%) <span class="text-rose-500">*</span></label>
                            <input type="number" step="0.01" min="0" max="100" name="ontime_target_pct" value="95" required class="<?= $input_class ?>">
                        </div>
                        <div>
                            <label class="<?= $label_class ?>">Tracking Interval (hrs) <span class="text-rose-500">*</span></label>
                            <input type="number" min="1" name="tracking_interval_hours" value="12" required class="<?= $input_class ?>">
                        </div>
                        <div>
                            <label class="<?= $label_class ?>">Claims Response (hrs) <span class="text-rose-500">*</span></label>
                            <input type="number" min="1" name="claims_response_hours" value="48" required class="<?= $input_class ?>">
                        </div>
                        <div>
                            <label class="<?= $label_class ?>">Late Credit (%/day) <span class="text-rose-500">*</span></label>
                            <input type="number" step="0.01" min="0" max="100" name="late_credit_pct_per_day" value="1" required class="<?= $input_class ?>">
                        </div>
                        <div>
                            <label class="<?= $label_class ?>">Credit Cap (%) <span class="text-rose-500">*</span></label>
                            <input type="number" step="0.01" min="0" max="100" name="credit_cap_pct" value="10" required class="<?= $input_class ?>">
                        </div>
                        <div>
                            <label class="<?= $label_class ?>">Liability Limit (%) <span class="text-rose-500">*</span></label>
                            <input type="number" step="0.01" min="0" max="100" name="liability_limit_pct" value="100" required class="<?= $input_class ?>">
                        </div>
                    </div>
                </div>

                <!-- FOOTER -->
                <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-100">
                    <button type="button" onclick="closeSlaModal()"
                            class="px-4 py-2.5 rounded-xl border border-slate-200 text-slate-600 text-xs font-bold hover:bg-slate-50 transition active:scale-95">
                        Cancel
                    </button>
                    <button type="submit" id="slaSubmitBtn"
                            class="px-5 py-2.5 rounded-xl bg-[var(--color-accent-600)] text-white text-xs font-bold shadow-sm hover:bg-indigo-700 transition active:scale-95 inline-flex items-center gap-2">
                        <i class="fa-solid fa-file-contract"></i>
                        <span>Create SLA Contract</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="../../../assets/js/sales_agent/sla_modal.js"></script>