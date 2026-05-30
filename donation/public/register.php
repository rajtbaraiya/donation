<?php
/**
 * User Registration Screen
 */
$page_title = "Sign Up";
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header("Location: " . BASE_URL . "dashboard/index.php");
    exit;
}

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitize($_POST['name']);
    $email = sanitize($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $phone = sanitize($_POST['phone']);
    $address = sanitize($_POST['address']);
    $city = sanitize($_POST['city']);
    $role = sanitize($_POST['role']);
    $csrf_token = $_POST['csrf_token'] ?? '';

    // NGO Fields
    $ngo_reg = sanitize($_POST['ngo_registration_number'] ?? '');
    $ngo_desc = sanitize($_POST['ngo_description'] ?? '');
    $ngo_web = sanitize($_POST['ngo_website'] ?? '');

    // Form Val
    if (!verify_csrf($csrf_token)) {
        $error = "CSRF verification failed. Security breach prevented.";
    } elseif (empty($name) || empty($email) || empty($password) || empty($phone) || empty($city) || empty($role)) {
        $error = "Please fill in all required fields.";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match.";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters long.";
    } else {
        $database = new Database();
        $db = $database->getConnection();

        // Check if email already exists
        $check_query = "SELECT id FROM users WHERE email = :email LIMIT 1";
        $check_stmt = $db->prepare($check_query);
        $check_stmt->bindParam(':email', $email);
        $check_stmt->execute();

        if ($check_stmt->rowCount() > 0) {
            $error = "An account with this email already exists.";
        } else {
            try {
                $db->beginTransaction();

                // Hash password
                $hashed_password = password_hash($password, PASSWORD_BCRYPT);
                $reward_points = ($role === 'donor') ? 50 : 0; // Seeding bonus points for new donors!

                // Insert into users
                $query = "INSERT INTO users (name, email, password, role, phone, address, city, reward_points) 
                          VALUES (:name, :email, :password, :role, :phone, :address, :city, :reward_points)";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':name', $name);
                $stmt->bindParam(':email', $email);
                $stmt->bindParam(':password', $hashed_password);
                $stmt->bindParam(':role', $role);
                $stmt->bindParam(':phone', $phone);
                $stmt->bindParam(':address', $address);
                $stmt->bindParam(':city', $city);
                $stmt->bindParam(':reward_points', $reward_points);
                $stmt->execute();

                $new_user_id = $db->lastInsertId();

                // If NGO, create corresponding row in ngos table
                if ($role === 'ngo') {
                    if (empty($ngo_reg)) {
                        throw new Exception("NGO Registration Number is required for verification.");
                    }
                    $ngo_query = "INSERT INTO ngos (user_id, registration_number, description, website, is_verified) 
                                  VALUES (:user_id, :registration_number, :description, :website, 0)";
                    $ngo_stmt = $db->prepare($ngo_query);
                    $ngo_stmt->bindParam(':user_id', $new_user_id);
                    $ngo_stmt->bindParam(':registration_number', $ngo_reg);
                    $ngo_stmt->bindParam(':description', $ngo_desc);
                    $ngo_stmt->bindParam(':website', $ngo_web);
                    $ngo_stmt->execute();
                }

                // If Donor, seed points log
                if ($role === 'donor') {
                    $log_query = "INSERT INTO reward_points (user_id, points_added, reason) VALUES (:user_id, 50, 'Account registration signup bonus')";
                    $log_stmt = $db->prepare($log_query);
                    $log_stmt->bindParam(':user_id', $new_user_id);
                    $log_stmt->execute();
                }

                // Send success notification entry
                $notif_query = "INSERT INTO notifications (user_id, message) VALUES (:user_id, 'Welcome to Share&Care! Thank you for signing up.')";
                $notif_stmt = $db->prepare($notif_query);
                $notif_stmt->bindParam(':user_id', $new_user_id);
                $notif_stmt->execute();

                $db->commit();

                $_SESSION['flash_success'] = "Account created successfully! You can now login.";
                header("Location: " . BASE_URL . "public/login.php");
                exit;

            } catch (Exception $e) {
                $db->rollBack();
                $error = "Transaction failed: " . $e->getMessage();
            }
        }
    }
}

include_once __DIR__ . '/../includes/header.php';
?>

