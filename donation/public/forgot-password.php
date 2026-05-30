<?php
/**
 * Password Reset Flow Simulator
 */
$page_title = "Forgot Password";
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';

$error = "";
$success = "";
$step = 1;
$email = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $csrf_token = $_POST['csrf_token'] ?? '';
    
    if (!verify_csrf($csrf_token)) {
        $error = "CSRF verification failed. Security breach prevented.";
    } else {
        $database = new Database();
        $db = $database->getConnection();

        if ($action === 'check_email') {
            $email = sanitize($_POST['email']);
            if (empty($email)) {
                $error = "Please enter your email.";
            } else {
                $query = "SELECT id FROM users WHERE email = :email LIMIT 1";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':email', $email);
                $stmt->execute();

                if ($stmt->rowCount() > 0) {
                    $step = 2; // Move to update step
                    // Generate a simulated verification code
                    $_SESSION['reset_code'] = "123456";
                    $_SESSION['reset_email'] = $email;
                    $success = "Verification code simulated: <strong>123456</strong> (Offline simulator active).";
                } else {
                    $error = "No user found with that email address.";
                }
            }
        } elseif ($action === 'reset_password') {
            $email = $_SESSION['reset_email'] ?? '';
            $code = sanitize($_POST['code']);
            $new_password = $_POST['new_password'];
            $confirm_password = $_POST['confirm_password'];

            if (empty($email) || empty($code) || empty($new_password) || empty($confirm_password)) {
                $error = "Please complete all fields.";
                $step = 2;
            } elseif ($code !== ($_SESSION['reset_code'] ?? '')) {
                $error = "Incorrect verification code.";
                $step = 2;
            } elseif ($new_password !== $confirm_password) {
                $error = "Passwords do not match.";
                $step = 2;
            } elseif (strlen($new_password) < 6) {
                $error = "Password must be at least 6 characters long.";
                $step = 2;
            } else {
                $hashed_password = password_hash($new_password, PASSWORD_BCRYPT);
                
                $query = "UPDATE users SET password = :password WHERE email = :email";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':password', $hashed_password);
                $stmt->bindParam(':email', $email);
                
                if ($stmt->execute()) {
                    unset($_SESSION['reset_code']);
                    unset($_SESSION['reset_email']);
                    $_SESSION['flash_success'] = "Password updated successfully. Please login with your new password.";
                    header("Location: " . BASE_URL . "public/login.php");
                    exit;
                } else {
                    $error = "Failed to update password in database.";
                    $step = 2;
                }
            }
        }
    }
}

include_once __DIR__ . '/../includes/header.php';
?>

<div class="container py-5 my-5 d-flex justify-content-center" data-aos="fade-up">
    <div class="card glass-panel p-4 p-md-5" style="max-width: 480px; width: 100%;">
        <div class="text-center mb-4">
            <div class="d-inline-flex align-items-center justify-content-center bg-success-subtle text-success rounded-circle mb-3" style="width: 60px; height: 60px;">
                <i class="bi bi-shield-exclamation fs-2"></i>
            </div>
            <h3 class="fw-bold font-heading mb-1 text-success">Recover Password</h3>
            <p class="text-secondary small">Reset your account access code</p>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show small" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i><?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <?php if (!empty($success)): ?>
            <div class="alert alert-success small" role="alert">
                <i class="bi bi-info-circle-fill me-2"></i><?php echo $success; ?>
            </div>
        <?php endif; ?>

        <?php if ($step === 1): ?>
            <!-- Step 1: Input Email -->
            <form action="" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo sanitize($_SESSION['csrf_token']); ?>">
                <input type="hidden" name="action" value="check_email">

                <div class="mb-4">
                    <label for="email" class="form-label small fw-semibold text-secondary">Registered Email Address</label>
                    <input type="email" name="email" id="email" class="form-control bg-light py-2" placeholder="name@domain.com" required>
                    <div class="form-text text-muted small mt-2">
                        Enter your account email. We will generate a simulated verification code instantly.
                    </div>
                </div>

                <button type="submit" class="btn btn-primary w-100 py-2.5 fw-bold shadow-sm">
                    Generate Reset Code
                </button>
            </form>
        <?php else: ?>
            <!-- Step 2: Code and New Password -->
            <form action="" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo sanitize($_SESSION['csrf_token']); ?>">
                <input type="hidden" name="action" value="reset_password">

                <div class="mb-3">
                    <label for="code" class="form-label small fw-semibold text-secondary">Verification Code *</label>
                    <input type="text" name="code" id="code" class="form-control bg-light" placeholder="Enter 6-digit code" required>
                </div>

                <div class="mb-3">
                    <label for="new_password" class="form-label small fw-semibold text-secondary">New Password *</label>
                    <input type="password" name="new_password" id="new_password" class="form-control bg-light" placeholder="Min. 6 characters" required>
                </div>

                <div class="mb-4">
                    <label for="confirm_password" class="form-label small fw-semibold text-secondary">Confirm New Password *</label>
                    <input type="password" name="confirm_password" id="confirm_password" class="form-control bg-light" placeholder="••••••••" required>
                </div>

                <button type="submit" class="btn btn-primary w-100 py-2.5 fw-bold shadow-sm">
                    Update Password
                </button>
            </form>
        <?php endif; ?>

        <div class="text-center mt-4">
            <a href="<?php echo BASE_URL; ?>public/login.php" class="text-decoration-none text-success fw-semibold small">
                <i class="bi bi-arrow-left me-1"></i> Back to Login
            </a>
        </div>
    </div>
</div>

<?php include_once __DIR__ . '/../includes/footer.php'; ?>
