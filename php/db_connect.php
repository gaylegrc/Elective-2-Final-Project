<?php
/**
 * db_connect.php - MySQL connection for Asheury Rose Music Store.
 *
 * Usage in any page/handler:
 *     require_once __DIR__ . '/../php/db_connect.php';   // from /pages
 *     $conn->prepare(...);
 *
 * Local XAMPP defaults are below. On AWS, either edit the fallback values
 * or set the DB_HOST / DB_USER / DB_PASS / DB_NAME environment variables
 * so real credentials never need to be committed to GitHub.
 */

$db_host = getenv('DB_HOST') ?: 'localhost';
$db_user = getenv('DB_USER') ?: 'root';
$db_pass = getenv('DB_PASS') !== false ? getenv('DB_PASS') : '';
$db_name = getenv('DB_NAME') ?: 'asheury_rose_db';
$db_port = (int)(getenv('DB_PORT') ?: 3306);

// Throw exceptions on MySQL errors so they can be caught and prompted.
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = new mysqli($db_host, $db_user, $db_pass, $db_name, $db_port);
    $conn->set_charset('utf8mb4');
} catch (mysqli_sql_exception $e) {
    http_response_code(500);
    // Show a friendly message; keep the technical detail in the server log.
    error_log('DB connection failed: ' . $e->getMessage());
    die('Database connection failed. Please check php/db_connect.php settings.');
}
