<?php
/**
 * SHIPMENT / WAYBILL MODAL
 * Ang content at initial values ay galing sa shipment_controller.php:
 *   - $shipment_form_lead  (closed_won inquiry na pinili via ?shipment_for=)
 *   - option lists, helpers, at flash messages
 *
 * Ang submit ay AJAX papuntang POST /api/sales/shipments/sender
 * (hawak ito ng shipment_modal.js, kapareho ng quote_modal.js pattern).
 */
$shipment_form_lead = $shipment_form_lead ?? null;

$package_type_options      = $package_type_options ?? ['DOX', 'PARCEL'];
$parcel_size_options       = $parcel_size_options ?? ['Small', 'Medium', 'Large'];
$transport_mode_options    = $transport_mode_options ?? ['AIR', 'LAND', 'SEA'];
$delivery_speed_options    = $delivery_speed_options ?? ['SAME_DAY', 'NEXT_DAY', '3_5_DAYS'];
$handling_terms_options    = $handling_terms_options ?? ['DDP', 'NON_DDP', 'ADD', 'ED', 'CI'];
$declared_currency_options = $declared_currency_options ?? ['PHP', 'USD', 'EUR'];

$lead     = is_array($shipment_form_lead) ? $shipment_form_lead : null;
$lead_id  = $lead['id'] ?? '';
$lead_code = $lead['inquiry_code'] ?? ($lead_id !== '' ? 'INQ-' . substr($lead_id, 0, 8) : '');
$lead_company  = $lead['company_name'] ?? '';
$lead_contact  = $lead['contact_person'] ?? '';
$lead_email    = $lead['email'] ?? '';
$lead_phone    = $lead['phone_number'] ?? ($lead['phone'] ?? '');
$lead_pickup_address  = $lead['pickup_address'] ?? '';
$lead_pickup_datetime = $lead['pickup_datetime'] ?? '';
$lead_cargo    = $lead['cargo_details'] ?? ($lead['initial_inquiry_text'] ?? '');
$lead_value    = $lead['estimated_amount'] ?? ($lead['estimated_price'] ?? 0);

// Preview ng shipper reference mula sa inquiry code (e.g. INQ-1002 -> INQ-1002-REF).
$shipper_ref_preview = '';
if ($lead_code !== '') {
    $code_upper = strtoupper($lead_code);
    $shipper_ref_preview = preg_match('/-REF$/', $code_upper) ? $code_upper : $code_upper . '-REF';
}

// Default transport mode base sa service type ng inquiry.
$service_type = strtolower((string) ($lead['service_type'] ?? ''));
$default_transport = 'AIR';
if (strpos($service_type, 'sea') !== false) {
    $default_transport = 'SEA';
} elseif (
    strpos($service_type, 'land') !== false ||
    strpos($service_type, 'ftl') !== false ||
    strpos($service_type, 'ltl') !== false
) {
    $default_transport = 'LAND';
}

$pickup_label = $lead_pickup_datetime
    ? date('M d, Y • h:i A', strtotime($lead_pickup_datetime))
    : 'None';

$auto_open = ($lead_id !== '');

// Helper: safe display para sa summary values.
$show = function ($value) {
    $value = is_scalar($value) ? trim((string) $value) : '';
    return $value !== ''
        ? htmlspecialchars($value)
        : '<span class="text-[var(--color-text-muted)] italic">None</span>';
};

$input_class = 'w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 placeholder-slate-400 focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 transition-all';
$label_class = 'block text-[11px] font-bold text-slate-600 mb-1';
?>

