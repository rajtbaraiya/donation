<?php
/**
 * Share&Care - Edit or Delete Donation Listing
 */
$page_title = "Edit Donation Listing";
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/auth_check.php';

restrict_to_donor();

$user_id = $_SESSION['user_id'];
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

$database = new Database();
$db = $database->getConnection();

// Verify ownership
$query = "SELECT * FROM donations WHERE id = :id AND donor_id = :donor_id LIMIT 1";
$stmt = $db->prepare($query);
$stmt->execute([':id' => $id, ':donor_id' => $user_id]);

if ($stmt->rowCount() === 0) {
    $_SESSION['flash_error'] = "You do not own this donation item or it was deleted.";
    header("Location: " . BASE_URL . "dashboard/donor/my-donations.php");
    exit;
}
$item = $stmt->fetch();

$error = "";

// 1. Handle Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_donation'])) {
    $title = sanitize($_POST['title']);
    $description = sanitize($_POST['description']);
    $category = sanitize($_POST['category']);
    $condition = sanitize($_POST['condition']);
    $quantity = intval($_POST['quantity'] ?? 1);
    $pickup_address = sanitize($_POST['pickup_address']);
    $city = sanitize($_POST['city']);
    $pickup_date = sanitize($_POST['pickup_date']);
    $csrf_token = $_POST['csrf_token'] ?? '';

    if (!verify_csrf($csrf_token)) {
        $error = "CSRF verification failed.";
    } elseif (empty($title) || empty($description) || empty($category) || empty($condition) || empty($pickup_address) || empty($pickup_date)) {
        $error = "Please fill in all details.";
    } else {
        try {
            $up_query = "UPDATE donations 
                         SET title = :title, description = :description, category = :category, item_condition = :item_condition, quantity = :quantity, pickup_address = :pickup_address, city = :city, pickup_date = :pickup_date 
                         WHERE id = :id AND donor_id = :donor_id";
            $up_stmt = $db->prepare($up_query);
            $up_stmt->bindParam(':title', $title);
            $up_stmt->bindParam(':description', $description);
            $up_stmt->bindParam(':category', $category);
            $up_stmt->bindParam(':item_condition', $condition);
            $up_stmt->bindParam(':quantity', $quantity);
            $up_stmt->bindParam(':pickup_address', $pickup_address);
            $up_stmt->bindParam(':city', $city);
            $up_stmt->bindParam(':pickup_date', $pickup_date);
            $up_stmt->bindParam(':id', $id);
            $up_stmt->bindParam(':donor_id', $user_id);
            $up_stmt->execute();

            $_SESSION['flash_success'] = "Donation details updated successfully.";
            header("Location: " . BASE_URL . "dashboard/donor/my-donations.php");
            exit;
        } catch (Exception $e) {
            $error = "Update failed: " . $e->getMessage();
        }
    }
}

// 2. Handle Delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_donation'])) {
    $csrf_token = $_POST['csrf_token'] ?? '';
    
    if (!verify_csrf($csrf_token)) {
        $error = "CSRF verification failed.";
    } else {
        try {
            $del_stmt = $db->prepare("DELETE FROM donations WHERE id = :id AND donor_id = :donor_id");
            $del_stmt->execute([':id' => $id, ':donor_id' => $user_id]);

            $_SESSION['flash_success'] = "Donation item has been removed from marketplace.";
            header("Location: " . BASE_URL . "dashboard/donor/my-donations.php");
            exit;
        } catch (Exception $e) {
            $error = "Deletion failed: " . $e->getMessage();
        }
    }
}

include_once __DIR__ . '/../../includes/header.php';
?>

