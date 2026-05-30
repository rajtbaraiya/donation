<?php
/**
 * Unified Dashboard Redirector & Overview Controller
 */
$page_title = "My Dashboard";
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth_check.php';

// Check auth middleware
check_login();

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['user_role'];
$user_name = $_SESSION['user_name'];
$user_city = $_SESSION['user_city'] ?? 'Mumbai';

$database = new Database();
$db = $database->getConnection();

// Statistics queries depending on user roles
$stat_count_1 = 0; // Donors: Total items, Receivers: Total requests
$stat_count_2 = 0; // Donors: Pending requests, Receivers: Approved requests
$stat_points = 0;  // Reward points
$notifications = [];

try {
    // Get reward points
    $points_stmt = $db->prepare("SELECT reward_points FROM users WHERE id = :id");
    $points_stmt->execute([':id' => $user_id]);
    $stat_points = $points_stmt->fetchColumn() ?: 0;

    // Fetch user notifications
    $notif_stmt = $db->prepare("SELECT * FROM notifications WHERE user_id = :id ORDER BY created_at DESC LIMIT 5");
    $notif_stmt->execute([':id' => $user_id]);
    $notifications = $notif_stmt->fetchAll();

    if ($user_role === 'donor') {
        // Total donations
        $stmt1 = $db->prepare("SELECT COUNT(*) FROM donations WHERE donor_id = :id");
        $stmt1->execute([':id' => $user_id]);
        $stat_count_1 = $stmt1->fetchColumn();

        // Pending requests received
        $stmt2 = $db->prepare("SELECT COUNT(r.id) FROM requests r 
                               JOIN donations d ON r.donation_id = d.id 
                               WHERE d.donor_id = :id AND r.status = 'pending'");
        $stmt2->execute([':id' => $user_id]);
        $stat_count_2 = $stmt2->fetchColumn();

    } elseif ($user_role === 'receiver' || $user_role === 'ngo') {
        // Total requests sent
        $stmt1 = $db->prepare("SELECT COUNT(*) FROM requests WHERE requester_id = :id");
        $stmt1->execute([':id' => $user_id]);
        $stat_count_1 = $stmt1->fetchColumn();

        // Approved requests
        $stmt2 = $db->prepare("SELECT COUNT(*) FROM requests WHERE requester_id = :id AND status = 'approved'");
        $stmt2->execute([':id' => $user_id]);
        $stat_count_2 = $stmt2->fetchColumn();
    } elseif ($user_role === 'admin') {
        // Redirect directly to admin dashboard board
        header("Location: " . BASE_URL . "dashboard/admin/analytics.php");
        exit;
    }
} catch (Exception $e) {
    error_log("Dashboard query error: " . $e->getMessage());
}

include_once __DIR__ . '/../includes/header.php';
?>

<div class="dashboard-wrapper">
    <!-- Collapsible Sidebar -->
    <?php include_once __DIR__ . '/../includes/sidebar.php'; ?>

    <!-- Main Content Panel -->
    <div class="main-content">
        <!-- Top Toolbar -->
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
            <div>
                <button id="sidebarCollapse" class="btn btn-outline-success d-lg-none me-2">
                    <i class="bi bi-list"></i>
                </button>
                <h3 class="fw-bold font-heading mb-1 text-success">Dashboard Overview</h3>
                <p class="text-secondary small mb-0">Welcome back, <strong><?php echo sanitize($user_name); ?></strong> | Location: <?php echo sanitize($user_city); ?></p>
            </div>
            
            <!-- Quick Actions -->
            <div class="d-flex gap-2">
                <?php if ($user_role === 'donor'): ?>
                    <a href="<?php echo BASE_URL; ?>dashboard/donor/add-donation.php" class="btn btn-success btn-sm py-2 px-3 fw-bold rounded-3">
                        <i class="bi bi-plus-circle me-1"></i> List New Item
                    </a>
                <?php elseif ($user_role === 'receiver' || $user_role === 'ngo'): ?>
                    <a href="<?php echo BASE_URL; ?>public/donations.php" class="btn btn-success btn-sm py-2 px-3 fw-bold rounded-3">
                        <i class="bi bi-search me-1"></i> Request Items
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <!-- Summary Statistics Row -->
        <div class="row g-4 mb-4" data-aos="fade-up">
            <!-- Stat 1 -->
            <div class="col-md-4">
                <div class="card card-premium p-4 border-start border-success border-4 shadow-sm bg-white">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <span class="text-secondary small fw-semibold text-uppercase">
                                <?php echo ($user_role === 'donor') ? 'Items Listed' : 'Requests Submitted'; ?>
                            </span>
                            <h2 class="fw-extrabold font-heading text-dark mt-1 mb-0"><?php echo $stat_count_1; ?></h2>
                        </div>
                        <div class="bg-success-subtle text-success p-3 rounded-circle fs-3">
                            <i class="bi <?php echo ($user_role === 'donor') ? 'bi-gift-fill' : 'bi-journal-check'; ?>"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Stat 2 -->
            <div class="col-md-4">
                <div class="card card-premium p-4 border-start border-primary border-4 shadow-sm bg-white">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <span class="text-secondary small fw-semibold text-uppercase">
                                <?php echo ($user_role === 'donor') ? 'Pending Requests' : 'Approved Requests'; ?>
                            </span>
                            <h2 class="fw-extrabold font-heading text-dark mt-1 mb-0"><?php echo $stat_count_2; ?></h2>
                        </div>
                        <div class="bg-primary-subtle text-primary p-3 rounded-circle fs-3">
                            <i class="bi <?php echo ($user_role === 'donor') ? 'bi-hourglass-split' : 'bi-check-circle-fill'; ?>"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Stat 3: Reward Points -->
            <div class="col-md-4">
                <div class="card card-premium p-4 border-start border-warning border-4 shadow-sm bg-white">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <span class="text-secondary small fw-semibold text-uppercase">Reward Points</span>
                            <h2 class="fw-extrabold font-heading text-dark mt-1 mb-0"><?php echo $stat_points; ?> <span class="fs-6 text-muted">pts</span></h2>
                        </div>
                        <div class="bg-warning-subtle text-warning p-3 rounded-circle fs-3">
                            <i class="bi bi-award-fill"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <!-- Left Side: Notifications -->
            <div class="col-lg-7" data-aos="fade-right">
                <div class="card card-premium p-4 h-100 bg-white">
                    <h5 class="fw-bold mb-4 font-heading text-dark"><i class="bi bi-bell-fill text-warning me-2"></i>Recent Notifications</h5>
                    
                    <?php if (empty($notifications)): ?>
                        <div class="text-center py-5">
                            <i class="bi bi-bell-slash text-muted display-4"></i>
                            <p class="text-secondary mt-3 mb-0">No new notifications. You are all caught up!</p>
                        </div>
                    <?php else: ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($notifications as $n): ?>
                                <div class="list-group-item px-0 py-3 bg-transparent border-light d-flex gap-3">
                                    <div class="text-success fs-5"><i class="bi bi-info-circle-fill"></i></div>
                                    <div class="flex-grow-1">
                                        <p class="mb-1 text-dark small leading-snug"><?php echo sanitize($n['message']); ?></p>
                                        <span class="text-muted" style="font-size: 0.65rem;"><?php echo format_datetime($n['created_at']); ?></span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Right Side: Fast Actions & Info -->
            <div class="col-lg-5" data-aos="fade-left">
                <div class="card card-premium p-4 bg-white mb-4">
                    <h5 class="fw-bold mb-3 font-heading text-dark"><i class="bi bi-patch-check-fill text-success me-2"></i>Contribution Status</h5>
                    
                    <!-- Reward Badges Preview -->
                    <div class="text-center py-3">
                        <?php 
                        $tier = "Bronze";
                        $badge_class = "badge-bronze";
                        $emoji = "🥉";
                        if ($stat_points >= 200) {
                            $tier = "Platinum";
                            $badge_class = "badge-platinum";
                            $emoji = "💎";
                        } elseif ($stat_points >= 100) {
                            $tier = "Gold";
                            $badge_class = "badge-gold";
                            $emoji = "🥇";
                        } elseif ($stat_points >= 50) {
                            $tier = "Silver";
                            $badge_class = "badge-silver";
                            $emoji = "🥈";
                        }
                        ?>
                        <div class="badge-tier <?php echo $badge_class; ?> mb-2"><?php echo $emoji; ?></div>
                        <h6 class="fw-bold mb-1 text-capitalize"><?php echo $tier; ?> Contributor</h6>
                        <p class="text-secondary small mb-0">Earn points by donating clothes and verifying pickups.</p>
                    </div>
                </div>

                <div class="card card-premium p-4 bg-white">
                    <h5 class="fw-bold mb-3 font-heading text-dark"><i class="bi bi-info-square text-primary me-2"></i>Quick Resource Tip</h5>
                    <p class="text-secondary small mb-0">
                        Always photograph clothes under clear natural light. Adding descriptions listing exact fit size and fabric coordinates helps receivers verify claims faster, reducing messaging delays by 60%!
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include_once __DIR__ . '/../includes/footer.php'; ?>
