<?php
/**
 * Logout Action Handler
 */
require_once __DIR__ . '/../config/config.php';

// Unset all session variables
$_SESSION = [];

// Destroy session cookies if active
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Destroy session
session_destroy();

// Start a clean session to transmit flash message
session_start();
$_SESSION['flash_success'] = "You have been logged out successfully.";

header("Location: " . BASE_URL . "public/login.php");
exit;
?>
