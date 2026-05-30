<?php
/**
 * Share&Care - NGO Bulk Request Hub
 */
$page_title = "NGO Bulk Request Dashboard";
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/auth_check.php';

restrict_to_ngo();

$user_id = $_SESSION['user_id'];
$database = new Database();
$db = $database->getConnection();

$category_counts = [];
$my_requests = [];

try {
    // 1. Fetch available item counts grouped by categories
    $cat_stmt = $db->query("SELECT category, COUNT(*) as count, SUM(quantity) as items FROM donations WHERE status = 'available' GROUP BY category");
    $category_counts = $cat_stmt->fetchAll();

    // 2. Fetch requests sent by this NGO
    $req_stmt = $db->prepare("SELECT r.*, d.title as item_title, d.status as item_status, u.name as donor_name 
                              FROM requests r 
                              JOIN donations d ON r.donation_id = d.id 
                              JOIN users u ON d.donor_id = u.id 
                              WHERE r.requester_id = :uid 
                              ORDER BY r.requested_date DESC");
    $req_stmt->execute([':uid' => $user_id]);
    $my_requests = $req_stmt->fetchAll();
} catch (Exception $e) {
    error_log("Failed to load NGO bulk dashboard data: " . $e->getMessage());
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
                <h3 class="fw-bold font-heading mb-1 text-success">NGO Bulk Request Center</h3>
                <p class="text-secondary small mb-0">Monitor supply counts across categories and request items for community distribution drives</p>
            </div>
        </div>

        <!-- Supply Statistics -->
        <div class="row g-4 mb-5" data-aos="fade-up">
            <h5 class="fw-bold text-dark font-heading mb-0"><i class="bi bi-graph-up text-success me-2"></i>Global Available Supply Index</h5>
            <?php if (empty($category_counts)): ?>
                <div class="col-12">
                    <div class="alert alert-secondary small text-center">No available items registered in the database.</div>
                </div>
            <?php else: ?>
                <?php foreach ($category_counts as $cat): ?>
                    <div class="col-md-4">
                        <div class="card card-premium bg-white p-4 text-center border-0 shadow-sm" style="border-radius:14px;">
                            <span class="text-secondary small fw-semibold text-uppercase text-capitalize"><?php echo sanitize($cat['category']); ?></span>
                            <h3 class="fw-bold font-heading text-success mt-2 mb-1"><?php echo intval($cat['items']); ?> <span class="fs-6 text-muted">units</span></h3>
                            <p class="small text-muted mb-0"><?php echo intval($cat['count']); ?> individual listings</p>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- NGO Sent Requests list -->
        <div class="card card-premium bg-white p-4" data-aos="fade-up">
            <h5 class="fw-bold text-dark font-heading mb-4"><i class="bi bi-list-check text-success me-2"></i>Our Active NGO Requests</h5>
            <div class="table-responsive">
                <table class="table table-hover align-middle small mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Requested Item</th>
                            <th>Donor Name</th>
                            <th>Status State</th>
                            <th>Requested Date</th>
                            <th>Timeline Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($my_requests)): ?>
                            <tr>
                                <td colspan="5" class="text-center py-5 text-secondary">
                                    <i class="bi bi-journal-x display-4 text-muted mb-2"></i>
                                    <p class="mb-0">You haven't requested any items yet.</p>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($my_requests as $r): ?>
                                <tr>
                                    <td class="fw-bold"><?php echo sanitize($r['item_title']); ?></td>
                                    <td><?php echo sanitize($r['donor_name']); ?></td>
                                    <td>
                                        <span class="badge text-capitalize <?php 
                                            if ($r['status'] === 'pending') echo 'bg-warning text-dark';
                                            elseif ($r['status'] === 'approved') echo 'bg-success';
                                            elseif ($r['status'] === 'delivered') echo 'bg-secondary';
                                            elseif ($r['status'] === 'rejected') echo 'bg-danger';
                                            else echo 'bg-primary';
                                        ?>">
                                            <?php echo str_replace('_', ' ', $r['status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo format_date($r['requested_date']); ?></td>
                                    <td>
                                        <a href="<?php echo BASE_URL; ?>dashboard/shared/messages.php?request_id=<?php echo $r['id']; ?>" class="btn btn-outline-success btn-xs py-1 px-2.5 rounded">
                                            <i class="bi bi-chat-fill"></i> Chat
                                        </a>
                                        <?php if ($r['status'] === 'delivered'): ?>
                                            <a href="<?php echo BASE_URL; ?>dashboard/shared/certificate.php?id=<?php echo $r['id']; ?>" target="_blank" class="btn btn-warning text-dark btn-xs py-1 px-2.5 rounded fw-bold">
                                                <i class="bi bi-award-fill"></i> Cert
                                            </a>
                                        <?php endif; ?>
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
