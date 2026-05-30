<?php
/**
 * Share&Care - Receiver Saved Items Wishlist Dashboard
 */
$page_title = "My Saved Items Wishlist";
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/auth_check.php';

restrict_to_roles(['receiver', 'ngo']);

$user_id = $_SESSION['user_id'];
$database = new Database();
$db = $database->getConnection();

$error = "";

// Handle item removal from wishlist
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['remove_wishlist'])) {
    $wishlist_id = intval($_POST['wishlist_id']);
    $csrf_token = $_POST['csrf_token'] ?? '';

    if (!verify_csrf($csrf_token)) {
        $error = "CSRF verification failed.";
    } else {
        try {
            $stmt = $db->prepare("DELETE FROM wishlist WHERE id = :id AND user_id = :uid");
            $stmt->execute([':id' => $wishlist_id, ':uid' => $user_id]);
            $_SESSION['flash_success'] = "Item removed from wishlist.";
            header("Location: " . BASE_URL . "dashboard/receiver/wishlist.php");
            exit;
        } catch (Exception $e) {
            $error = "Removal failed: " . $e->getMessage();
        }
    }
}

$items = [];
try {
    $q = "SELECT w.id as wishlist_entry_id, d.*, u.name as donor_name,
          (SELECT image_path FROM donation_images WHERE donation_id = d.id LIMIT 1) as image
          FROM wishlist w
          JOIN donations d ON w.donation_id = d.id
          JOIN users u ON d.donor_id = u.id
          WHERE w.user_id = :uid
          ORDER BY w.created_at DESC";
    $stmt = $db->prepare($q);
    $stmt->execute([':uid' => $user_id]);
    $items = $stmt->fetchAll();
} catch (Exception $e) {
    error_log("Failed to fetch wishlist: " . $e->getMessage());
}

include_once __DIR__ . '/../../includes/header.php';
?>

<div class="dashboard-wrapper">
    <?php include_once __DIR__ . '../../includes/sidebar.php'; ?>

    <div class="main-content">
        <!-- Header -->
        <div class="mb-4 d-flex align-items-center gap-3">
            <button id="sidebarCollapse" class="btn btn-outline-success d-lg-none">
                <i class="bi bi-list"></i>
            </button>
            <div>
                <h3 class="fw-bold font-heading mb-1 text-success">Saved Wishlist</h3>
                <p class="text-secondary small mb-0">Bookmark favorite items and request them when you are ready</p>
            </div>
        </div>

        <div class="row g-4">
            <?php if (!empty($error)): ?>
                <div class="col-12">
                    <div class="alert alert-danger small" role="alert"><?php echo $error; ?></div>
                </div>
            <?php endif; ?>

            <?php if (empty($items)): ?>
                <div class="col-12 text-center py-5 bg-white rounded-3 shadow-sm border">
                    <i class="bi bi-heartbreak-fill text-muted display-3 mb-3"></i>
                    <h4 class="fw-bold">Your Wishlist is Empty</h4>
                    <p class="text-secondary mb-3">Save listings while searching the community marketplace.</p>
                    <a href="<?php echo BASE_URL; ?>public/donations.php" class="btn btn-success px-4 py-2">Find Items</a>
                </div>
            <?php else: ?>
                <?php foreach ($items as $item): ?>
                    <div class="col-md-6 col-xl-4" data-aos="fade-up">
                        <div class="card card-premium overflow-hidden h-100 d-flex flex-column bg-white">
                            <div class="position-relative">
                                <?php if (!empty($item['image'])): ?>
                                    <img src="<?php echo BASE_URL; ?>uploads/items/<?php echo $item['image']; ?>" class="card-img-top" alt="<?php echo sanitize($item['title']); ?>" style="height: 180px; object-fit: cover;">
                                <?php else: ?>
                                    <div class="bg-secondary bg-opacity-10 d-flex align-items-center justify-content-center text-secondary" style="height: 180px;">
                                        <i class="bi bi-image fs-1"></i>
                                    </div>
                                <?php endif; ?>
                                <span class="badge bg-success position-absolute top-0 start-0 m-3 px-3 py-2 text-capitalize"><?php echo sanitize($item['category']); ?></span>
                            </div>

                            <div class="card-body p-4 d-flex flex-column flex-grow-1">
                                <span class="small text-secondary fw-semibold text-uppercase mb-1"><i class="bi bi-geo-alt-fill text-danger me-1"></i><?php echo sanitize($item['city']); ?></span>
                                <h5 class="fw-bold card-title mb-2 font-heading text-dark text-truncate"><?php echo sanitize($item['title']); ?></h5>
                                <p class="card-text text-secondary small mb-3 text-truncate"><?php echo sanitize($item['description']); ?></p>

                                <div class="mt-auto pt-3 border-top border-light d-flex justify-content-between align-items-center">
                                    <form action="" method="POST" class="d-inline">
                                        <input type="hidden" name="csrf_token" value="<?php echo sanitize($_SESSION['csrf_token']); ?>">
                                        <input type="hidden" name="wishlist_id" value="<?php echo $item['wishlist_entry_id']; ?>">
                                        <button type="submit" name="remove_wishlist" class="btn btn-outline-danger btn-sm py-1.5"><i class="bi bi-heartbreak"></i> Remove</button>
                                    </form>
                                    <a href="<?php echo BASE_URL; ?>public/donation-details.php?id=<?php echo $item['id']; ?>" class="btn btn-primary btn-sm py-1.5 px-3">View & Request</a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include_once __DIR__ . '/../../includes/footer.php'; ?>
