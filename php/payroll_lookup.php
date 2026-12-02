<?php
/**
 * payroll_lookup.php - employee lookup used by the SEARCH button of the Payroll
 * page and of the User Account page.
 * GET ?emp=<employee number>  ->  JSON with the employee's information.
 */
require_once __DIR__ . '/session_init.php';
require_once __DIR__ . '/db_connect.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['found' => false, 'message' => 'Your session has expired. Please log in again.']);
    exit;
}

$emp = trim((string)(isset($_GET['emp']) ? $_GET['emp'] : ''));
if ($emp === '' || !preg_match('/^[A-Za-z0-9-]{1,20}$/', $emp)) {
    echo json_encode(['found' => false]);
    exit;
}

$stmt = $conn->prepare(
    'SELECT employee_number, first_name, middle_name, last_name, suffix, civil_status,
            qualified_dependents_status, employee_status, designation, department,
            paydate, picture_path
       FROM employees WHERE employee_number = ? LIMIT 1'
);
$stmt->bind_param('s', $emp);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$row) {
    echo json_encode(['found' => false]);
    exit;
}

// Photo: only send it when the file really exists
$photo = '../images/default_avatar.svg';
$rel = (string)$row['picture_path'];
if ($rel !== '' && strpos($rel, 'images/employees/') === 0 && is_file(__DIR__ . '/../' . $rel)) {
    $photo = '../' . $rel;
}

echo json_encode([
    'found'    => true,
    'employee' => [
        'employee_number' => $row['employee_number'],
        'first_name'      => (string)$row['first_name'],
        'middle_name'     => (string)$row['middle_name'],
        'last_name'       => (string)$row['last_name'],
        'suffix'          => (string)$row['suffix'],
        'civil_status'    => (string)$row['civil_status'],
        'qualified_dependents_status' => (string)$row['qualified_dependents_status'],
        'employee_status' => (string)$row['employee_status'],
        'designation'     => (string)$row['designation'],
        'department'      => (string)$row['department'],
        'paydate'         => (string)$row['paydate'],
        'photo'           => $photo,
    ],
]);