<div class="dashboard-wrapper">
    <?php include_once __DIR__ . '/../../includes/sidebar.php'; ?>

    <div class="main-content">
        <div class="mb-4 d-flex align-items-center gap-3">
            <button id="sidebarCollapse" class="btn btn-outline-success d-lg-none">
                <i class="bi bi-list"></i>
            </button>
            <div>
                <h3 class="fw-bold font-heading mb-1 text-success">Edit Listing</h3>
                <p class="text-secondary small mb-0">Modify information details or delete listing from search marketplace</p>
            </div>
        </div>

        <div class="row">
            <div class="col-lg-8" data-aos="fade-up">
                <div class="card glass-panel p-4 p-md-5 bg-white mb-4">
                    <?php if (!empty($error)): ?>
                        <div class="alert alert-danger mb-4 small" role="alert">
                            <i class="bi bi-exclamation-triangle-fill me-2"></i><?php echo $error; ?>
                        </div>
                    <?php endif; ?>

                    <form action="" method="POST" class="needs-validation">
                        <input type="hidden" name="csrf_token" value="<?php echo sanitize($_SESSION['csrf_token']); ?>">

                        <!-- Title -->
                        <div class="mb-3">
                            <label for="title" class="form-label small fw-semibold text-secondary">Item Title/Name *</label>
                            <input type="text" name="title" id="title" class="form-control bg-light" value="<?php echo sanitize($item['title']); ?>" required>
                        </div>

                        <div class="row">
                            <!-- Category -->
                            <div class="col-md-6 mb-3">
                                <label for="category" class="form-label small fw-semibold text-secondary">Category *</label>
                                <select name="category" id="category" class="form-select bg-light" required>
                                    <option value="clothes" <?php echo ($item['category'] === 'clothes') ? 'selected' : ''; ?>>Clothes</option>
                                    <option value="furniture" <?php echo ($item['category'] === 'furniture') ? 'selected' : ''; ?>>Furniture</option>
                                    <option value="appliances" <?php echo ($item['category'] === 'appliances') ? 'selected' : ''; ?>>Appliances</option>
                                    <option value="books" <?php echo ($item['category'] === 'books') ? 'selected' : ''; ?>>Books</option>
                                    <option value="toys" <?php echo ($item['category'] === 'toys') ? 'selected' : ''; ?>>Toys & Games</option>
                                    <option value="others" <?php echo ($item['category'] === 'others') ? 'selected' : ''; ?>>Others</option>
                                </select>
                            </div>
                            <!-- Condition -->
                            <div class="col-md-6 mb-3">
                                <label for="condition" class="form-label small fw-semibold text-secondary">Condition *</label>
                                <select name="condition" id="condition" class="form-select bg-light" required>
                                    <option value="new" <?php echo ($item['item_condition'] === 'new') ? 'selected' : ''; ?>>Brand New</option>
                                    <option value="like_new" <?php echo ($item['item_condition'] === 'like_new') ? 'selected' : ''; ?>>Like New</option>
                                    <option value="good" <?php echo ($item['item_condition'] === 'good') ? 'selected' : ''; ?>>Good condition</option>
                                    <option value="fair" <?php echo ($item['item_condition'] === 'fair') ? 'selected' : ''; ?>>Fair condition</option>
                                </select>
                            </div>
                        </div>

                        <div class="row">
                            <!-- Quantity -->
                            <div class="col-md-6 mb-3">
                                <label for="quantity" class="form-label small fw-semibold text-secondary">Quantity *</label>
                                <input type="number" name="quantity" id="quantity" class="form-control bg-light" min="1" value="<?php echo intval($item['quantity']); ?>" required>
                            </div>
                            <!-- Pickup Date -->
                            <div class="col-md-6 mb-3">
                                <label for="pickup_date" class="form-label small fw-semibold text-secondary">Pickup Scheduled Date *</label>
                                <input type="date" name="pickup_date" id="pickup_date" class="form-control bg-light" value="<?php echo sanitize($item['pickup_date']); ?>" required>
                            </div>
                        </div>

                        <div class="row">
                            <!-- City -->
                            <div class="col-md-6 mb-3">
                                <label for="city" class="form-label small fw-semibold text-secondary">City/Hub *</label>
                                <select name="city" id="city" class="form-select bg-light" required>
                                    <option value="Mumbai" <?php echo ($item['city'] === 'Mumbai') ? 'selected' : ''; ?>>Mumbai</option>
                                    <option value="Ahmedabad" <?php echo ($item['city'] === 'Ahmedabad') ? 'selected' : ''; ?>>Ahmedabad</option>
                                    <option value="New Delhi" <?php echo ($item['city'] === 'New Delhi') ? 'selected' : ''; ?>>New Delhi</option>
                                    <option value="Kolkata" <?php echo ($item['city'] === 'Kolkata') ? 'selected' : ''; ?>>Kolkata</option>
                                    <option value="Pune" <?php echo ($item['city'] === 'Pune') ? 'selected' : ''; ?>>Pune</option>
                                    <option value="Bangalore" <?php echo ($item['city'] === 'Bangalore') ? 'selected' : ''; ?>>Bangalore</option>
                                </select>
                            </div>
                            <!-- Pickup Address -->
                            <div class="col-md-6 mb-3">
                                <label for="pickup_address" class="form-label small fw-semibold text-secondary">Exact Pickup Address *</label>
                                <input type="text" name="pickup_address" id="pickup_address" class="form-control bg-light" value="<?php echo sanitize($item['pickup_address']); ?>" required>
                            </div>
                        </div>

                        <!-- Description -->
                        <div class="mb-4">
                            <label for="description" class="form-label small fw-semibold text-secondary">Item Description *</label>
                            <textarea name="description" id="description" rows="4" class="form-control bg-light" required><?php echo sanitize($item['description']); ?></textarea>
                        </div>

                        <div class="d-flex gap-3">
                            <button type="submit" name="update_donation" class="btn btn-primary flex-grow-1 py-3 fw-bold">
                                <i class="bi bi-save-fill me-1"></i> Update Details
                            </button>
                            <button type="button" class="btn btn-outline-danger py-3 px-4 fw-bold" onclick="confirmDelete()">
                                <i class="bi bi-trash-fill"></i> Delete Listing
                            </button>
                        </div>
                    </form>
                    
                    <!-- Hidden Deletion Form -->
                    <form id="deleteForm" action="" method="POST" class="d-none">
                        <input type="hidden" name="csrf_token" value="<?php echo sanitize($_SESSION['csrf_token']); ?>">
                        <input type="hidden" name="delete_donation" value="1">
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function confirmDelete() {
    Swal.fire({
        title: 'Are you sure?',
        text: "This listing will be permanently removed from Share&Care!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Yes, delete it!'
    }).then((result) => {
        if (result.isConfirmed) {
            document.getElementById('deleteForm').submit();
        }
    })
}
</script>

<?php include_once __DIR__ . '/../../includes/footer.php'; ?>
