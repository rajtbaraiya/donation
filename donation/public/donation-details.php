<?php
/**
 * Share&Care - Donation Details View & Request Processor
 */
$page_title = "Item Details";
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';

$database = new Database();
$db = $database->getConnection();

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id <= 0) {
    header("Location: " . BASE_URL . "public/donations.php");
    exit;
}

// 1. Fetch item details with donor information
$query = "SELECT d.*, u.name as donor_name, u.city as donor_city, u.reward_points as donor_points 
          FROM donations d 
          JOIN users u ON d.donor_id = u.id 
          WHERE d.id = :id AND d.status != 'spam' LIMIT 1";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $id);
$stmt->execute();

if ($stmt->rowCount() === 0) {
    $_SESSION['flash_error'] = "Item not found or has been removed.";
    header("Location: " . BASE_URL . "public/donations.php");
    exit;
}
$item = $stmt->fetch();

// 2. Fetch all images
$img_query = "SELECT * FROM donation_images WHERE donation_id = :id";
$img_stmt = $db->prepare($img_query);
$img_stmt->bindParam(':id', $id);
$img_stmt->execute();
$images = $img_stmt->fetchAll();

// 3. Check if user already requested this item
$already_requested = false;
$request_status = "";
$request_id = 0;
if (isset($_SESSION['user_id'])) {
    $req_check = $db->prepare("SELECT id, status FROM requests WHERE donation_id = :donation_id AND requester_id = :requester_id LIMIT 1");
    $req_check->bindValue(':donation_id', $id);
    $req_check->bindValue(':requester_id', $_SESSION['user_id']);
    $req_check->execute();
    if ($req_check->rowCount() > 0) {
        $existing_req = $req_check->fetch();
        $already_requested = true;
        $request_status = $existing_req['status'];
        $request_id = $existing_req['id'];
    }
}

// 4. Handle Request submission
$error = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_request'])) {
    if (!isset($_SESSION['user_id'])) {
        $_SESSION['flash_error'] = "Please sign in to submit a request.";
        header("Location: " . BASE_URL . "public/login.php");
        exit;
    }

    $message = sanitize($_POST['request_message'] ?? '');
    $csrf_token = $_POST['csrf_token'] ?? '';

    if (!verify_csrf($csrf_token)) {
        $error = "CSRF verification failed.";
    } elseif ($already_requested) {
        $error = "You have already submitted a request for this item.";
    } elseif ($_SESSION['user_id'] == $item['donor_id']) {
        $error = "You cannot request your own donation item.";
    } elseif ($_SESSION['user_role'] === 'admin') {
        $error = "Administrators cannot request items.";
    } else {
        try {
            $db->beginTransaction();

            // Insert Request
            $ins_query = "INSERT INTO requests (donation_id, requester_id, message, status) 
                          VALUES (:donation_id, :requester_id, :message, 'pending')";
            $ins_stmt = $db->prepare($ins_query);
            $ins_stmt->bindValue(':donation_id', $id);
            $ins_stmt->bindValue(':requester_id', $_SESSION['user_id']);
            $ins_stmt->bindValue(':message', $message);
            $ins_stmt->execute();
            
            $new_request_id = $db->lastInsertId();

            // Trigger notification to donor
            $notif_msg = "New request received from " . $_SESSION['user_name'] . " for your item: " . $item['title'];
            $notif_stmt = $db->prepare("INSERT INTO notifications (user_id, message) VALUES (:user_id, :msg)");
            $notif_stmt->bindValue(':user_id', $item['donor_id']);
            $notif_stmt->bindValue(':msg', $notif_msg);
            $notif_stmt->execute();

            // Insert initial message to start live chat
            $welcome_msg = "System: Request submitted. Message sent to donor: \"" . $message . "\"";
            $chat_stmt = $db->prepare("INSERT INTO messages (request_id, sender_id, receiver_id, message, is_read) 
                                       VALUES (:request_id, :sender_id, :receiver_id, :message, 0)");
            $chat_stmt->bindValue(':request_id', $new_request_id);
            $chat_stmt->bindValue(':sender_id', $_SESSION['user_id']);
            $chat_stmt->bindValue(':receiver_id', $item['donor_id']);
            $chat_stmt->bindValue(':message', $message);
            $chat_stmt->execute();

            $db->commit();

            $_SESSION['flash_success'] = "Request submitted successfully! Chat with the donor is now active.";
            header("Location: " . BASE_URL . "public/donation-details.php?id=" . $id);
            exit;

        } catch (Exception $e) {
            $db->rollBack();
            $error = "Failed to submit request: " . $e->getMessage();
        }
    }
}

