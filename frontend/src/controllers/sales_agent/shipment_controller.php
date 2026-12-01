<?php
// Iwasan ang "session already started" notice kapag kasama ng ibang controller.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../../helpers/api_helper.php';

// Siguraduhing naka-login at tamang role ang sales agent
if (!isset($_SESSION["access_token"]) || !in_array($_SESSION["role"], ['sales', 'sales_agent', 'manager', 'super_admin'])) {
    header("Location: ../../../login.php");
    exit();
}

$token    = $_SESSION["access_token"];
$agent_id = $_SESSION["employee_id"] ?? '';

// Headers para sa API request patungong FastAPI
$headers = [
    'Authorization: Bearer ' . $token
];

$shipment_error   = null;
$shipment_success = null;

// 1. Ipakita ang na-flash na mensahe mula sa naunang request (PRG pattern)
if (!empty($_SESSION['shipment_flash'])) {
    $shipment_success = $_SESSION['shipment_flash']['success'] ?? null;
    $shipment_error   = $_SESSION['shipment_flash']['error'] ?? null;
    unset($_SESSION['shipment_flash']);
}

/**
 * Helper: i-extract ang readable na error detail mula sa FastAPI response.
 */
if (!function_exists('shipmentErrorDetail')) {
    function shipmentErrorDetail($response, $fallback = 'Shipment request failed.')
    {
        $detail = $response['data']['detail'] ?? $response['error'] ?? $fallback;
        return is_array($detail) ? json_encode($detail) : $detail;
    }
}

/**
 * Helper: kunin ang optional string field mula sa POST at gawing NULL kung blangko.
 * Tumutugma sa Optional[str] fields ng ShipmentCreateSchema.
 */
if (!function_exists('shipmentOptionalString')) {
    function shipmentOptionalString($key)
    {
        $value = trim((string) ($_POST[$key] ?? ''));
        return $value !== '' ? $value : null;
    }
}

/**
 * Helper: hanapin ang consignment_note_number na naka-save na sa Supabase
 * (dumadaan ito sa inquiry record na galing sa /api/sales/leads/).
 */
if (!function_exists('resolveConsignmentNoteFromInquiry')) {
    function resolveConsignmentNoteFromInquiry(array $inquiry)
    {
        foreach (['consignment_note_number', 'consignment_no', 'waybill_no', 'tracking_number'] as $key) {
            $value = trim((string) ($inquiry[$key] ?? ''));
            if ($value !== '') {
                return $value;
            }
        }
        return '';
    }
}

// 2. Tukuyin kung kailangan i-load ang closed_won inquiries:
//    - ?shipment_for=<id>  -> para sa shipment modal (galing sa leads drawer)
//    - POST create_shipment -> server-side fallback handler sa ibaba
$shipment_for = trim($_GET['shipment_for'] ?? '');
$is_create    = (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && ($_POST['action'] ?? '') === 'create_shipment');
$should_load  = ($shipment_for !== '' || $is_create);

$closed_won_leads  = [];
$closed_won_lookup = [];

if ($should_load) {
    // Endpoint: GET /api/sales/leads/?status=closed_won&limit=100
    $closed_won_response = make_api_request('/api/sales/leads/?status=closed_won&limit=100', 'GET', null, false, $headers);
    $closed_won_leads = ($closed_won_response['status_code'] == 200)
        ? ($closed_won_response['data']['data'] ?? [])
        : [];

    if ($closed_won_response['status_code'] != 200) {
        $shipment_error = $shipment_error
            ?? shipmentErrorDetail($closed_won_response, 'Could not load closed-won inquiries. Please try again.');
    }

    // Lookup map (id at inquiry_code) para mabilis hanapin ang inquiry record
    foreach ($closed_won_leads as $lead) {
        if (!empty($lead['id'])) {
            $closed_won_lookup[$lead['id']] = $lead;
        }
        if (!empty($lead['inquiry_code'])) {
            $closed_won_lookup[$lead['inquiry_code']] = $lead;
        }
    }
}

// 3. I-expose ang shipment record para sa modal kapag may ?shipment_for.
//    Fallback sa minimal record kung hindi pa umabot sa listahan ang inquiry.
$shipment_form_lead = null;
if ($shipment_for !== '') {
    $shipment_form_lead = $closed_won_lookup[$shipment_for] ?? ['id' => $shipment_for];
}

