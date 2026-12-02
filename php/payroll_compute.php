<?php
/**
 * payroll_compute.php - used by the GROSS INCOME / NET INCOME buttons of the
 * Payroll page. Receives the number boxes (POST) and answers with JSON.
 */
require_once __DIR__ . '/session_init.php';
require_once __DIR__ . '/payroll_calc.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'message' => 'Your session has expired. Please log in again.']);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'message' => 'Invalid request.']);
    exit;
}

list($inputs, $error) = payroll_read_inputs($_POST);
if ($error !== null) {
    echo json_encode(['ok' => false, 'message' => $error]);
    exit;
}
echo json_encode(['ok' => true, 'values' => payroll_compute($inputs)]);
