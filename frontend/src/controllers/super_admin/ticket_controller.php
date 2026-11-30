<?php
// Iwasan ang "session already started" notice kapag kasama ng ibang controller.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../../helpers/api_helper.php';

// Siguraduhing naka-login at tamang role ang super admin
if (!isset($_SESSION["access_token"]) || !in_array($_SESSION["role"] ?? '', ['super_admin'])) {
    header("Location: ../../../login.php");
    exit();
}

$token = $_SESSION["access_token"];

// Headers para sa API request patungong FastAPI
$headers = [
    'Authorization: Bearer ' . $token
];

$ticket_error   = null;
$ticket_success = null;

// 1. Ipakita ang na-flash na mensahe mula sa naunang request (PRG pattern)
if (!empty($_SESSION['ticket_flash'])) {
    $ticket_success = $_SESSION['ticket_flash']['success'] ?? null;
    $ticket_error   = $_SESSION['ticket_flash']['error'] ?? null;
    unset($_SESSION['ticket_flash']);
}

/**
 * Helper: i-extract ang readable na error detail mula sa FastAPI response.
 */
if (!function_exists('ticketErrorDetail')) {
    function ticketErrorDetail($response, $fallback = 'Ticket request failed.')
    {
        $detail = $response['data']['detail'] ?? $response['error'] ?? $fallback;
        return is_array($detail) ? json_encode($detail) : $detail;
    }
}

/**
 * Helper: status badge styles (kapareho ng getLeadStatusBadge() / getShipmentStatusBadge()).
 */
if (!function_exists('getTicketStatusBadge')) {
    function getTicketStatusBadge($status)
    {
        switch (strtolower(trim((string) $status))) {
            case 'for_account':
                return 'bg-amber-100 text-amber-700 border-amber-200';
            case 'created':
                return 'bg-emerald-100 text-emerald-700 border-emerald-200';
            case 'inactive':
                return 'bg-slate-100 text-slate-600 border-slate-200';
            default:
                return 'bg-slate-100 text-slate-700 border-slate-200';
        }
    }
}

// 2. Kunin ang lahat ng customer tickets
//    Endpoint: GET /api/super-admin/tickets/
//    Double-wrapped ang response: ['data']['data'] (success / count / data)
$tickets_response = make_api_request('/api/super-admin/tickets/', 'GET', null, false, $headers);
$tickets = ($tickets_response['status_code'] == 200)
    ? ($tickets_response['data']['data'] ?? [])
    : [];

if (!is_array($tickets)) {
    $tickets = [];
}

if ($tickets_response['status_code'] != 200) {
    $ticket_error = $ticket_error
        ?? ticketErrorDetail($tickets_response, 'Could not load customer tickets. Please try again.');
}

// 3. Derived metrics — walang stats endpoint sa ticket_router.py kaya dito kinakalkula.
$total_tickets = count($tickets);

$for_account_tickets = array_values(array_filter($tickets, function ($t) {
    return ($t['ticket_status'] ?? '') === 'for_account';
}));
$created_tickets = array_values(array_filter($tickets, function ($t) {
    return ($t['ticket_status'] ?? '') === 'created';
}));
$inactive_tickets = array_values(array_filter($tickets, function ($t) {
    return ($t['ticket_status'] ?? '') === 'inactive';
}));

$for_account_count = count($for_account_tickets);
$created_count     = count($created_tickets);
$inactive_count    = count($inactive_tickets);

// Mga urgent / malapit nang mag-expire na ticket (galing sa ticket_service)
$urgent_tickets = array_values(array_filter($tickets, function ($t) {
    return !empty($t['is_urgent']);
}));
$urgent_count = count($urgent_tickets);

// 4. Valid status options — tinitiyak ng update_ticket_status_service sa backend.
$ticket_status_options = ['for_account', 'created', 'inactive'];

// 5. POST handler: i-update ang status ng ticket (Post/Redirect/Get)
//    Endpoint: PATCH /api/super-admin/tickets/{ticket_id}/status
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && ($_POST['action'] ?? '') === 'update_ticket_status') {

    $ticket_id    = trim($_POST['ticket_id'] ?? '');
    $new_status   = trim($_POST['ticket_status'] ?? '');

    if ($ticket_id === '' || !in_array($new_status, $ticket_status_options, true)) {
        $_SESSION['ticket_flash']['error'] = 'Invalid ticket or status.';
    } else {
        $payload  = ['ticket_status' => $new_status];
        $response = make_api_request(
            '/api/super-admin/tickets/' . rawurlencode($ticket_id) . '/status',
            'PATCH',
            $payload,
            false,
            $headers
        );

        if ($response['status_code'] == 200) {
            $_SESSION['ticket_flash']['success'] = $response['data']['message']
                ?? "Ticket status successfully updated to '{$new_status}'.";
        } else {
            $_SESSION['ticket_flash']['error'] = ticketErrorDetail($response, 'Failed to update ticket status.');
        }
    }

    // I-redirect para maiwasan ang form resubmission (Post/Redirect/Get)
    $redirect = strtok($_SERVER['REQUEST_URI'] ?? '/', '?');
    header('Location: ' . $redirect);
    exit();
}