// 4. POST handler: gumawa ng shipment/waybill mula sa closed_won inquiry
//    Endpoint: POST /api/sales/shipments/sender
if (($_SERVER["REQUEST_METHOD"] ?? 'GET') === "POST" && ($_POST['action'] ?? '') === 'create_shipment') {

    // --- Required fields (tumutugma sa ShipmentCreateSchema) ---
    $inquiry_id = trim($_POST['inquiry_id'] ?? '');

    $consignee_company_name = trim($_POST['consignee_company_name'] ?? '');
    $consignee_address      = trim($_POST['consignee_address'] ?? '');

    $missing = [];
    foreach ([
        'inquiry_id'             => $inquiry_id,
        'consignee_company_name' => $consignee_company_name,
        'consignee_address'      => $consignee_address,
    ] as $field => $value) {
        if ($value === '') {
            $missing[] = $field;
        }
    }

    if (!empty($missing)) {
        $_SESSION['shipment_flash']['error'] = 'Kulang ang required fields: ' . implode(', ', $missing) . '.';
    } else {
        // Buuin ang payload na tumutugma sa ShipmentCreateSchema
        $payload = [
            'inquiry_id'               => $inquiry_id,
            // consignment_note_number at shipper_reference ay auto-generated ng backend.

            // Consignee (Receiver) Details
            'consignee_company_name'   => $consignee_company_name,
            'consignee_contact_person' => shipmentOptionalString('consignee_contact_person'),
            'consignee_address'        => $consignee_address,
            'consignee_city'           => shipmentOptionalString('consignee_city'),
            'consignee_state'          => shipmentOptionalString('consignee_state'),
            'consignee_country'        => shipmentOptionalString('consignee_country'),
            'consignee_zip_code'       => shipmentOptionalString('consignee_zip_code'),
            'consignee_telephone'      => shipmentOptionalString('consignee_telephone'),

            // Package & Cargo Details
            'package_type'             => trim($_POST['package_type'] ?? '') ?: 'PARCEL',
            'parcel_size'              => shipmentOptionalString('parcel_size'),
            'declared_value'           => (float) ($_POST['declared_value'] ?? 0),
            'declared_currency'        => trim($_POST['declared_currency'] ?? '') ?: 'PHP',
            'dimensions_cms'           => shipmentOptionalString('dimensions_cms'),
            'quantity'                 => ($_POST['quantity'] ?? '') !== ''
                ? (int) $_POST['quantity']
                : 1,
            'chargeable_weight'        => ($_POST['chargeable_weight'] ?? '') !== ''
                ? (float) $_POST['chargeable_weight']
                : null,

            // Service & Delivery Options
            'transport_mode'           => trim($_POST['transport_mode'] ?? '') ?: 'AIR',
            'delivery_speed'           => trim($_POST['delivery_speed'] ?? '') ?: 'NEXT_DAY',
            'handling_terms'           => shipmentOptionalString('handling_terms'),
            'notes'                    => shipmentOptionalString('notes'),
        ];

        $response = make_api_request('/api/sales/shipments/sender', 'POST', $payload, false, $headers);

        if (in_array($response['status_code'], [200, 201], true)) {
            $data = $response['data']['data'] ?? [];
            $note = $data['consignment_note_number'] ?? '—';
            $ref  = $data['shipper_reference'] ?? '—';
            $_SESSION['shipment_flash']['success'] = 'Shipment created successfully! Consignment No: ' . $note . ' • Shipper Ref: ' . $ref;
        } else {
            $_SESSION['shipment_flash']['error'] = shipmentErrorDetail($response, 'Failed to create shipment.');
        }
    }

    // I-redirect para maiwasan ang form resubmission (Post/Redirect/Get)
    $redirect = strtok($_SERVER['REQUEST_URI'] ?? '/', '?');
    header('Location: ' . $redirect);
    exit();
}

// 5. Derived stats para sa header stat strip (kapareho ng leads.php KPI strip pattern)
$closed_won_count = count($closed_won_leads);

// 6. Option lists para sa shipment form (galing sa ShipmentCreateSchema descriptions)
$package_type_options      = ['DOX', 'PARCEL'];
$parcel_size_options       = ['Small', 'Medium', 'Large'];
$transport_mode_options    = ['AIR', 'LAND', 'SEA'];
$delivery_speed_options    = ['SAME_DAY', 'NEXT_DAY', '3_5_DAYS'];
$handling_terms_options    = ['DDP', 'NON_DDP', 'ADD', 'ED', 'CI'];
$declared_currency_options = ['PHP', 'USD', 'EUR'];

// 7. Helper para sa status badge styles (semantic tone -> .fs-badge).
if (!function_exists('getShipmentStatusBadge')) {
    function getShipmentStatusBadge($status)
    {
        switch (strtolower(trim((string) $status))) {
            case 'delivered':
                return 'fs-badge--success';
            case 'in_transit':
            case 'in transit':
                return 'fs-badge--info';
            case 'booked':
            case 'pending':
            case 'pending_docs':
            case 'awaiting_carrier':
                return 'fs-badge--warning';
            case 'delayed':
            case 'customs_hold':
            case 'overdue':
                return 'fs-badge--critical';
            case 'cancelled':
            case 'canceled':
                return 'fs-badge--neutral';
            default:
                return 'fs-badge--neutral';
        }
    }
}

/**
 * Helper: kunin ang existing consignment_note_number para sa isang inquiry.
 * Kapaki-pakinabang para sa form/table rendering ng view.
 */
if (!function_exists('getInquiryConsignmentNote')) {
    function getInquiryConsignmentNote($inquiry_id)
    {
        global $closed_won_lookup;
        if (empty($inquiry_id) || !isset($closed_won_lookup[$inquiry_id])) {
            return '';
        }
        return resolveConsignmentNoteFromInquiry($closed_won_lookup[$inquiry_id]);
    }
}
?>