<?php
/**
 * Share&Care - Admin User Management Console
 */
$page_title = "Manage Platform Users";
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/auth_check.php';

restrict_to_admin();

$database = new Database();
$db = $database->getConnection();

$error = "";

// Handle user deletion/block
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_user'])) {
    $user_to_del = intval($_POST['user_id']);
    $csrf_token = $_POST['csrf_token'] ?? '';

    if (!verify_csrf($csrf_token)) {
        $error = "CSRF verification failed.";
    } elseif ($user_to_del === intval($_SESSION['user_id'])) {
        $error = "You cannot delete your own administrator account.";
    } else {
        try {
            $stmt = $db->prepare("DELETE FROM users WHERE id = :id");
            $stmt->execute([':id' => $user_to_del]);
            $_SESSION['flash_success'] = "User account has been deleted successfully.";
            header("Location: " . BASE_URL . "dashboard/admin/users.php");
            exit;
        } catch (Exception $e) {
            $error = "Failed to delete user: " . $e->getMessage();
        }
    }
}

$users = [];
try {
    $stmt = $db->query("SELECT * FROM users ORDER BY created_at DESC");
    $users = $stmt->fetchAll();
} catch (Exception $e) {
    error_log("Failed to fetch users list: " . $e->getMessage());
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
                <h3 class="fw-bold font-heading mb-1 text-success">Manage Users</h3>
                <p class="text-secondary small mb-0">Audit user profiles, remove offensive listings creators, or manage registration data</p>
            </div>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger small mb-4" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i><?php echo $error; ?>
            </div>
        <?php endif; ?>

        <!-- Table Card -->
        <div class="card card-premium bg-white p-4" data-aos="fade-up">
            <div class="table-responsive">
                <table class="table table-hover align-middle small mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>User Details</th>
                            <th>Role Mode</th>
                            <th>Contact Information</th>
                            <th>Current Points</th>
                            <th>Joined Date</th>
                            <th>Control Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $u): ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="bg-success text-white rounded-circle text-center fw-bold" style="width: 32px; height: 32px; line-height: 32px; font-size: 0.8rem;">
                                            <?php echo strtoupper(substr($u['name'], 0, 1)); ?>
                                        </div>
                                        <div>
                                            <div class="fw-bold text-dark"><?php echo sanitize($u['name']); ?></div>
                                            <div class="text-muted" style="font-size: 0.7rem;"><?php echo sanitize($u['email']); ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge text-capitalize <?php 
                                        if ($u['role'] === 'admin') echo 'bg-dark';
                                        elseif ($u['role'] === 'donor') echo 'bg-success';
                                        elseif ($u['role'] === 'ngo') echo 'bg-primary';
                                        else echo 'bg-secondary';
                                    ?>">
                                        <?php echo sanitize($u['role']); ?>
                                    </span>
                                </td>
                                <td>
                                    <div><?php echo sanitize($u['phone'] ?? 'No Phone'); ?></div>
                                    <div class="text-muted" style="font-size: 0.7rem;"><?php echo sanitize($u['city'] ?? 'No City'); ?></div>
                                </td>
                                <td><span class="fw-bold text-success-dark"><?php echo intval($u['reward_points']); ?></span> pts</td>
                                <td><?php echo format_date($u['created_at']); ?></td>
                                <td>
                                    <?php if ($u['role'] !== 'admin'): ?>
                                        <form action="" method="POST" class="d-inline" onsubmit="return confirm('Permanently remove this user and all associated listings? This action is irreversible!')">
                                            <input type="hidden" name="csrf_token" value="<?php echo sanitize($_SESSION['csrf_token']); ?>">
                                            <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                                            <button type="submit" name="delete_user" class="btn btn-outline-danger btn-xs py-1 px-2.5 rounded">
                                                <i class="bi bi-trash-fill"></i> Delete
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <span class="text-muted small">System Owner</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include_once __DIR__ . '/../../includes/footer.php'; ?>
