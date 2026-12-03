<?php
/**
 * auth_check.php - put this at the very top of every page that needs a login:
 *     require_once __DIR__ . '/../php/auth_check.php';
 * Visitors who are not logged in are sent back to the Login page.
 */
require_once __DIR__ . '/session_init.php';

if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Stop the browser from showing protected pages from cache after logout
header('Cache-Control: no-store, no-cache, must-revalidate');

// ---------------------------------------------------------------------
// Role / Account Access Control
// ---------------------------------------------------------------------
$ROLE_PERMISSIONS = [
    'admin' => ['*'], // access to everything
    'hr' => [
        'admin.php',
        'home.php',
        'employee_registration.php',
        'employee_report.php',
        'coming_soon.php',
    ],
    'accountant' => [
        'admin.php',
        'home.php',
        'payroll.php',
        'payroll_report.php',
        'payroll_lookup.php',
        'payroll_compute.php',
        'coming_soon.php',
    ],
    'it' => [
        'admin.php',
        'home.php',
        'user_account.php',
        'user_account_report.php',
        'coming_soon.php',
    ],
    'cashier1' => [
        'admin.php',
        'home.php',
        'svt_page.php',
        'exo_page.php',
        'nct_page.php',
        'txt_page.php',
        'day6_page.php',
        'pos_sales_report.php',
        'coming_soon.php',
    ],
];

function current_user_role() {
    global $ROLE_PERMISSIONS;
    $userType = strtolower(trim((string)($_SESSION['user_type'] ?? '')));
    $username = strtolower(trim((string)($_SESSION['username'] ?? '')));

    if ($userType !== '' && isset($ROLE_PERMISSIONS[$userType])) {
        return $userType;
    }
    if ($username !== '' && isset($ROLE_PERMISSIONS[$username])) {
        return $username;
    }
    return $userType !== '' ? $userType : $username;
}

function can_access_file($filename) {
    global $ROLE_PERMISSIONS;
    $role = current_user_role();
    if (!isset($ROLE_PERMISSIONS[$role])) {
        return false;
    }
    $allowed = $ROLE_PERMISSIONS[$role];
    return in_array('*', $allowed, true) || in_array($filename, $allowed, true);
}

// Block direct URL navigation to pages outside the user's role
$current_file = basename($_SERVER['PHP_SELF']);
if (!can_access_file($current_file)) {
    // If an AJAX endpoint in /php/ is called without permission, return 403
    if (strpos(str_replace('\\', '/', $_SERVER['PHP_SELF']), '/php/') !== false) {
        http_response_code(403);
        header('Content-Type: application/json');
        echo json_encode(['ok' => false, 'found' => false, 'message' => 'Access denied.']);
        exit;
    }
    header('Location: home.php');
    exit;
}