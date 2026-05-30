<?php
/**
 * Authorization Middleware Rules
 */
require_once __DIR__ . '/../config/config.php';

/**
 * Checks if the user is authenticated. If not, redirects to the login page.
 */
function check_login() {
    if (!isset($_SESSION['user_id'])) {
        $_SESSION['flash_error'] = "You must login to access this section.";
        header("Location: " . BASE_URL . "public/login.php");
        exit;
    }
}

/**
 * Restricts access to specific user roles.
 * @param array $allowed_roles - Array of role strings e.g. ['admin', 'donor']
 */
function restrict_to_roles($allowed_roles) {
    check_login();

    $user_role = $_SESSION['user_role'] ?? '';
    
    if (!in_array($user_role, $allowed_roles)) {
        $_SESSION['flash_error'] = "Access denied. You do not have permissions for this page.";
        
        // Redirect based on current user role fallback to home page
        switch ($user_role) {
            case 'admin':
                header("Location: " . BASE_URL . "dashboard/admin/analytics.php");
                break;
            case 'donor':
                header("Location: " . BASE_URL . "dashboard/donor/my-donations.php");
                break;
            case 'receiver':
                header("Location: " . BASE_URL . "dashboard/receiver/my-requests.php");
                break;
            case 'ngo':
                header("Location: " . BASE_URL . "dashboard/ngo/bulk-requests.php");
                break;
            default:
                header("Location: " . BASE_URL . "public/index.php");
        }
        exit;
    }
}

/**
 * Convenience functions
 */
function restrict_to_admin() {
    restrict_to_roles(['admin']);
}

function restrict_to_donor() {
    restrict_to_roles(['donor']);
}

function restrict_to_receiver() {
    restrict_to_roles(['receiver']);
}

function restrict_to_ngo() {
    restrict_to_roles(['ngo']);
}
?>
