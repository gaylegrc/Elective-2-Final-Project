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