// 5. AI-Based Recommended items (Items of same category, excluding current item)
$ai_query = "SELECT d.*, (SELECT image_path FROM donation_images WHERE donation_id = d.id LIMIT 1) as image 
             FROM donations d 
             WHERE d.category = :category AND d.id != :id AND d.status = 'available' 
             ORDER BY d.created_at DESC LIMIT 3";
$ai_stmt = $db->prepare($ai_query);
$ai_stmt->bindValue(':category', $item['category']);
$ai_stmt->bindValue(':id', $id);
$ai_stmt->execute();
$recommended_items = $ai_stmt->fetchAll();

include_once __DIR__ . '/../includes/header.php';
?>

<div class="container py-5">
    <?php if (!empty($error)): ?>
        <div class="alert alert-danger mb-4" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i><?php echo $error; ?>
        </div>
    <?php endif; ?>

    <div class="row g-5">
        <!-- Left Column: Media Gallery & Details -->
        <div class="col-lg-7" data-aos="fade-right">
            <!-- Image Carousel -->
            <div id="itemCarousel" class="carousel slide rounded-4 overflow-hidden shadow-sm border mb-4 bg-light" data-bs-ride="carousel">
                <div class="carousel-inner">
                    <?php if (empty($images)): ?>
                        <div class="carousel-item active">
                            <div class="d-flex align-items-center justify-content-center text-secondary" style="height: 400px;">
                                <i class="bi bi-image fs-1"></i>
                            </div>
                        </div>
                    <?php else: ?>
                        <?php foreach ($images as $index => $img): ?>
                            <div class="carousel-item <?php echo ($index === 0) ? 'active' : ''; ?>">
                                <img src="<?php echo BASE_URL; ?>uploads/items/<?php echo $img['image_path']; ?>" class="d-block w-100" alt="Donation Image" style="height: 400px; object-fit: cover;">
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                <?php if (count($images) > 1): ?>
                    <button class="carousel-control-prev" type="button" data-bs-target="#itemCarousel" data-bs-slide="prev">
                        <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                        <span class="visually-hidden">Previous</span>
                    </button>
                    <button class="carousel-control-next" type="button" data-bs-target="#itemCarousel" data-bs-slide="next">
                        <span class="carousel-control-next-icon" aria-hidden="true"></span>
                        <span class="visually-hidden">Next</span>
                    </button>
                <?php endif; ?>
            </div>

            <!-- Description panel -->
            <div class="card card-premium p-4 mb-4">
                <h4 class="fw-bold font-heading text-dark mb-3">Item Description</h4>
                <p class="text-secondary leading-relaxed"><?php echo nl2br(sanitize($item['description'])); ?></p>
                
                <hr class="border-light my-4">

                <h5 class="fw-bold font-heading text-dark mb-3"><i class="bi bi-shield-shaded text-success me-2"></i>Reuse Guidelines</h5>
                <ul class="small text-secondary ps-3">
                    <li class="mb-2">Verify size, weight, and pick-up details before requesting.</li>
                    <li class="mb-2">Do not exchange money. Share&Care is a 100% free platform.</li>
                    <li class="mb-2">Coordinate the pickup timing using the built-in Live Chat.</li>
                </ul>
            </div>
        </div>

        <!-- Right Column: Specs & Request panel -->
        <div class="col-lg-5" data-aos="fade-left">
            <div class="card card-premium p-4 p-md-5 mb-4">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <span class="badge badge-sustainability"><?php echo sanitize($item['category']); ?></span>
                    <!-- Wishlist AJAX check -->
                    <?php if (isset($_SESSION['user_id']) && $_SESSION['user_role'] !== 'admin'): ?>
                        <button id="wishlistBtn" class="btn btn-sm btn-outline-danger d-flex align-items-center gap-1" data-id="<?php echo $id; ?>">
                            <i class="bi bi-heart"></i> Save to Wishlist
                        </button>
                    <?php endif; ?>
                </div>

                <h2 class="fw-bold font-heading mb-1 text-dark"><?php echo sanitize($item['title']); ?></h2>
                <p class="text-secondary small"><i class="bi bi-geo-alt-fill text-danger me-1"></i>Listed in: <strong><?php echo sanitize($item['city']); ?></strong></p>

                <!-- Item Properties -->
                <div class="table-responsive my-4">
                    <table class="table table-sm table-borderless small mb-0">
                        <tbody>
                            <tr>
                                <td class="text-secondary py-2" style="width: 40%;">Condition:</td>
                                <td class="fw-semibold text-capitalize text-success py-2"><?php echo sanitize($item['item_condition']); ?></td>
                            </tr>
                            <tr>
                                <td class="text-secondary py-2">Quantity available:</td>
                                <td class="fw-semibold py-2"><?php echo intval($item['quantity']); ?> units</td>
                            </tr>
                            <tr>
                                <td class="text-secondary py-2">Scheduled Pickup:</td>
                                <td class="fw-semibold text-primary py-2"><?php echo format_date($item['pickup_date']); ?></td>
                            </tr>
                            <tr>
                                <td class="text-secondary py-2">Location Area:</td>
                                <td class="fw-semibold py-2">
                                    <?php 
                                    if ($already_requested && $request_status === 'approved') {
                                        echo sanitize($item['pickup_address']);
                                    } else {
                                        echo '<span class="text-muted"><i class="bi bi-lock-fill me-1"></i>Locked until approval</span>';
                                    }
                                    ?>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Donor profile details card -->
                <div class="p-3 bg-light rounded-3 mb-4 d-flex align-items-center gap-3">
                    <div class="bg-success text-white rounded-circle fw-bold text-center" style="width: 45px; height: 45px; line-height: 45px;">
                        <?php echo strtoupper(substr($item['donor_name'], 0, 1)); ?>
                    </div>
                    <div>
                        <h6 class="fw-bold mb-0 small">Donor: <?php echo sanitize($item['donor_name']); ?></h6>
                        <span class="text-muted" style="font-size: 0.7rem;"><i class="bi bi-star-fill text-warning me-1"></i>Points: <?php echo $item['donor_points']; ?> pts</span>
                    </div>
                </div>

                <!-- Request Actions Form -->
                <?php if (!isset($_SESSION['user_id'])): ?>
                    <a href="<?php echo BASE_URL; ?>public/login.php" class="btn btn-success w-100 py-2.5 fw-bold shadow-sm d-flex align-items-center justify-content-center gap-2">
                        <i class="bi bi-box-arrow-in-right"></i> Login to Request Item
                    </a>
                <?php elseif ($_SESSION['user_id'] == $item['donor_id']): ?>
                    <div class="alert alert-info small text-center mb-0" role="alert">
                        <i class="bi bi-info-circle me-1"></i> You listed this item.
                    </div>
                    <a href="<?php echo BASE_URL; ?>dashboard/donor/my-donations.php" class="btn btn-outline-success w-100 mt-3 py-2 fw-semibold">
                        Go to My Donations
                    </a>
                <?php elseif ($already_requested): ?>
                    <div class="alert alert-success d-flex flex-column align-items-center p-3 mb-0" role="alert">
                        <span class="small text-uppercase fw-bold mb-1">Request Status</span>
                        <h5 class="fw-bold text-capitalize mb-2">
                            <?php 
                            if ($request_status === 'pending') echo '<span class="text-warning">Pending Review</span>';
                            elseif ($request_status === 'approved') echo '<span class="text-success">Approved!</span>';
                            elseif ($request_status === 'rejected') echo '<span class="text-danger">Declined</span>';
                            else echo '<span class="text-primary">' . $request_status . '</span>';
                            ?>
                        </h5>
                        <p class="small text-center text-muted mb-3">Donor communication chat is open for this listing.</p>
                        <a href="<?php echo BASE_URL; ?>dashboard/shared/messages.php?request_id=<?php echo $request_id; ?>" class="btn btn-success btn-sm px-4 py-2 fw-semibold">
                            <i class="bi bi-chat-fill me-1"></i> Open Chat Room
                        </a>
                    </div>
                <?php elseif ($_SESSION['user_role'] === 'admin'): ?>
                    <div class="alert alert-secondary text-center small mb-0">
                        <i class="bi bi-shield-slash-fill me-1"></i> Admin profiles cannot request reuse items.
                    </div>
                <?php else: ?>
                    <form action="" method="POST" class="needs-validation">
                        <input type="hidden" name="csrf_token" value="<?php echo sanitize($_SESSION['csrf_token']); ?>">
                        
                        <div class="mb-3">
                            <label for="request_message" class="form-label small fw-semibold text-secondary">Purpose of Request *</label>
                            <textarea name="request_message" id="request_message" rows="3" class="form-control bg-light" placeholder="Describe why you need this item or when you can pickup..." required></textarea>
                        </div>
                        
                        <button type="submit" name="submit_request" class="btn btn-primary w-100 py-3 fw-bold shadow-sm d-flex align-items-center justify-content-center gap-2">
                            <i class="bi bi-send-fill"></i> Submit Request
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- AI Recommendations Carousel Section -->
    <?php if (!empty($recommended_items)): ?>
        <hr class="border-light my-5">
        <div class="mt-4" data-aos="fade-up">
            <h3 class="fw-bold font-heading mb-1"><i class="bi bi-stars text-success me-2"></i>Recommended Items</h3>
            <p class="text-secondary mb-4">Related listings within the <strong><?php echo sanitize($item['category']); ?></strong> category</p>
            
            <div class="row g-4">
                <?php foreach ($recommended_items as $rec): ?>
                    <div class="col-md-4">
                        <div class="card card-premium overflow-hidden h-100">
                            <?php if (!empty($rec['image'])): ?>
                                <img src="<?php echo BASE_URL; ?>uploads/items/<?php echo $rec['image']; ?>" class="card-img-top" alt="<?php echo sanitize($rec['title']); ?>" style="height: 180px; object-fit: cover;">
                            <?php else: ?>
                                <div class="bg-secondary bg-opacity-10 d-flex align-items-center justify-content-center text-secondary" style="height: 180px;">
                                    <i class="bi bi-image fs-2"></i>
                                </div>
                            <?php endif; ?>
                            <div class="card-body p-4 d-flex flex-column">
                                <h5 class="fw-bold card-title mb-2 font-heading"><?php echo sanitize($rec['title']); ?></h5>
                                <p class="card-text text-secondary small text-truncate mb-3"><?php echo sanitize($rec['description']); ?></p>
                                <a href="<?php echo BASE_URL; ?>public/donation-details.php?id=<?php echo $rec['id']; ?>" class="btn btn-outline-primary btn-sm mt-auto">View Item</a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Wishlist integration JS -->
