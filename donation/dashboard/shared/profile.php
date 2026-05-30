<?php
/**
 * Share&Care - Shared User Profile & Badges Editor
 */
$page_title = "My Profile & Badges";
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/auth_check.php';

// Verification
check_login();

$user_id = $_SESSION['user_id'];
$database = new Database();
$db = $database->getConnection();

$error = "";

// Handle Update Profile details
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $name = sanitize($_POST['name']);
    $phone = sanitize($_POST['phone']);
    $address = sanitize($_POST['address']);
    $city = sanitize($_POST['city']);
    $csrf_token = $_POST['csrf_token'] ?? '';

    if (!verify_csrf($csrf_token)) {
        $error = "CSRF verification failed.";
    } elseif (empty($name) || empty($phone) || empty($city)) {
        $error = "Required profile parameters cannot be empty.";
    } else {
        try {
            $up_stmt = $db->prepare("UPDATE users SET name = :name, phone = :phone, address = :address, city = :city WHERE id = :id");
            $up_stmt->execute([
                ':name' => $name,
                ':phone' => $phone,
                ':address' => $address,
                ':city' => $city,
                ':id' => $user_id
            ]);

            // Refresh session settings
            $_SESSION['user_name'] = $name;
            $_SESSION['user_city'] = $city;

            $_SESSION['flash_success'] = "Profile details updated successfully.";
            header("Location: " . BASE_URL . "dashboard/shared/profile.php");
            exit;
        } catch (Exception $e) {
            $error = "Update operation failed: " . $e->getMessage();
        }
    }
}

