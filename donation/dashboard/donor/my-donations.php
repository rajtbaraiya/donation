<?php
/**
 * Share&Care - Donor Listing Management
 */
$page_title = "My Donations";
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/auth_check.php';

restrict_to_donor();

$user_id = $_SESSION['user_id'];
$database = new Database();
$db = $database->getConnection();

$donations = [];

try {
    // Select donor's listings alongside request timeline state if applicable
    $query = "SELECT d.*, 
             (SELECT image_path FROM donation_images WHERE donation_id = d.id LIMIT 1) as image,
             (SELECT id FROM requests WHERE donation_id = d.id AND status != 'rejected' LIMIT 1) as request_id,
             (SELECT status FROM requests WHERE donation_id = d.id AND status != 'rejected' LIMIT 1) as req_status
             FROM donations d
             WHERE d.donor_id = :id
             ORDER BY d.created_at DESC";
    $stmt = $db->prepare($query);
    $stmt->execute([':id' => $user_id]);
    $donations = $stmt->fetchAll();
} catch (Exception $e) {
    error_log("Fetch donor donations failed: " . $e->getMessage());
}

include_once __DIR__ . '/../../includes/header.php';
?>

<div class="dashboard-wrapper">
    <?php include_once __DIR__ . '/../../includes/sidebar.php'; ?>

    <div class="main-content">
        <!-- Header Toolbar -->
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
            <div>
                <button id="sidebarCollapse" class="btn btn-outline-success d-lg-none me-2">
                    <i class="bi bi-list"></i>
                </button>
                <h3 class="fw-bold font-heading mb-1 text-success">My Donations</h3>
                <p class="text-secondary small mb-0">Track and manage items you've shared with the community</p>
            </div>
            <a href="<?php echo BASE_URL; ?>dashboard/donor/add-donation.php" class="btn btn-success"><i class="bi bi-plus-circle me-1"></i> List New Item</a>
        </div>

        <!-- Donations Grid -->
        <div class="row g-4">
            <?php if (empty($donations)): ?>
                <div class="col-12 text-center py-5 bg-white rounded-3 shadow-sm border">
                    <i class="bi bi-gift-fill text-muted display-3 mb-3"></i>
                    <h4 class="fw-bold">No Donations Listed Yet</h4>
                    <p class="text-secondary mb-3">Share your first clothing pack, book set, or desk item with neighbors.</p>
                    <a href="<?php echo BASE_URL; ?>dashboard/donor/add-donation.php" class="btn btn-success px-4 py-2">Add First Listing</a>
                </div>
            <?php else: ?>
                <?php foreach ($donations as $item): ?>
                    <div class="col-xl-6" data-aos="fade-up">
                        <div class="card card-premium bg-white p-4 h-100">
                            <div class="row g-3">
                                <!-- Image Column -->
                                <div class="col-sm-4 text-center">
                                    <?php if (!empty($item['image'])): ?>
                                        <img src="<?php echo BASE_URL; ?>uploads/items/<?php echo $item['image']; ?>" class="rounded-3 w-100" alt="<?php echo sanitize($item['title']); ?>" style="height: 120px; object-fit: cover;">
                                    <?php else: ?>
                                        <div class="bg-secondary bg-opacity-10 d-flex align-items-center justify-content-center text-secondary rounded-3" style="height: 120px; width: 100%;">
                                            <i class="bi bi-image fs-2"></i>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <div class="mt-3">
                                        <a href="<?php echo BASE_URL; ?>dashboard/donor/edit-donation.php?id=<?php echo $item['id']; ?>" class="btn btn-outline-secondary btn-sm w-100 mb-2">
                                            <i class="bi bi-pencil-square me-1"></i> Edit Info
                                        </a>
                                        <a href="<?php echo BASE_URL; ?>public/donation-details.php?id=<?php echo $item['id']; ?>" target="_blank" class="btn btn-light btn-sm text-success w-100">
                                            <i class="bi bi-eye me-1"></i> Public Page
                                        </a>
                                    </div>
                                </div>

                                <!-- Text Details Column -->
                                <div class="col-sm-8 d-flex flex-column">
                                    <div class="d-flex justify-content-between align-items-start mb-1 flex-wrap gap-2">
                                        <span class="badge badge-sustainability"><?php echo sanitize($item['category']); ?></span>
                                        <span class="badge bg-light border text-capitalize text-success-dark">
                                            Status: <?php echo sanitize($item['status']); ?>
                                        </span>
                                    </div>
                                    <h5 class="fw-bold mb-1 font-heading text-dark text-truncate" title="<?php echo sanitize($item['title']); ?>"><?php echo sanitize($item['title']); ?></h5>
                                    <p class="text-secondary small mb-2" style="display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; height: 38px;">
                                        <?php echo sanitize($item['description']); ?>
                                    </p>
                                    
                                    <div class="small mt-auto text-secondary">
                                        <div><i class="bi bi-calendar me-1"></i>Pickup Target: <strong><?php echo format_date($item['pickup_date']); ?></strong></div>
                                        <div><i class="bi bi-people me-1"></i>Logistics: <strong><?php echo sanitize($item['city']); ?></strong></div>
                                    </div>
                                </div>
                            </div>

                            <!-- Pickup Tracking Timeline Section (If requested/approved/delivered) -->
                            <?php if (!empty($item['req_status'])): ?>
                                <hr class="border-light my-4">
                                <div class="timeline-container px-2">
                                    <h6 class="fw-bold font-heading mb-3"><i class="bi bi-truck me-2 text-success"></i>Delivery Timeline Tracking</h6>
                                    
                                    <?php
                                    $status_map = [
                                        'pending' => 1,
                                        'approved' => 2,
                                        'pickup_scheduled' => 3,
                                        'out_for_pickup' => 4,
                                        'delivered' => 5
                                    ];
                                    $current_step = $status_map[$item['req_status']] ?? 1;
                                    ?>
                                    <div class="timeline-track">
                                        <div class="timeline-step <?php echo ($current_step >= 1) ? (($current_step == 1) ? 'active' : 'completed') : ''; ?>">
                                            1
                                            <span class="timeline-label">Requested</span>
                                        </div>
                                        <div class="timeline-step <?php echo ($current_step >= 2) ? (($current_step == 2) ? 'active' : 'completed') : ''; ?>">
                                            2
                                            <span class="timeline-label">Approved</span>
                                        </div>
                                        <div class="timeline-step <?php echo ($current_step >= 3) ? (($current_step == 3) ? 'active' : 'completed') : ''; ?>">
                                            3
                                            <span class="timeline-label">Scheduled</span>
                                        </div>
                                        <div class="timeline-step <?php echo ($current_step >= 4) ? (($current_step == 4) ? 'active' : 'completed') : ''; ?>">
                                            4
                                            <span class="timeline-label">Out for Delivery</span>
                                        </div>
                                        <div class="timeline-step <?php echo ($current_step >= 5) ? (($current_step == 5) ? 'active' : 'completed') : ''; ?>">
                                            5
                                            <span class="timeline-label">Delivered</span>
                                        </div>
                                    </div>
                                    <div class="text-center mt-3">
                                        <a href="<?php echo BASE_URL; ?>dashboard/donor/requests.php" class="btn btn-outline-success btn-sm px-3 rounded-pill fw-semibold">
                                            Update Shipping Status Timeline <i class="bi bi-arrow-right ms-1"></i>
                                        </a>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include_once __DIR__ . '/../../includes/footer.php'; ?>
