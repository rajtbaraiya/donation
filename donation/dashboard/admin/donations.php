<?php
/**
 * Share&Care - Admin Donation Moderation Console
 */
$page_title = "Manage Platform Listings";
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/auth_check.php';

restrict_to_admin();

$database = new Database();
$db = $database->getConnection();

$error = "";

// Handle status toggling / Deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $donation_id = intval($_POST['donation_id']);
    $action = $_POST['action'] ?? '';
    $csrf_token = $_POST['csrf_token'] ?? '';

    if (!verify_csrf($csrf_token)) {
        $error = "CSRF verification failed.";
    } elseif ($donation_id > 0 && !empty($action)) {
        try {
            if ($action === 'delete') {
                $stmt = $db->prepare("DELETE FROM donations WHERE id = :id");
                $stmt->execute([':id' => $donation_id]);
                $_SESSION['flash_success'] = "Listing deleted successfully.";
            } elseif ($action === 'spam') {
                $stmt = $db->prepare("UPDATE donations SET status = 'spam' WHERE id = :id");
                $stmt->execute([':id' => $donation_id]);
                $_SESSION['flash_success'] = "Listing flagged as spam and hidden from search listing.";
            }
            header("Location: " . BASE_URL . "dashboard/admin/donations.php");
            exit;
        } catch (Exception $e) {
            $error = "Moderation action failed: " . $e->getMessage();
        }
    }
}

$donations = [];
try {
    $q = "SELECT d.*, u.name as donor_name, u.email as donor_email 
          FROM donations d 
          JOIN users u ON d.donor_id = u.id 
          ORDER BY d.created_at DESC";
    $donations = $db->query($q)->fetchAll();
} catch (Exception $e) {
    error_log("Failed to fetch donations for moderation: " . $e->getMessage());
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
                <h3 class="fw-bold font-heading mb-1 text-success">Manage Donations</h3>
                <p class="text-secondary small mb-0">Flag spam items, monitor conditional attributes, or delete listings</p>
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
                            <th>Item Listing</th>
                            <th>Category</th>
                            <th>Donor Owner</th>
                            <th>Marketplace State</th>
                            <th>Target Date</th>
                            <th>Moderator Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($donations)): ?>
                            <tr>
                                <td colspan="6" class="text-center py-5 text-secondary">
                                    No donation items registered in system.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($donations as $d): ?>
                                <tr>
                                    <td>
                                        <div class="fw-bold text-dark"><?php echo sanitize($d['title']); ?></div>
                                        <div class="text-muted text-capitalize" style="font-size: 0.75rem;">Condition: <?php echo sanitize($d['item_condition']); ?> | Qty: <?php echo intval($d['quantity']); ?></div>
                                    </td>
                                    <td class="text-capitalize"><?php echo sanitize($d['category']); ?></td>
                                    <td>
                                        <div class="fw-semibold"><?php echo sanitize($d['donor_name']); ?></div>
                                        <div class="text-muted" style="font-size: 0.7rem;"><?php echo sanitize($d['donor_email']); ?></div>
                                    </td>
                                    <td>
                                        <span class="badge text-capitalize <?php 
                                            if ($d['status'] === 'available') echo 'bg-success';
                                            elseif ($d['status'] === 'spam') echo 'bg-danger';
                                            elseif ($d['status'] === 'delivered') echo 'bg-secondary';
                                            else echo 'bg-primary';
                                        ?>">
                                            <?php echo sanitize($d['status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo format_date($d['pickup_date']); ?></td>
                                    <td>
                                        <form action="" method="POST" class="d-inline">
                                            <input type="hidden" name="csrf_token" value="<?php echo sanitize($_SESSION['csrf_token']); ?>">
                                            <input type="hidden" name="donation_id" value="<?php echo $d['id']; ?>">
                                            
                                            <?php if ($d['status'] !== 'spam' && $d['status'] !== 'delivered'): ?>
                                                <button type="submit" name="action" value="spam" class="btn btn-warning text-dark btn-xs py-1 px-2.5 rounded shadow-sm mb-1" onclick="return confirm('Flag this item as spam? It will be hidden from search output.')">Flag Spam</button>
                                            <?php endif; ?>
                                            
                                            <button type="submit" name="action" value="delete" class="btn btn-outline-danger btn-xs py-1 px-2.5 rounded mb-1" onclick="return confirm('Permanently delete this item? This cannot be undone!')">Delete</button>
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
