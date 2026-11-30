<?php
/**
 * session_init.php - start the PHP session with safe cookie settings.
 * Every page that uses $_SESSION for login should require this file.
 */
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.cookie_httponly', '1');
    session_start();
}
