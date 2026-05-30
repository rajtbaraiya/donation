<?php
/**
 * Share&Care - Admin NGO Verification Management Console
 */
$page_title = "Manage Registered NGOs";
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/auth_check.php';

restrict_to_admin();

$database = new Database();
$db = $database->getConnection();

$error = "";

// Handle NGO Verification Toggle
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_verify'])) {
    $ngo_id = intval($_POST['ngo_id']);
    $new_status = intval($_POST['is_verified']);
    $csrf_token = $_POST['csrf_token'] ?? '';

    if (!verify_csrf($csrf_token)) {
        $error = "CSRF verification failed.";
    } elseif ($ngo_id > 0) {
        try {
            $db->beginTransaction();

            // Update NGO status
            $stmt = $db->prepare("UPDATE ngos SET is_verified = :is_verified WHERE id = :id");
            $stmt->execute([':is_verified' => $new_status, ':id' => $ngo_id]);

            // Get user_id of NGO to trigger notification
            $ngo_stmt = $db->prepare("SELECT user_id FROM ngos WHERE id = :id LIMIT 1");
            $ngo_stmt->execute([':id' => $ngo_id]);
            $user_id_ngo = $ngo_stmt->fetchColumn();

            // Write notification
            $notif_text = ($new_status === 1) 
                ? "Congratulations! Your NGO registration status has been APPROVED. The verification badge is now active." 
                : "Your NGO verification status was set to unverified by system administration.";
            
            $notif_stmt = $db->prepare("INSERT INTO notifications (user_id, message) VALUES (:uid, :msg)");
            $notif_stmt->execute([':uid' => $user_id_ngo, ':msg' => $notif_text]);

            $db->commit();
            $_SESSION['flash_success'] = "NGO verification status updated successfully.";
            header("Location: " . BASE_URL . "dashboard/admin/ngos.php");
            exit;
        } catch (Exception $e) {
            $db->rollBack();
            $error = "Failed to toggle status: " . $e->getMessage();
        }
    }
}

$ngos = [];
try {
    $q = "SELECT n.*, u.name as ngo_name, u.email as ngo_email, u.phone as ngo_phone, u.city as ngo_city 
          FROM ngos n 
          JOIN users u ON n.user_id = u.id 
          ORDER BY n.is_verified ASC, u.name ASC";
    $ngos = $db->query($q)->fetchAll();
} catch (Exception $e) {
    error_log("Failed to fetch NGOs for administration: " . $e->getMessage());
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
                <h3 class="fw-bold font-heading mb-1 text-success">Manage NGOs</h3>
                <p class="text-secondary small mb-0">Review charity credentials, registration numbers, and toggle verified status badges</p>
            </div>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger small mb-4" role="alert"><?php echo $error; ?></div>
        <?php endif; ?>

        <!-- Table Card -->
        <div class="card card-premium bg-white p-4" data-aos="fade-up">
            <div class="table-responsive">
                <table class="table table-hover align-middle small mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>NGO Name</th>
                            <th>Reg. Code</th>
                            <th>Location / Website</th>
                            <th>Verify State</th>
                            <th>Moderator Audit Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($ngos)): ?>
                            <tr>
                                <td colspan="5" class="text-center py-5 text-secondary">
                                    No NGO accounts registered in database.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($ngos as $n): ?>
                                <tr>
                                    <td>
                                        <div class="fw-bold text-dark"><?php echo sanitize($n['ngo_name']); ?></div>
                                        <div class="text-muted" style="font-size: 0.7rem;"><?php echo sanitize($n['ngo_email']); ?> | <?php echo sanitize($n['ngo_phone']); ?></div>
                                    </td>
                                    <td class="font-monospace text-uppercase" style="font-size: 0.75rem;"><?php echo sanitize($n['registration_number']); ?></td>
                                    <td>
                                        <div><?php echo sanitize($n['ngo_city']); ?></div>
                                        <?php if (!empty($n['website'])): ?>
                                            <a href="http://<?php echo sanitize($n['website']); ?>" target="_blank" class="text-decoration-none text-primary fw-semibold" style="font-size: 0.75rem;"><?php echo sanitize($n['website']); ?></a>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($n['is_verified'] == 1): ?>
                                            <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1 rounded-pill">
                                                <i class="bi bi-patch-check-fill me-1"></i> Verified
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-warning-subtle text-warning border border-warning-subtle px-2 py-1 rounded-pill">
                                                Pending Review
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <form action="" method="POST" class="d-inline">
                                            <input type="hidden" name="csrf_token" value="<?php echo sanitize($_SESSION['csrf_token']); ?>">
                                            <input type="hidden" name="ngo_id" value="<?php echo $n['id']; ?>">
                                            
                                            <?php if ($n['is_verified'] == 1): ?>
                                                <input type="hidden" name="is_verified" value="0">
                                                <button type="submit" name="toggle_verify" class="btn btn-outline-warning btn-xs py-1 px-2.5 rounded shadow-sm mb-1 text-dark">Revoke Badge</button>
                                            <?php else: ?>
                                                <input type="hidden" name="is_verified" value="1">
                                                <button type="submit" name="toggle_verify" class="btn btn-success btn-xs py-1 px-2.5 rounded shadow-sm mb-1 text-white">Approve & Verify</button>
                                            <?php endif; ?>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include_once __DIR__ . '/../../includes/footer.php'; ?>