<script>
document.addEventListener("DOMContentLoaded", function() {
    const wishBtn = document.getElementById("wishlistBtn");
    if (wishBtn) {
        // Fetch current wishlist state
        const itemId = wishBtn.getAttribute("data-id");
        
        wishBtn.addEventListener("click", function() {
            fetch("<?php echo BASE_URL; ?>api/toggle-wishlist.php", {
                method: "POST",
                headers: { "Content-Type": "application/x-www-form-urlencoded" },
                body: `donation_id=${itemId}`
            })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    Swal.fire({
                        icon: 'success',
                        title: data.action === 'added' ? 'Saved!' : 'Removed!',
                        text: data.message,
                        timer: 2000,
                        showConfirmButton: false
                    });
                    if (data.action === 'added') {
                        wishBtn.classList.remove("btn-outline-danger");
                        wishBtn.classList.add("btn-danger");
                        wishBtn.innerHTML = `<i class="bi bi-heart-fill"></i> Saved`;
                    } else {
                        wishBtn.classList.remove("btn-danger");
                        wishBtn.classList.add("btn-outline-danger");
                        wishBtn.innerHTML = `<i class="bi bi-heart"></i> Save to Wishlist`;
                    }
                } else {
                    Swal.fire('Error', data.message || 'Verification failed.', 'error');
                }
            })
            .catch(err => {
                console.error("Wishlist error", err);
            });
        });
    }
});
</script>

<?php include_once __DIR__ . '/../includes/footer.php'; ?>
