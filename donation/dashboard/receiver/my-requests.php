<?php
/**
 * Share&Care - Receiver/NGO Requests Status Tracking Board
 */
$page_title = "My Submitted Requests";
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/auth_check.php';

// Access restricted to receivers and NGOs
restrict_to_roles(['receiver', 'ngo']);

$user_id = $_SESSION['user_id'];
$database = new Database();
$db = $database->getConnection();

$requests = [];

try {
    // Select user's sent requests alongside listing details
    $q = "SELECT r.*, d.title as item_title, d.category, d.item_condition, d.pickup_date, d.pickup_address, d.city, u.name as donor_name,
          (SELECT id FROM certificates WHERE donation_id = d.id AND user_id = :uid LIMIT 1) as certificate_id
          FROM requests r
          JOIN donations d ON r.donation_id = d.id
          JOIN users u ON d.donor_id = u.id
          WHERE r.requester_id = :uid
          ORDER BY r.requested_date DESC";
    $stmt = $db->prepare($q);
    $stmt->execute([':uid' => $user_id]);
    $requests = $stmt->fetchAll();
} catch (Exception $e) {
    error_log("Failed to fetch user requests: " . $e->getMessage());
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
                <h3 class="fw-bold font-heading mb-1 text-success">My Requests</h3>
                <p class="text-secondary small mb-0">Track pickup logistics status and claim contribution certificates</p>
            </div>
        </div>

        <!-- Listing Grid -->
        <div class="row g-4">
            <?php if (empty($requests)): ?>
                <div class="col-12 text-center py-5 bg-white rounded-3 shadow-sm border">
                    <i class="bi bi-journal-x text-muted display-3 mb-3"></i>
                    <h4 class="fw-bold">No Requests Submitted Yet</h4>
                    <p class="text-secondary mb-3">Claim surplus items listed on the community marketplace.</p>
                    <a href="<?php echo BASE_URL; ?>public/donations.php" class="btn btn-success px-4 py-2"><i class="bi bi-search me-1"></i> Browse Marketplace</a>
                </div>
            <?php else: ?>
                <?php foreach ($requests as $r): ?>
                    <div class="col-lg-6" data-aos="fade-up">
                        <div class="card card-premium bg-white p-4 h-100 d-flex flex-column">
                            <div class="d-flex justify-content-between align-items-start mb-2 flex-wrap gap-2">
                                <span class="badge badge-sustainability"><?php echo sanitize($r['category']); ?></span>
                                <span class="badge text-capitalize <?php 
                                    if ($r['status'] === 'pending') echo 'bg-warning text-dark';
                                    elseif ($r['status'] === 'approved') echo 'bg-success';
                                    elseif ($r['status'] === 'delivered') echo 'bg-secondary';
                                    elseif ($r['status'] === 'rejected') echo 'bg-danger';
                                    else echo 'bg-primary';
                                ?>">
                                    Status: <?php echo str_replace('_', ' ', $r['status']); ?>
                                </span>
                            </div>

                            <h5 class="fw-bold font-heading text-dark text-truncate mb-1" title="<?php echo sanitize($r['item_title']); ?>"><?php echo sanitize($r['item_title']); ?></h5>
                            <p class="text-secondary small mb-3">Donor: <strong><?php echo sanitize($r['donor_name']); ?></strong> | Condition: <span class="text-success fw-semibold text-capitalize"><?php echo sanitize($r['item_condition']); ?></span></p>

                            <!-- Logistics Details -->
                            <div class="p-3 bg-light rounded-3 small text-secondary mb-3">
                                <div><i class="bi bi-calendar-event me-2 text-success"></i>Pickup Target: <strong><?php echo format_date($r['pickup_date']); ?></strong></div>
                                <div><i class="bi bi-geo-alt-fill me-2 text-danger"></i>Pickup Hub: <strong><?php echo sanitize($r['city']); ?></strong></div>
                                <div>
                                    <i class="bi bi-map me-2 text-primary"></i>Exact Address: 
                                    <strong>
                                        <?php 
                                        if ($r['status'] === 'approved' || $r['status'] === 'pickup_scheduled' || $r['status'] === 'out_for_pickup' || $r['status'] === 'delivered') {
                                            echo sanitize($r['pickup_address']);
                                        } else {
                                            echo '<span class="text-muted"><i class="bi-lock-fill small"></i> Unlocked upon approval</span>';
                                        }
                                        ?>
                                    </strong>
                                </div>
                            </div>

                            <!-- Timeline Picker -->
                            <?php if ($r['status'] !== 'rejected'): ?>
                                <?php
                                $status_map = [
                                    'pending' => 1,
                                    'approved' => 2,
                                    'pickup_scheduled' => 3,
                                    'out_for_pickup' => 4,
                                    'delivered' => 5
                                ];
                                $current_step = $status_map[$r['status']] ?? 1;
                                ?>
                                <div class="timeline-container px-2 mb-4 mt-2">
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
                                            <span class="timeline-label">Shipping</span>
                                        </div>
                                        <div class="timeline-step <?php echo ($current_step >= 5) ? (($current_step == 5) ? 'active' : 'completed') : ''; ?>">
                                            5
                                            <span class="timeline-label">Received</span>
                                        </div>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <!-- Action button triggers -->
                            <div class="mt-auto pt-3 border-top border-light d-flex gap-2">
                                <a href="<?php echo BASE_URL; ?>dashboard/shared/messages.php?request_id=<?php echo $r['id']; ?>" class="btn btn-outline-success btn-sm flex-grow-1 py-2 fw-semibold">
                                    <i class="bi bi-chat-dots-fill me-1"></i> Live Chat
                                </a>
                                
                                <?php if ($r['status'] === 'delivered'): ?>
                                    <a href="<?php echo BASE_URL; ?>dashboard/shared/certificate.php?id=<?php echo $r['id']; ?>" target="_blank" class="btn btn-warning text-dark btn-sm py-2 fw-bold px-3">
                                        <i class="bi bi-award-fill me-1"></i> Certificate
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include_once __DIR__ . '/../../includes/footer.php'; ?>
