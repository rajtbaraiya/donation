<?php
/**
 * Share&Care - NGO Verification Details Screen
 */
$page_title = "NGO Verification Status";
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/auth_check.php';

restrict_to_ngo();

$user_id = $_SESSION['user_id'];
$database = new Database();
$db = $database->getConnection();

$ngo = null;

try {
    $stmt = $db->prepare("SELECT * FROM ngos WHERE user_id = :uid LIMIT 1");
    $stmt->execute([':uid' => $user_id]);
    $ngo = $stmt->fetch();
} catch (Exception $e) {
    error_log("Failed to fetch NGO details: " . $e->getMessage());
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
                <h3 class="fw-bold font-heading mb-1 text-success">NGO Verification Badge</h3>
                <p class="text-secondary small mb-0">Review verified registration badges and documentation uploads</p>
            </div>
        </div>

        <div class="row">
            <div class="col-lg-7" data-aos="fade-right">
                <div class="card card-premium bg-white p-4 p-md-5">
                    <h5 class="fw-bold mb-4 font-heading text-dark">Verification Status</h5>
                    
                    <?php if ($ngo && $ngo['is_verified'] == 1): ?>
                        <!-- Verified panel -->
                        <div class="alert alert-success d-flex align-items-center p-4 mb-4" role="alert">
                            <i class="bi bi-patch-check-fill fs-1 me-3 text-success"></i>
                            <div>
                                <h5 class="fw-bold mb-1">Your NGO is fully verified!</h5>
                                <p class="small mb-0 text-secondary">The green verification badge is displayed next to your institution across Share&Care listings and search results.</p>
                            </div>
                        </div>
                    <?php else: ?>
                        <!-- Unverified/Pending Panel -->
                        <div class="alert alert-warning d-flex align-items-center p-4 mb-4" role="alert">
                            <i class="bi bi-shield-exclamation fs-1 me-3 text-warning"></i>
                            <div>
                                <h5 class="fw-bold mb-1">Audit Verification Pending</h5>
                                <p class="small mb-0 text-secondary">Our system administrators are currently reviewing your registration code and details. Verification takes 24-48 hours.</p>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Info Table -->
                    <div class="table-responsive mt-3">
                        <table class="table table-sm table-borderless small mb-0">
                            <tbody>
                                <tr>
                                    <td class="text-secondary py-2" style="width: 40%;">Registration Number:</td>
                                    <td class="fw-bold py-2"><?php echo sanitize($ngo['registration_number'] ?? 'N/A'); ?></td>
                                </tr>
                                <tr>
                                    <td class="text-secondary py-2">Website URL:</td>
                                    <td class="fw-semibold text-primary py-2"><?php echo sanitize($ngo['website'] ?? 'N/A'); ?></td>
                                </tr>
                                <tr>
                                    <td class="text-secondary py-2">Institution description:</td>
                                    <td class="text-muted py-2"><?php echo nl2br(sanitize($ngo['description'] ?? 'N/A')); ?></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-lg-5 mt-4 mt-lg-0" data-aos="fade-left">
                <div class="card glass-panel p-4 bg-white">
                    <h5 class="fw-bold mb-3 font-heading text-success"><i class="bi bi-info-circle text-success me-2"></i>Why get Verified?</h5>
                    <p class="text-secondary small mb-3">
                        A verified badge increases transparency, helping donors select your platform bulk claims with higher trust than unverified users.
                    </p>
                    <p class="text-secondary small mb-0">
                        If you need to update documents, write to <strong>support@shareandcare.org</strong> with your official registration certificate scan.
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include_once __DIR__ . '/../../includes/footer.php'; ?>