// Fetch user profile info
$user = null;
try {
    $stmt = $db->prepare("SELECT * FROM users WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $user_id]);
    $user = $stmt->fetch();
} catch (Exception $e) {
    error_log("Failed to fetch profile settings: " . $e->getMessage());
}

include_once __DIR__ . '/../../includes/header.php';
?>

<div class="dashboard-wrapper">
    <?php include_once __DIR__ . '/../../includes/sidebar.php'; ?>

    <div class="main-content">
        <!-- Header -->
        <div class="mb-4 d-flex align-items-center gap-3">
            <button id="sidebarCollapse" class="btn btn-outline-success d-lg-none">
                <i class="bi bi-list"></i>
            </button>
            <div>
                <h3 class="fw-bold font-heading mb-1 text-success">My Profile Settings</h3>
                <p class="text-secondary small mb-0">Update your street coordinates and review earned achievement badges</p>
            </div>
        </div>

        <div class="row g-4">
            <!-- Left Side: Profile Details edit form -->
            <div class="col-lg-7" data-aos="fade-right">
                <div class="card card-premium bg-white p-4 p-md-5">
                    <h5 class="fw-bold mb-4 font-heading text-dark"><i class="bi bi-person-gear text-success me-2"></i>Account Details</h5>
                    
                    <?php if (!empty($error)): ?>
                        <div class="alert alert-danger mb-4 small" role="alert"><?php echo $error; ?></div>
                    <?php endif; ?>

                    <form action="" method="POST" class="needs-validation">
                        <input type="hidden" name="csrf_token" value="<?php echo sanitize($_SESSION['csrf_token']); ?>">

                        <!-- Name -->
                        <div class="mb-3">
                            <label for="name" class="form-label small fw-semibold text-secondary">Full Name *</label>
                            <input type="text" name="name" id="name" class="form-control bg-light" value="<?php echo sanitize($user['name']); ?>" required>
                        </div>

                        <!-- Email (read only for security checks) -->
                        <div class="mb-3">
                            <label for="email" class="form-label small fw-semibold text-secondary">Email Address</label>
                            <input type="email" id="email" class="form-control bg-secondary bg-opacity-10 text-muted" value="<?php echo sanitize($user['email']); ?>" readonly>
                            <div class="form-text small text-muted">Email configuration changes must go through help center ticket validation.</div>
                        </div>

                        <div class="row">
                            <!-- Phone -->
                            <div class="col-md-6 mb-3">
                                <label for="phone" class="form-label small fw-semibold text-secondary">Phone Number *</label>
                                <input type="text" name="phone" id="phone" class="form-control bg-light" value="<?php echo sanitize($user['phone']); ?>" required>
                            </div>
                            <!-- City -->
                            <div class="col-md-6 mb-3">
                                <label for="city" class="form-label small fw-semibold text-secondary">City *</label>
                                <select name="city" id="city" class="form-select bg-light" required>
                                    <option value="Mumbai" <?php echo ($user['city'] === 'Mumbai') ? 'selected' : ''; ?>>Mumbai</option>
                                    <option value="Ahmedabad" <?php echo ($user['city'] === 'Ahmedabad') ? 'selected' : ''; ?>>Ahmedabad</option>
                                    <option value="New Delhi" <?php echo ($user['city'] === 'New Delhi') ? 'selected' : ''; ?>>New Delhi</option>
                                    <option value="Kolkata" <?php echo ($user['city'] === 'Kolkata') ? 'selected' : ''; ?>>Kolkata</option>
                                    <option value="Pune" <?php echo ($user['city'] === 'Pune') ? 'selected' : ''; ?>>Pune</option>
                                    <option value="Bangalore" <?php echo ($user['city'] === 'Bangalore') ? 'selected' : ''; ?>>Bangalore</option>
                                </select>
                            </div>
                        </div>

                        <!-- Address -->
                        <div class="mb-4">
                            <label for="address" class="form-label small fw-semibold text-secondary">Street Pickup Address</label>
                            <textarea name="address" id="address" rows="3" class="form-control bg-light"><?php echo sanitize($user['address']); ?></textarea>
                        </div>

                        <button type="submit" name="update_profile" class="btn btn-primary w-100 py-2.5 fw-bold shadow-sm">
                            Save Profile Changes
                        </button>
                    </form>
                </div>
            </div>

            <!-- Right Side: Achievement Badges & Points Display -->
            <div class="col-lg-5" data-aos="fade-left">
                <div class="card card-premium bg-white p-4 text-center mb-4">
                    <h5 class="fw-bold mb-4 font-heading text-dark"><i class="bi bi-award-fill text-warning me-2"></i>My Environmental Badges</h5>
                    
                    <?php
                    $points = intval($user['reward_points']);
                    $tier = "Bronze";
                    $badge_class = "badge-bronze";
                    $emoji = "🥉";
                    $next_tier = "Silver";
                    $next_pts = 50;

                    if ($points >= 200) {
                        $tier = "Platinum";
                        $badge_class = "badge-platinum";
                        $emoji = "💎";
                        $next_tier = "Max level achieved!";
                        $next_pts = 200;
                    } elseif ($points >= 100) {
                        $tier = "Gold";
                        $badge_class = "badge-gold";
                        $emoji = "🥇";
                        $next_tier = "Platinum";
                        $next_pts = 200;
                    } elseif ($points >= 50) {
                        $tier = "Silver";
                        $badge_class = "badge-silver";
                        $emoji = "🥈";
                        $next_tier = "Gold";
                        $next_pts = 100;
                    }
                    
                    // Calc progress ratio
                    $progress_ratio = ($points / $next_pts) * 100;
                    if ($progress_ratio > 100) $progress_ratio = 100;
                    ?>

                    <div class="badge-tier <?php echo $badge_class; ?> mb-3"><?php echo $emoji; ?></div>
                    <h4 class="fw-bold font-heading mb-1 text-capitalize"><?php echo $tier; ?> Badge Holder</h4>
                    <p class="text-secondary small mb-4">You have accumulated <strong><?php echo $points; ?></strong> points by recycling and donating.</p>

                    <?php if ($tier !== 'Platinum'): ?>
                        <div class="mb-2 d-flex justify-content-between small text-secondary">
                            <span>Progress to next tier: <strong><?php echo $next_tier; ?></strong></span>
                            <strong><?php echo $points; ?> / <?php echo $next_pts; ?> pts</strong>
                        </div>
                        <div class="progress mb-2" style="height: 8px;">
                            <div class="progress-bar bg-success" role="progressbar" style="width: <?php echo $progress_ratio; ?>%;" aria-valuenow="<?php echo $progress_ratio; ?>" aria-valuemin="0" aria-valuemax="100"></div>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-success small mb-0"><i class="bi bi-star-fill text-warning me-1"></i> You are at the highest sustainability level! Thank you for protecting the planet.</div>
                    <?php endif; ?>
                </div>

                <!-- Carbon footprint dynamic simulator -->
                <div class="card card-premium bg-white p-4 text-center">
                    <h5 class="fw-bold mb-3 font-heading text-success"><i class="bi bi-tree-fill me-2"></i>My Environmental Impact</h5>
                    <div class="row g-2 mt-2">
                        <div class="col-6 border-end">
                            <h3 class="fw-bold text-success font-heading mb-0"><?php echo ($points * 54); ?> L</h3>
                            <span class="text-secondary small text-uppercase" style="font-size:0.65rem;">Water Preserved</span>
                        </div>
                        <div class="col-6">
                            <h3 class="fw-bold text-success font-heading mb-0"><?php echo ($points * 2.1); ?> Kg</h3>
                            <span class="text-secondary small text-uppercase" style="font-size:0.65rem;">Carbon Offset Saved</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include_once __DIR__ . '/../../includes/footer.php'; ?>
