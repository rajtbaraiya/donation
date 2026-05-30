<?php
/**
 * Dynamic Dashboard Sidebar Menu
 */
require_once __DIR__ . '/../config/config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: " . BASE_URL . "public/login.php");
    exit;
}

$user_role = $_SESSION['user_role'] ?? 'donor';
$user_name = $_SESSION['user_name'] ?? 'User';
$current_page = basename($_SERVER['PHP_SELF']);
?>

<nav id="sidebar" class="d-flex flex-column">
    <!-- Sidebar Header: Profile Info -->
    <div class="sidebar-header text-center">
        <div class="d-inline-block bg-success text-white rounded-circle text-center fw-bold fs-4 mb-2 shadow-sm" style="width: 60px; height: 60px; line-height: 60px;">
            <?php echo strtoupper(substr($user_name, 0, 1)); ?>
        </div>
        <h6 class="mb-0 text-truncate font-heading"><?php echo sanitize($user_name); ?></h6>
        <span class="badge bg-success-subtle text-success border border-success-subtle text-capitalize mt-1 px-3 py-1 rounded-pill" style="font-size: 0.75rem;">
            <?php echo $user_role; ?>
        </span>
    </div>

    <!-- Sidebar Menu depending on Role -->
    <ul class="sidebar-menu flex-grow-1">
        <li class="<?php echo ($current_page == 'index.php') ? 'active' : ''; ?>">
            <a href="<?php echo BASE_URL; ?>dashboard/index.php">
                <i class="bi bi-speedometer2"></i> Dashboard
            </a>
        </li>

        <?php if ($user_role === 'donor'): ?>
            <!-- Donor specific links -->
            <li class="<?php echo ($current_page == 'my-donations.php') ? 'active' : ''; ?>">
                <a href="<?php echo BASE_URL; ?>dashboard/donor/my-donations.php">
                    <i class="bi bi-gift"></i> My Donations
                </a>
            </li>
            <li class="<?php echo ($current_page == 'add-donation.php') ? 'active' : ''; ?>">
                <a href="<?php echo BASE_URL; ?>dashboard/donor/add-donation.php">
                    <i class="bi bi-plus-circle"></i> Add Donation
                </a>
            </li>
            <li class="<?php echo ($current_page == 'requests.php') ? 'active' : ''; ?>">
                <a href="<?php echo BASE_URL; ?>dashboard/donor/requests.php">
                    <i class="bi bi-arrow-down-left-circle"></i> Requests Received
                </a>
            </li>

        <?php elseif ($user_role === 'receiver'): ?>
            <!-- Receiver specific links -->
            <li class="<?php echo ($current_page == 'my-requests.php') ? 'active' : ''; ?>">
                <a href="<?php echo BASE_URL; ?>dashboard/receiver/my-requests.php">
                    <i class="bi bi-journal-check"></i> My Requests
                </a>
            </li>
            <li class="<?php echo ($current_page == 'wishlist.php') ? 'active' : ''; ?>">
                <a href="<?php echo BASE_URL; ?>dashboard/receiver/wishlist.php">
                    <i class="bi bi-heart"></i> Wishlist
                </a>
            </li>

        <?php elseif ($user_role === 'ngo'): ?>
            <!-- NGO specific links -->
            <li class="<?php echo ($current_page == 'bulk-requests.php') ? 'active' : ''; ?>">
                <a href="<?php echo BASE_URL; ?>dashboard/ngo/bulk-requests.php">
                    <i class="bi bi-box-seam"></i> Bulk Requests
                </a>
            </li>
            <li class="<?php echo ($current_page == 'verify.php') ? 'active' : ''; ?>">
                <a href="<?php echo BASE_URL; ?>dashboard/ngo/verify.php">
                    <i class="bi bi-patch-check"></i> Verification Status
                </a>
            </li>

        <?php elseif ($user_role === 'admin'): ?>
            <!-- Admin specific links -->
            <li class="<?php echo ($current_page == 'analytics.php') ? 'active' : ''; ?>">
                <a href="<?php echo BASE_URL; ?>dashboard/admin/analytics.php">
                    <i class="bi bi-graph-up-arrow"></i> System Analytics
                </a>
            </li>
            <li class="<?php echo ($current_page == 'users.php') ? 'active' : ''; ?>">
                <a href="<?php echo BASE_URL; ?>dashboard/admin/users.php">
                    <i class="bi bi-people"></i> Manage Users
                </a>
            </li>
            <li class="<?php echo ($current_page == 'donations.php') ? 'active' : ''; ?>">
                <a href="<?php echo BASE_URL; ?>dashboard/admin/donations.php">
                    <i class="bi bi-check2-all"></i> Manage Donations
                </a>
            </li>
            <li class="<?php echo ($current_page == 'ngos.php') ? 'active' : ''; ?>">
                <a href="<?php echo BASE_URL; ?>dashboard/admin/ngos.php">
                    <i class="bi bi-building-check"></i> Manage NGOs
                </a>
            </li>
            <li class="<?php echo ($current_page == 'reports.php') ? 'active' : ''; ?>">
                <a href="<?php echo BASE_URL; ?>dashboard/admin/reports.php">
                    <i class="bi bi-file-earmark-text"></i> System Reports
                </a>
            </li>
        <?php endif; ?>

        <!-- Shared Links -->
        <li class="<?php echo ($current_page == 'messages.php') ? 'active' : ''; ?>">
            <a href="<?php echo BASE_URL; ?>dashboard/shared/messages.php">
                <i class="bi bi-chat-dots"></i> Live Chat
            </a>
        </li>
        <li class="<?php echo ($current_page == 'profile.php') ? 'active' : ''; ?>">
            <a href="<?php echo BASE_URL; ?>dashboard/shared/profile.php">
                <i class="bi bi-person-gear"></i> Edit Profile
            </a>
        </li>
    </ul>

    <!-- Bottom Actions -->
    <div class="p-3 border-top border-light mt-auto">
        <a href="<?php echo BASE_URL; ?>public/logout.php" class="btn btn-danger w-100 py-2 d-flex align-items-center justify-content-center gap-2" style="border-radius: 8px;">
            <i class="bi bi-box-arrow-right"></i> Logout
        </a>
    </div>
</nav>