<!-- SHIPMENT / WAYBILL MODAL -->
<div id="shipmentModal" role="dialog" aria-modal="true" aria-label="Convert inquiry to shipment"
     data-auto-open="<?= $auto_open ? '1' : '0' ?>"
     class="fixed inset-0 z-50 hidden items-center justify-center p-4">

    <!-- Backdrop -->
    <div class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm" onclick="closeShipmentModal()"></div>

    <!-- Panel -->
    <div class="relative bg-white rounded-2xl shadow-2xl w-full max-w-3xl max-h-[92vh] flex flex-col border border-slate-100 overflow-hidden">

        <!-- HEADER -->
        <div class="flex items-start justify-between gap-4 px-6 py-4 border-b border-slate-100 bg-slate-50/60">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-2xl bg-indigo-50 border border-indigo-100 text-[var(--color-accent-500)] flex items-center justify-center text-lg">
                    <i class="fa-solid fa-truck-fast"></i>
                </div>
                <div>
                    <h3 class="text-base font-bold text-slate-900">Convert Closed-Won Inquiry → Shipment</h3>
                    <p class="text-xs text-[var(--color-text-muted)]">
                        <span id="shipmentInquiryCode" class="font-mono font-semibold text-[var(--color-text-muted)]"><?= $show($lead_code) ?></span>
                        <span class="mx-1">•</span>
                        <span id="shipmentInquiryCompany"><?= $show($lead_company) ?></span>
                    </p>
                </div>
            </div>
            <button type="button" onclick="closeShipmentModal()"
                    class="w-8 h-8 rounded-full bg-white border border-slate-200 text-[var(--color-text-muted)] hover:text-slate-600 hover:bg-slate-50 flex items-center justify-center transition-colors">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <!-- BODY / FORM -->
        <form id="shipmentForm" method="POST" onsubmit="handleCreateShipment(event)" class="flex-1 overflow-y-auto p-6 space-y-5">

            <input type="hidden" name="action" value="create_shipment">
            <input type="hidden" name="inquiry_id" id="shipmentInquiryId" value="<?= htmlspecialchars($lead_id) ?>">

            <!-- INLINE RESULT BANNERS -->
            <div id="shipmentFormError"
                 class="hidden flex items-start gap-2.5 p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs">
                <i class="fa-solid fa-triangle-exclamation mt-0.5"></i>
                <span id="shipmentFormErrorText"></span>
            </div>

            <div id="shipmentFormSuccess"
                 class="hidden flex items-start gap-2.5 p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs">
                <i class="fa-solid fa-circle-check mt-0.5"></i>
                <span id="shipmentFormSuccessText"></span>
            </div>

            <!-- SHIPPER SUMMARY (read-only, galing sa inquiry) -->
            <div class="rounded-2xl border border-slate-200 bg-slate-50/60 p-4">
                <p class="text-[10px] font-bold uppercase tracking-wider text-[var(--color-text-muted)] mb-3">Shipper / Inquiry Summary</p>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                    <div>
                        <span class="block text-[10px] font-semibold text-[var(--color-text-muted)] uppercase">Company</span>
                        <span class="font-semibold text-slate-800"><?= $show($lead_company) ?></span>
                    </div>
                    <div>
                        <span class="block text-[10px] font-semibold text-[var(--color-text-muted)] uppercase">Contact Person</span>
                        <span class="font-semibold text-slate-800"><?= $show($lead_contact) ?></span>
                    </div>
                    <div>
                        <span class="block text-[10px] font-semibold text-[var(--color-text-muted)] uppercase">Email</span>
                        <span class="font-semibold text-slate-800 break-all"><?= $show($lead_email) ?></span>
                    </div>
                    <div>
                        <span class="block text-[10px] font-semibold text-[var(--color-text-muted)] uppercase">Phone</span>
                        <span class="font-semibold text-slate-800"><?= $show($lead_phone) ?></span>
                    </div>
                    <div class="sm:col-span-2">
                        <span class="block text-[10px] font-semibold text-[var(--color-text-muted)] uppercase">Pickup Address</span>
                        <span class="font-semibold text-slate-800"><?= $show($lead_pickup_address) ?></span>
                    </div>
                    <div>
                        <span class="block text-[10px] font-semibold text-[var(--color-text-muted)] uppercase">Pickup Date &amp; Time</span>
                        <span class="font-semibold text-slate-800"><?= $show($pickup_label) ?></span>
                    </div>
                    <div>
                        <span class="block text-[10px] font-semibold text-[var(--color-text-muted)] uppercase">Cargo Details</span>
                        <span class="font-semibold text-slate-800"><?= $show($lead_cargo) ?></span>
                    </div>
                </div>
            </div>

            <!-- CONSIGNMENT -->
            <div class="space-y-3">
                <h4 class="text-xs font-bold text-slate-800 flex items-center gap-2">
                    <i class="fa-solid fa-barcode text-indigo-500"></i> Consignment &amp; Reference
                </h4>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="<?= $label_class ?>">Consignment Note Number</label>
                        <div class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-mono text-slate-600">
                            Auto-generated on save
                        </div>
                    </div>
                    <div>
                        <label class="<?= $label_class ?>">Shipper Reference</label>
                        <div class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-mono text-slate-600">
                            <?= $shipper_ref_preview !== '' ? htmlspecialchars($shipper_ref_preview) : 'Auto-generated from inquiry code' ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- CONSIGNEE -->
            <div class="space-y-3">
                <h4 class="text-xs font-bold text-slate-800 flex items-center gap-2">
                    <i class="fa-solid fa-user-tag text-indigo-500"></i> Consignee (Receiver) Details
                </h4>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="<?= $label_class ?>">Company Name <span class="text-rose-500">*</span></label>
                        <input type="text" name="consignee_company_name" id="consignee_company_name"
                               placeholder="Receiver company" required
                               class="<?= $input_class ?>">
                    </div>
                    <div>
                        <label class="<?= $label_class ?>">Contact Person</label>
                        <input type="text" name="consignee_contact_person" placeholder="Receiver contact"
                               class="<?= $input_class ?>">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="<?= $label_class ?>">Address <span class="text-rose-500">*</span></label>
                        <textarea name="consignee_address" id="consignee_address" rows="2"
                                  placeholder="Complete delivery address" required
                                  class="<?= $input_class ?>"></textarea>
                    </div>
                    <div>
                        <label class="<?= $label_class ?>">City</label>
                        <input type="text" name="consignee_city" class="<?= $input_class ?>">
                    </div>
                    <div>
                        <label class="<?= $label_class ?>">State / Province</label>
                        <input type="text" name="consignee_state" class="<?= $input_class ?>">
                    </div>
                    <div>
                        <label class="<?= $label_class ?>">Country</label>
                        <input type="text" name="consignee_country" class="<?= $input_class ?>">
                    </div>
                    <div>
                        <label class="<?= $label_class ?>">ZIP Code</label>
                        <input type="text" name="consignee_zip_code" class="<?= $input_class ?>">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="<?= $label_class ?>">Telephone</label>
                        <input type="text" name="consignee_telephone" placeholder="+63 900 000 0000"
                               class="<?= $input_class ?>">
                    </div>
                </div>
            </div>

            <!-- PACKAGE & CARGO -->
            <div class="space-y-3">
                <h4 class="text-xs font-bold text-slate-800 flex items-center gap-2">
                    <i class="fa-solid fa-box-open text-indigo-500"></i> Package &amp; Cargo Details
                </h4>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="<?= $label_class ?>">Package Type</label>
                        <select name="package_type" class="<?= $input_class ?>">
                            <?php foreach ($package_type_options as $option): ?>
                                <option value="<?= htmlspecialchars($option) ?>" <?= $option === 'PARCEL' ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($option) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="<?= $label_class ?>">Parcel Size</label>
                        <select name="parcel_size" class="<?= $input_class ?>">
                            <option value="">Select size</option>
                            <?php foreach ($parcel_size_options as $option): ?>
                                <option value="<?= htmlspecialchars($option) ?>"><?= htmlspecialchars($option) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="<?= $label_class ?>">Declared Value</label>
                        <input type="number" step="0.01" min="0" name="declared_value"
                               value="<?= (float) $lead_value > 0 ? htmlspecialchars((string) (float) $lead_value) : '' ?>"
                               placeholder="0.00" class="<?= $input_class ?>">
                    </div>
                    <div>
                        <label class="<?= $label_class ?>">Declared Currency</label>
                        <select name="declared_currency" class="<?= $input_class ?>">
                            <?php foreach ($declared_currency_options as $option): ?>
                                <option value="<?= htmlspecialchars($option) ?>" <?= $option === 'PHP' ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($option) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="<?= $label_class ?>">Dimensions (cm)</label>
                        <input type="text" name="dimensions_cms" placeholder="10x20x30"
                               class="<?= $input_class ?>">
                    </div>
                    <div>
                        <label class="<?= $label_class ?>">Quantity</label>
                        <input type="number" min="1" step="1" name="quantity" value="1"
                               class="<?= $input_class ?>">
                    </div>
                    <div>
                        <label class="<?= $label_class ?>">Chargeable Weight (kg)</label>
                        <input type="number" step="0.01" min="0" name="chargeable_weight"
                               placeholder="0.00" class="<?= $input_class ?>">
                    </div>
                </div>
            </div>

            <!-- SERVICE & DELIVERY -->
            <div class="space-y-3">
                <h4 class="text-xs font-bold text-slate-800 flex items-center gap-2">
                    <i class="fa-solid fa-route text-indigo-500"></i> Service &amp; Delivery Options
                </h4>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="<?= $label_class ?>">Transport Mode</label>
                        <select name="transport_mode" class="<?= $input_class ?>">
                            <?php foreach ($transport_mode_options as $option): ?>
                                <option value="<?= htmlspecialchars($option) ?>" <?= $option === $default_transport ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($option) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="<?= $label_class ?>">Delivery Speed</label>
                        <select name="delivery_speed" class="<?= $input_class ?>">
                            <?php foreach ($delivery_speed_options as $option): ?>
                                <option value="<?= htmlspecialchars($option) ?>" <?= $option === 'NEXT_DAY' ? 'selected' : '' ?>>
                                    <?= htmlspecialchars(str_replace('_', ' ', $option)) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="<?= $label_class ?>">Handling Terms</label>
                        <select name="handling_terms" class="<?= $input_class ?>">
                            <option value="">Select terms</option>
                            <?php foreach ($handling_terms_options as $option): ?>
                                <option value="<?= htmlspecialchars($option) ?>"><?= htmlspecialchars($option) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="<?= $label_class ?>">Notes</label>
                        <textarea name="notes" rows="2" placeholder="Special instructions or delivery notes..."
                                  class="<?= $input_class ?>"></textarea>
                    </div>
                </div>
            </div>

            <!-- FOOTER -->
            <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-100">
                <button type="button" onclick="closeShipmentModal()"
                        class="px-4 py-2.5 rounded-xl border border-slate-200 text-slate-600 text-xs font-bold hover:bg-slate-50 transition active:scale-95">
                    Cancel
                </button>
                <button type="submit" id="shipmentSubmitBtn"
                        class="px-5 py-2.5 rounded-xl bg-[var(--color-accent-600)] text-white text-xs font-bold shadow-sm hover:bg-indigo-700 transition active:scale-95 inline-flex items-center gap-2">
                    <i class="fa-solid fa-truck-fast"></i>
                    <span>Create Shipment</span>
                </button>
                <button type="button" id="shipmentDoneBtn"
                        class="hidden px-5 py-2.5 rounded-xl bg-emerald-600 text-white text-xs font-bold shadow-sm hover:bg-emerald-700 transition active:scale-95"
                        onclick="window.location.href='my_leads.php'">
                    Done
                </button>
            </div>
        </form>
    </div>
</div>

<script src="../../../assets/js/sales_agent/shipment_modal.js"></script>