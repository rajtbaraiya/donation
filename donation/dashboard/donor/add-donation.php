<?php
/**
 * Share&Care - Add Donation Item
 */
$page_title = "List Item for Donation";
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/auth_check.php';

restrict_to_donor();

$user_id = $_SESSION['user_id'];
$user_city = $_SESSION['user_city'] ?? 'Mumbai';

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_donation'])) {
    $title = sanitize($_POST['title']);
    $description = sanitize($_POST['description']);
    $category = sanitize($_POST['category']);
    $condition = sanitize($_POST['condition']);
    $quantity = intval($_POST['quantity'] ?? 1);
    $pickup_address = sanitize($_POST['pickup_address']);
    $city = sanitize($_POST['city']);
    $pickup_date = sanitize($_POST['pickup_date']);
    $csrf_token = $_POST['csrf_token'] ?? '';

    // Validations
    if (!verify_csrf($csrf_token)) {
        $error = "CSRF verification failed. Security protection is active.";
    } elseif (empty($title) || empty($description) || empty($category) || empty($condition) || empty($pickup_address) || empty($city) || empty($pickup_date)) {
        $error = "Please fill in all required fields.";
    } elseif (strtotime($pickup_date) < strtotime(date('Y-m-d'))) {
        $error = "Pickup date cannot be in the past.";
    } elseif (!isset($_FILES['images']) || empty($_FILES['images']['name'][0])) {
        $error = "Please upload at least one image of the item.";
    } else {
        try {
            $database = new Database();
            $db = $database->getConnection();
            
            $db->beginTransaction();

            // Insert donation item
            $ins_query = "INSERT INTO donations (donor_id, title, description, category, item_condition, quantity, pickup_address, city, pickup_date, status) 
                          VALUES (:donor_id, :title, :description, :category, :item_condition, :quantity, :pickup_address, :city, :pickup_date, 'available')";
            $stmt = $db->prepare($ins_query);
            $stmt->bindParam(':donor_id', $user_id);
            $stmt->bindParam(':title', $title);
            $stmt->bindParam(':description', $description);
            $stmt->bindParam(':category', $category);
            $stmt->bindParam(':item_condition', $condition);
            $stmt->bindParam(':quantity', $quantity);
            $stmt->bindParam(':pickup_address', $pickup_address);
            $stmt->bindParam(':city', $city);
            $stmt->bindParam(':pickup_date', $pickup_date);
            $stmt->execute();
            
            $donation_id = $db->lastInsertId();

            // Upload multiple files
            $total_files = count($_FILES['images']['name']);
            $allowed_exts = ['jpg', 'jpeg', 'png', 'webp'];
            $upload_dir = __DIR__ . '/../../uploads/items/';

            // Ensure upload directory is writable
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }

            for ($i = 0; $i < $total_files; $i++) {
                $file_name = $_FILES['images']['name'][$i];
                $file_tmp = $_FILES['images']['tmp_name'][$i];
                $file_size = $_FILES['images']['size'][$i];
                $file_err = $_FILES['images']['error'][$i];

                if ($file_err === 0) {
                    $ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
                    
                    if (!in_array($ext, $allowed_exts)) {
                        throw new Exception("File type rejected. Allowed: " . implode(', ', $allowed_exts));
                    }
                    if ($file_size > 5 * 1024 * 1024) {
                        throw new Exception("File size limit exceeded. Max 5MB allowed per photo.");
                    }

                    // Save with unique secure hash name
                    $new_file_name = uniqid('item_', true) . '.' . $ext;
                    $target_path = $upload_dir . $new_file_name;

                    if (move_uploaded_file($file_tmp, $target_path)) {
                        // Store path in database
                        $img_query = "INSERT INTO donation_images (donation_id, image_path) VALUES (:donation_id, :image_path)";
                        $img_stmt = $db->prepare($img_query);
                        $img_stmt->bindParam(':donation_id', $donation_id);
                        $img_stmt->bindParam(':image_path', $new_file_name);
                        $img_stmt->execute();
                    } else {
                        throw new Exception("Failed to save uploaded image.");
                    }
                }
            }

            // Notification
            $notif_msg = "Successfully listed item: " . $title . ". Complete the pickup to earn 50 reward points!";
            $notif_stmt = $db->prepare("INSERT INTO notifications (user_id, message) VALUES (:user_id, :msg)");
            $notif_stmt->execute([':user_id' => $user_id, ':msg' => $notif_msg]);

            $db->commit();

            $_SESSION['flash_success'] = "Donation item added successfully!";
            header("Location: " . BASE_URL . "dashboard/donor/my-donations.php");
            exit;

        } catch (Exception $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            $error = "Transaction failed: " . $e->getMessage();
        }
    }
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
                <h3 class="fw-bold font-heading mb-1 text-success">List Item for Reuse</h3>
                <p class="text-secondary small mb-0">Help reduce waste by donating clothing packs or furniture units to neighbors</p>
            </div>
        </div>

        <div class="row">
            <div class="col-lg-8" data-aos="fade-up">
                <div class="card glass-panel p-4 p-md-5 bg-white">
                    <?php if (!empty($error)): ?>
                        <div class="alert alert-danger mb-4 small" role="alert">
                            <i class="bi bi-exclamation-triangle-fill me-2"></i><?php echo $error; ?>
                        </div>
                    <?php endif; ?>

                    <form action="" method="POST" enctype="multipart/form-data" class="needs-validation">
                        <input type="hidden" name="csrf_token" value="<?php echo sanitize($_SESSION['csrf_token']); ?>">

                        <!-- Title -->
                        <div class="mb-3">
                            <label for="title" class="form-label small fw-semibold text-secondary">Item Title/Name *</label>
                            <input type="text" name="title" id="title" class="form-control bg-light" placeholder="E.g. Warm Winter Jackets Pack, Sturdy Wooden Study Table" required>
                        </div>

                        <div class="row">
                            <!-- Category -->
                            <div class="col-md-6 mb-3">
                                <label for="category" class="form-label small fw-semibold text-secondary">Category *</label>
                                <select name="category" id="category" class="form-select bg-light" required>
                                    <option value="" disabled selected>Select category</option>
                                    <option value="clothes">Clothes</option>
                                    <option value="furniture">Furniture</option>
                                    <option value="appliances">Appliances</option>
                                    <option value="books">Books</option>
                                    <option value="toys">Toys & Games</option>
                                    <option value="others">Others</option>
                                </select>
                            </div>
                            <!-- Condition -->
                            <div class="col-md-6 mb-3">
                                <label for="condition" class="form-label small fw-semibold text-secondary">Condition *</label>
                                <select name="condition" id="condition" class="form-select bg-light" required>
                                    <option value="" disabled selected>Item condition level</option>
                                    <option value="new">Brand New</option>
                                    <option value="like_new">Like New</option>
                                    <option value="good">Good condition</option>
                                    <option value="fair">Fair condition</option>
                                </select>
                            </div>
                        </div>

                        <div class="row">
                            <!-- Quantity -->
                            <div class="col-md-6 mb-3">
                                <label for="quantity" class="form-label small fw-semibold text-secondary">Quantity Available *</label>
                                <input type="number" name="quantity" id="quantity" class="form-control bg-light" min="1" value="1" required>
                            </div>
                            <!-- Pickup Date -->
                            <div class="col-md-6 mb-3">
                                <label for="pickup_date" class="form-label small fw-semibold text-secondary">Pickup Scheduled Date *</label>
                                <input type="date" name="pickup_date" id="pickup_date" class="form-control bg-light" min="<?php echo date('Y-m-d'); ?>" required>
                            </div>
                        </div>

                        <!-- Multi-Image Upload -->
                        <div class="mb-3">
                            <label for="images" class="form-label small fw-semibold text-secondary">Upload Item Photos *</label>
                            <input type="file" name="images[]" id="images" class="form-control bg-light" multiple accept="image/*" required>
                            <div class="form-text small text-muted">You can select multiple photos at once. Supported extensions: JPG, PNG, WEBP. Max size: 5MB per file.</div>
                        </div>

                        <div class="row">
                            <!-- City -->
                            <div class="col-md-6 mb-3">
                                <label for="city" class="form-label small fw-semibold text-secondary">City/Hub *</label>
                                <select name="city" id="city" class="form-select bg-light" required>
                                    <option value="Mumbai" <?php echo ($user_city === 'Mumbai') ? 'selected' : ''; ?>>Mumbai</option>
                                    <option value="Ahmedabad" <?php echo ($user_city === 'Ahmedabad') ? 'selected' : ''; ?>>Ahmedabad</option>
                                    <option value="New Delhi" <?php echo ($user_city === 'New Delhi') ? 'selected' : ''; ?>>New Delhi</option>
                                    <option value="Kolkata" <?php echo ($user_city === 'Kolkata') ? 'selected' : ''; ?>>Kolkata</option>
                                    <option value="Pune" <?php echo ($user_city === 'Pune') ? 'selected' : ''; ?>>Pune</option>
                                    <option value="Bangalore" <?php echo ($user_city === 'Bangalore') ? 'selected' : ''; ?>>Bangalore</option>
                                </select>
                            </div>
                            <!-- Pickup Address -->
                            <div class="col-md-6 mb-3">
                                <label for="pickup_address" class="form-label small fw-semibold text-secondary">Exact Pickup Address *</label>
                                <input type="text" name="pickup_address" id="pickup_address" class="form-control bg-light" placeholder="E.g. Flat 402, Green Meadows" required>
                            </div>
                        </div>

                        <!-- Description -->
                        <div class="mb-4">
                            <label for="description" class="form-label small fw-semibold text-secondary">Item Description / Pickup Details *</label>
                            <textarea name="description" id="description" rows="4" class="form-control bg-light" placeholder="Specify fabric details, study table dimensions, appliances operational state or clean instructions..." required></textarea>
                        </div>

                        <button type="submit" name="add_donation" class="btn btn-primary w-100 py-3 fw-bold d-flex align-items-center justify-content-center gap-2">
                            <i class="bi bi-cloud-arrow-up-fill"></i> List Donation Item
                        </button>
                    </form>
                </div>
            </div>

            <!-- Helpful side card -->
            <div class="col-lg-4 mt-4 mt-lg-0" data-aos="fade-left">
                <div class="card glass-panel p-4 mb-4 bg-white">
                    <h5 class="fw-bold mb-3 font-heading text-success"><i class="bi bi-lightbulb-fill text-warning me-2"></i>Quality Guidelines</h5>
                    <ul class="list-unstyled small text-secondary">
                        <li class="mb-3 d-flex gap-2">
                            <i class="bi bi-check-circle-fill text-success mt-1"></i>
                            <span>Sanitize clothing: Wash and fold garments before handing over.</span>
                        </li>
                        <li class="mb-3 d-flex gap-2">
                            <i class="bi bi-check-circle-fill text-success mt-1"></i>
                            <span>Include all accessories: For games or appliances, package mixing cups, charger cables, or manuals.</span>
                        </li>
                        <li class="mb-0 d-flex gap-2">
                            <i class="bi bi-check-circle-fill text-success mt-1"></i>
                            <span>Set accurate calendar dates: Choose dates you are definitely available at home for doorstep pickups.</span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include_once __DIR__ . '/../../includes/footer.php'; ?>
