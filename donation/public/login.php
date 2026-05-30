<?php
/**
 * Login Authentication Screen
 */
$page_title = "Sign In";
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header("Location: " . BASE_URL . "dashboard/index.php");
    exit;
}

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitize($_POST['email']);
    $password = $_POST['password']; // Don't sanitize password to preserve characters
    $csrf_token = $_POST['csrf_token'] ?? '';

    // Verify CSRF
    if (!verify_csrf($csrf_token)) {
        $error = "CSRF verification failed. Security breach prevented.";
    } elseif (empty($email) || empty($password)) {
        $error = "Please fill in all details.";
    } else {
        // Authenticate user
        $database = new Database();
        $db = $database->getConnection();

        $query = "SELECT * FROM users WHERE email = :email LIMIT 1";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':email', $email);
        $stmt->execute();

        if ($stmt->rowCount() > 0) {
            $user = $stmt->fetch();
            // Verify hash
            if (password_verify($password, $user['password'])) {
                // Set Sessions
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_role'] = $user['role'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_city'] = $user['city'];
                
                $_SESSION['flash_success'] = "Welcome back, " . $user['name'] . "!";
                header("Location: " . BASE_URL . "dashboard/index.php");
                exit;
            } else {
                $error = "Invalid password. Please try again.";
            }
        } else {
            $error = "No account found with that email address.";
        }
    }
}

include_once __DIR__ . '/../includes/header.php';
?>

<div class="container py-5 my-5 d-flex justify-content-center" data-aos="fade-down">
    <div class="card glass-panel p-4 p-md-5" style="max-width: 480px; width: 100%;">
        <div class="text-center mb-4">
            <div class="d-inline-flex align-items-center justify-content-center bg-success-subtle text-success rounded-circle mb-3" style="width: 60px; height: 60px;">
                <i class="bi bi-shield-lock-fill fs-2"></i>
            </div>
            <h3 class="fw-bold font-heading mb-1 text-success">Welcome Back</h3>
            <p class="text-secondary small">Access the Share&Care sustainable portal</p>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show small" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i><?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['msg']) && $_GET['msg'] === 'session_expired'): ?>
            <div class="alert alert-warning alert-dismissible fade show small" role="alert">
                <i class="bi bi-hourglass-split me-2"></i>Session timed out due to inactivity. Please sign in again.
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <form action="" method="POST" class="needs-validation">
            <input type="hidden" name="csrf_token" value="<?php echo sanitize($_SESSION['csrf_token']); ?>">

            <div class="mb-3">
                <label for="email" class="form-label small fw-semibold text-secondary">Email Address</label>
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0"><i class="bi bi-envelope text-secondary"></i></span>
                    <input type="email" name="email" id="email" class="form-control bg-light border-start-0" placeholder="name@domain.com" required>
                </div>
            </div>

            <div class="mb-3">
                <div class="d-flex justify-content-between mb-1">
                    <label for="password" class="form-label small fw-semibold text-secondary mb-0">Password</label>
                    <a href="<?php echo BASE_URL; ?>public/forgot-password.php" class="text-decoration-none small text-success fw-semibold">Forgot?</a>
                </div>
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0"><i class="bi bi-key text-secondary"></i></span>
                    <input type="password" name="password" id="password" class="form-control bg-light border-start-0" placeholder="••••••••" required>
                </div>
            </div>

            <div class="mb-4 form-check">
                <input type="checkbox" class="form-check-input" id="remember">
                <label class="form-check-label text-secondary small" for="remember">Keep me logged in</label>
            </div>

            <button type="submit" class="btn btn-primary w-100 py-2.5 fw-bold shadow-sm d-flex align-items-center justify-content-center gap-2">
                <i class="bi bi-box-arrow-in-right"></i> Sign In
            </button>
        </form>

        <div class="text-center mt-4">
            <p class="text-secondary small mb-0">
                New to the platform? <a href="<?php echo BASE_URL; ?>public/register.php" class="text-decoration-none text-success fw-semibold">Create Account</a>
            </p>
        </div>
    </div>
</div>

<?php include_once __DIR__ . '/../includes/footer.php'; ?>