<div class="container py-5 my-5 d-flex justify-content-center" data-aos="fade-up">
    <div class="card glass-panel p-4 p-md-5" style="max-width: 600px; width: 100%;">
        <div class="text-center mb-4">
            <div class="d-inline-flex align-items-center justify-content-center bg-success-subtle text-success rounded-circle mb-3" style="width: 60px; height: 60px;">
                <i class="bi bi-person-plus-fill fs-2"></i>
            </div>
            <h3 class="fw-bold font-heading mb-1 text-success">Create An Account</h3>
            <p class="text-secondary small">Join our community and support a circular ecosystem</p>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show small" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i><?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <form action="" method="POST" class="needs-validation" id="registrationForm">
            <input type="hidden" name="csrf_token" value="<?php echo sanitize($_SESSION['csrf_token']); ?>">

            <div class="row">
                <!-- Name -->
                <div class="col-md-6 mb-3">
                    <label for="name" class="form-label small fw-semibold text-secondary">Full Name *</label>
                    <input type="text" name="name" id="name" class="form-control bg-light" placeholder="John Doe" required>
                </div>
                <!-- Email -->
                <div class="col-md-6 mb-3">
                    <label for="email" class="form-label small fw-semibold text-secondary">Email Address *</label>
                    <input type="email" name="email" id="email" class="form-control bg-light" placeholder="john@example.com" required>
                </div>
            </div>

            <div class="row">
                <!-- Password -->
                <div class="col-md-6 mb-3">
                    <label for="password" class="form-label small fw-semibold text-secondary">Password *</label>
                    <input type="password" name="password" id="password" class="form-control bg-light" placeholder="Min. 6 chars" required>
                </div>
                <!-- Confirm Password -->
                <div class="col-md-6 mb-3">
                    <label for="confirm_password" class="form-label small fw-semibold text-secondary">Confirm Password *</label>
                    <input type="password" name="confirm_password" id="confirm_password" class="form-control bg-light" placeholder="••••••••" required>
                </div>
            </div>

            <div class="row">
                <!-- Phone -->
                <div class="col-md-6 mb-3">
                    <label for="phone" class="form-label small fw-semibold text-secondary">Phone Number *</label>
                    <input type="text" name="phone" id="phone" class="form-control bg-light" placeholder="+91 98765 43210" required>
                </div>
                <!-- City Selector -->
                <div class="col-md-6 mb-3">
                    <label for="city" class="form-label small fw-semibold text-secondary">City *</label>
                    <select name="city" id="city" class="form-select bg-light" required>
                        <option value="" disabled selected>Select your city</option>
                        <option value="Mumbai">Mumbai</option>
                        <option value="Ahmedabad">Ahmedabad</option>
                        <option value="New Delhi">New Delhi</option>
                        <option value="Kolkata">Kolkata</option>
                        <option value="Pune">Pune</option>
                        <option value="Bangalore">Bangalore</option>
                    </select>
                </div>
            </div>

            <!-- Full Street Address -->
            <div class="mb-3">
                <label for="address" class="form-label small fw-semibold text-secondary">Street Pickup/Delivery Address</label>
                <textarea name="address" id="address" rows="2" class="form-control bg-light" placeholder="Flat No, Building, Sector..."></textarea>
            </div>

            <!-- Role Selector -->
            <div class="mb-4">
                <label class="form-label small fw-semibold text-secondary d-block">Register As *</label>
                <div class="btn-group w-100" role="group" aria-label="Role choice group">
                    <input type="radio" class="btn-check" name="role" id="role_donor" value="donor" checked>
                    <label class="btn btn-outline-success py-2 fw-semibold" for="role_donor"><i class="bi bi-gift me-2"></i>Donor</label>

                    <input type="radio" class="btn-check" name="role" id="role_receiver" value="receiver">
                    <label class="btn btn-outline-success py-2 fw-semibold" for="role_receiver"><i class="bi bi-person-lines-fill me-2"></i>Receiver</label>

                    <input type="radio" class="btn-check" name="role" id="role_ngo" value="ngo">
                    <label class="btn btn-outline-success py-2 fw-semibold" for="role_ngo"><i class="bi bi-building me-2"></i>NGO</label>
                </div>
            </div>

            <!-- NGO Specific Section (Toggled dynamically by JS) -->
            <div id="ngoFields" class="d-none border p-3 rounded mb-4 bg-success-subtle bg-opacity-10 border-success-subtle">
                <h6 class="fw-bold text-success mb-3"><i class="bi bi-building-check me-2"></i>NGO Verification Details</h6>
                
                <div class="mb-3">
                    <label for="ngo_registration_number" class="form-label small fw-semibold text-secondary">Govt. Registration Number *</label>
                    <input type="text" name="ngo_registration_number" id="ngo_registration_number" class="form-control" placeholder="E.g. REG-NGO-2026-X8">
                </div>

                <div class="mb-3">
                    <label for="ngo_website" class="form-label small fw-semibold text-secondary">Official Website</label>
                    <input type="url" name="ngo_website" id="ngo_website" class="form-control" placeholder="https://www.examplengo.org">
                </div>

                <div class="mb-0">
                    <label for="ngo_description" class="form-label small fw-semibold text-secondary">NGO Vision & Focus</label>
                    <textarea name="ngo_description" id="ngo_description" rows="2" class="form-control" placeholder="Briefly describe what items you collect and distribute..."></textarea>
                </div>
            </div>

            <button type="submit" class="btn btn-primary w-100 py-2.5 fw-bold shadow-sm d-flex align-items-center justify-content-center gap-2">
                <i class="bi bi-person-check-fill"></i> Complete Registration
            </button>
        </form>

        <div class="text-center mt-4">
            <p class="text-secondary small mb-0">
                Already have an account? <a href="<?php echo BASE_URL; ?>public/login.php" class="text-decoration-none text-success fw-semibold">Sign In</a>
            </p>
        </div>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function () {
    const roleDonor = document.getElementById("role_donor");
    const roleReceiver = document.getElementById("role_receiver");
    const roleNgo = document.getElementById("role_ngo");
    const ngoFields = document.getElementById("ngoFields");
    const ngoReg = document.getElementById("ngo_registration_number");

    function toggleNgoFields() {
        if (roleNgo.checked) {
            ngoFields.classList.remove("d-none");
            ngoReg.setAttribute("required", "required");
        } else {
            ngoFields.classList.add("d-none");
            ngoReg.removeAttribute("required");
        }
    }

    roleDonor.addEventListener("change", toggleNgoFields);
    roleReceiver.addEventListener("change", toggleNgoFields);
    roleNgo.addEventListener("change", toggleNgoFields);
});
</script>

<?php include_once __DIR__ . '/../includes/footer.php'; ?>
