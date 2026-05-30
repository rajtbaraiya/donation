<?php
/**
 * Global Configuration and Core Helper File
 */

// Start session if not already active
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Set Default Timezone to Indian Standard Time (IST) for college placement contexts
date_default_timezone_set('Asia/Kolkata');

// App Constants
define('APP_NAME', 'Share&Care');
define('APP_TAGLINE', 'Donation & Reuse Platform for Clothes and Household Items');
define('BASE_URL', '/donation/'); // Relative to xampp htdocs

// Security Headers
header("X-Frame-Options: DENY");
header("X-Content-Type-Options: nosniff");
header("X-XSS-Protection: 1; mode=block");

/**
 * Sanitize User Inputs for XSS Prevention
 * @param string|null $data
 * @return string
 */
function sanitize($data) {
    if ($data === null) return '';
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

/**
 * Secure Session Validation with Timeout
 */
$timeout_duration = 1800; // 30 minutes
if (isset($_SESSION['LAST_ACTIVITY'])) {
    if (time() - $_SESSION['LAST_ACTIVITY'] > $timeout_duration) {
        session_unset();
        session_destroy();
        header("Location: " . BASE_URL . "public/login.php?msg=session_expired");
        exit;
    }
}
$_SESSION['LAST_ACTIVITY'] = time();

/**
 * Generate CSRF Token if not set
 */
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

/**
 * Verify CSRF Token
 * @param string $token
 * @return bool
 */
function verify_csrf($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Format date nicely
 * @param string $date
 * @return string
 */
function format_date($date) {
    return date('d M Y', strtotime($date));
}

/**
 * Format datetime nicely
 * @param string $datetime
 * @return string
 */
function format_datetime($datetime) {
    return date('d M Y, h:i A', strtotime($datetime));
}

/**
 * Generate a standard placeholder if a profile image doesn't exist
 * @param string|null $pic
 * @return string
 */
function get_profile_pic($pic) {
    if (empty($pic) || $pic === 'default_user.png') {
        return BASE_URL . "assets/images/default_user.png"; // We will also support dynamic fallback avatar in UI
    }
    return BASE_URL . "uploads/profiles/" . $pic;
}
?>
