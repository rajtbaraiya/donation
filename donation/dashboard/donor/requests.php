<?php
/**
 * Share&Care - Donor Received Requests Processing Dashboard
 */
$page_title = "Manage Received Requests";
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/auth_check.php';

restrict_to_donor();

$user_id = $_SESSION['user_id'];
$database = new Database();
$db = $database->getConnection();

// Handle Actions (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $request_id = isset($_POST['request_id']) ? intval($_POST['request_id']) : 0;
    $action = $_POST['action'] ?? '';
    $csrf_token = $_POST['csrf_token'] ?? '';

    if (!verify_csrf($csrf_token)) {
        $_SESSION['flash_error'] = "CSRF verification failed.";
    } elseif ($request_id > 0 && !empty($action)) {
        try {
            // Verify that this request belongs to one of the donor's donations
            $verify_query = "SELECT r.*, d.title as item_title, d.donor_id, d.id as donation_id, u.name as requester_name 
                             FROM requests r 
                             JOIN donations d ON r.donation_id = d.id 
                             JOIN users u ON r.requester_id = u.id 
                             WHERE r.id = :request_id AND d.donor_id = :donor_id LIMIT 1";
            $v_stmt = $db->prepare($verify_query);
            $v_stmt->execute([':request_id' => $request_id, ':donor_id' => $user_id]);

            if ($v_stmt->rowCount() === 0) {
                throw new Exception("Unauthorized request modification access denied.");
            }
            $req_data = $v_stmt->fetch();
            $donation_id = $req_data['donation_id'];
            $requester_id = $req_data['requester_id'];
            $item_title = $req_data['item_title'];

            $db->beginTransaction();

            if ($action === 'approve') {
                // 1. Approve this request
                $up_stmt = $db->prepare("UPDATE requests SET status = 'approved' WHERE id = :id");
                $up_stmt->execute([':id' => $request_id]);

                // 2. Reject other requests for this item
                $rej_stmt = $db->prepare("UPDATE requests SET status = 'rejected' WHERE donation_id = :donation_id AND id != :id");
                $rej_stmt->execute([':donation_id' => $donation_id, ':id' => $request_id]);

                // 3. Mark donation status as requested
                $don_stmt = $db->prepare("UPDATE donations SET status = 'requested' WHERE id = :id");
                $don_stmt->execute([':id' => $donation_id]);

                // 4. Create notification for approved requester
                $msg_app = "Your request for the item \"" . $item_title . "\" was APPROVED by the donor! You can now arrange coordinates in Live Chat.";
                $not_stmt1 = $db->prepare("INSERT INTO notifications (user_id, message) VALUES (:uid, :msg)");
                $not_stmt1->execute([':uid' => $requester_id, ':msg' => $msg_app]);

                // 5. Create notifications for rejected requesters
                // First get all other requesters
                $other_reqs = $db->prepare("SELECT requester_id FROM requests WHERE donation_id = :donation_id AND id != :id");
                $other_reqs->execute([':donation_id' => $donation_id, ':id' => $request_id]);
                $others = $other_reqs->fetchAll(PDO::FETCH_COLUMN);

                foreach ($others as $oth_uid) {
                    $msg_rej = "Your request for \"" . $item_title . "\" was declined. The donor chose another recipient.";
                    $not_stmt2 = $db->prepare("INSERT INTO notifications (user_id, message) VALUES (:uid, :msg)");
                    $not_stmt2->execute([':uid' => $oth_uid, ':msg' => $msg_rej]);
                }

                $_SESSION['flash_success'] = "Request approved! The messaging channel is open.";

            } elseif ($action === 'schedule') {
                // Update status to scheduled
                $up_stmt = $db->prepare("UPDATE requests SET status = 'pickup_scheduled' WHERE id = :id");
                $up_stmt->execute([':id' => $request_id]);

                $msg = "Pickup has been scheduled for \"" . $item_title . "\". Track the timeline status on your dashboard.";
                $not = $db->prepare("INSERT INTO notifications (user_id, message) VALUES (:uid, :msg)");
                $not->execute([':uid' => $requester_id, ':msg' => $msg]);

                $_SESSION['flash_success'] = "Logistics scheduled successfully.";

            } elseif ($action === 'out_for_pickup') {
                // Update status
                $up_stmt = $db->prepare("UPDATE requests SET status = 'out_for_pickup' WHERE id = :id");
                $up_stmt->execute([':id' => $request_id]);

                $msg = "The item \"" . $item_title . "\" is out for pickup/delivery!";
                $not = $db->prepare("INSERT INTO notifications (user_id, message) VALUES (:uid, :msg)");
                $not->execute([':uid' => $requester_id, ':msg' => $msg]);

                $_SESSION['flash_success'] = "Status changed to Out for Pickup.";

            } elseif ($action === 'delivered') {
                // 1. Update request status to delivered
                $up_stmt = $db->prepare("UPDATE requests SET status = 'delivered' WHERE id = :id");
                $up_stmt->execute([':id' => $request_id]);

                // 2. Update donation status to delivered
                $don_stmt = $db->prepare("UPDATE donations SET status = 'delivered' WHERE id = :id");
                $don_stmt->execute([':id' => $donation_id]);

                // 3. Award 50 points to donor
                $points_to_add = 50;
                $pt_stmt = $db->prepare("UPDATE users SET reward_points = reward_points + :pts WHERE id = :uid");
                $pt_stmt->execute([':pts' => $points_to_add, ':uid' => $user_id]);

                // 4. Log reward points reason
                $log_stmt = $db->prepare("INSERT INTO reward_points (user_id, points_added, reason) VALUES (:uid, :pts, :reason)");
                $log_stmt->execute([':uid' => $user_id, ':pts' => $points_to_add, ':reason' => "Donation of " . $item_title . " completed"]);

                // 5. Generate and issue Certificate code
                $cert_code = "CERT-" . date('Y') . "-" . strtoupper(bin2hex(random_bytes(3)));
                $cert_stmt = $db->prepare("INSERT INTO certificates (user_id, donation_id, certificate_code) VALUES (:uid, :did, :code)");
                $cert_stmt->execute([':uid' => $requester_id, ':did' => $donation_id, ':code' => $cert_code]);

                // 6. Notifications
                $msg_donor = "Thank you for donating! You earned " . $points_to_add . " reward points. Check your badges.";
                $not_d = $db->prepare("INSERT INTO notifications (user_id, message) VALUES (:uid, :msg)");
                $not_d->execute([':uid' => $user_id, ':msg' => $msg_donor]);

                $msg_rec = "Your request for \"" . $item_title . "\" was marked as DELIVERED. Download your official Certificate of Impact now!";
                $not_r = $db->prepare("INSERT INTO notifications (user_id, message) VALUES (:uid, :msg)");
                $not_r->execute([':uid' => $requester_id, ':msg' => $msg_rec]);

                $_SESSION['flash_success'] = "Donation completed! Reward points awarded and impact certificate generated.";

            } elseif ($action === 'reject') {
                $up_stmt = $db->prepare("UPDATE requests SET status = 'rejected' WHERE id = :id");
                $up_stmt->execute([':id' => $request_id]);

                $msg = "Your request for \"" . $item_title . "\" was declined by the donor.";
                $not = $db->prepare("INSERT INTO notifications (user_id, message) VALUES (:uid, :msg)");
                $not->execute([':uid' => $requester_id, ':msg' => $msg]);

                $_SESSION['flash_success'] = "Request declined successfully.";
            }

            $db->commit();
            header("Location: " . BASE_URL . "dashboard/donor/requests.php");
            exit;

        } catch (Exception $e) {
            if ($db->inTransaction()) $db->rollBack();
            $_SESSION['flash_error'] = "Action failed: " . $e->getMessage();
        }
    }
}

// Fetch all requests received for this donor's items
$requests = [];
try {
    $q = "SELECT r.*, d.title as item_title, d.status as item_status, u.name as requester_name, u.phone as requester_phone, u.role as requester_role 
          FROM requests r 
          JOIN donations d ON r.donation_id = d.id 
          JOIN users u ON r.requester_id = u.id 
          WHERE d.donor_id = :donor_id 
          ORDER BY r.requested_date DESC";
    $stmt = $db->prepare($q);
    $stmt->execute([':donor_id' => $user_id]);
    $requests = $stmt->fetchAll();
} catch (Exception $e) {
    error_log("Failed to fetch received requests: " . $e->getMessage());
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
                <h3 class="fw-bold font-heading mb-1 text-success">Requests Received</h3>
                <p class="text-secondary small mb-0">Approve claims, coordinate pickups, and progress shipping timelines</p>
            </div>
        </div>

        <!-- Table Panel -->
        <div class="card card-premium bg-white p-4" data-aos="fade-up">
            <div class="table-responsive">
                <table class="table table-hover align-middle small mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Item Requested</th>
                            <th>Requester</th>
                            <th>Intro Message</th>
                            <th>Submitted Date</th>
                            <th>Shipping Status</th>
                            <th>Control Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($requests)): ?>
                            <tr>
                                <td colspan="6" class="text-center py-5 text-secondary">
                                    <i class="bi bi-inbox-fill display-4 text-muted mb-2"></i>
                                    <p class="mb-0">No requests submitted for your items yet.</p>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($requests as $r): ?>
                                <tr>
                                    <td class="fw-bold text-dark"><?php echo sanitize($r['item_title']); ?></td>
                                    <td>
                                        <div class="fw-semibold"><?php echo sanitize($r['requester_name']); ?></div>
                                        <div class="text-muted text-capitalize" style="font-size: 0.7rem;"><?php echo sanitize($r['requester_role']); ?> | <?php echo sanitize($r['requester_phone']); ?></div>
                                    </td>
                                    <td>
                                        <div class="text-truncate" style="max-width: 200px;" title="<?php echo sanitize($r['message']); ?>">
                                            <?php echo sanitize($r['message'] ?? 'No text added.'); ?>
                                        </div>
                                    </td>
                                    <td><?php echo format_date($r['requested_date']); ?></td>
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
                                    <td>
                                        <form action="" method="POST" class="d-inline">
                                            <input type="hidden" name="csrf_token" value="<?php echo sanitize($_SESSION['csrf_token']); ?>">
                                            <input type="hidden" name="request_id" value="<?php echo $r['id']; ?>">
                                            
                                            <?php if ($r['status'] === 'pending'): ?>
                                                <button type="submit" name="action" value="approve" class="btn btn-success btn-xs py-1 px-2.5 rounded shadow-sm fw-semibold mb-1">Approve</button>
                                                <button type="submit" name="action" value="reject" class="btn btn-outline-danger btn-xs py-1 px-2.5 rounded mb-1">Decline</button>
                                            <?php elseif ($r['status'] === 'approved'): ?>
                                                <button type="submit" name="action" value="schedule" class="btn btn-primary btn-xs py-1 px-2.5 rounded shadow-sm mb-1">Schedule Logistics</button>
                                            <?php elseif ($r['status'] === 'pickup_scheduled'): ?>
                                                <button type="submit" name="action" value="out_for_pickup" class="btn btn-info text-white btn-xs py-1 px-2.5 rounded mb-1">Mark Out for Pickup</button>
                                            <?php elseif ($r['status'] === 'out_for_pickup'): ?>
                                                <button type="submit" name="action" value="delivered" class="btn btn-success btn-xs py-1 px-2.5 rounded mb-1">Mark Delivered</button>
                                            <?php else: ?>
                                                <span class="text-muted small">No action required</span>
                                            <?php endif; ?>
                                        </form>
                                        
                                        <!-- Quick Chat shortcut button -->
                                        <?php if ($r['status'] !== 'rejected'): ?>
                                            <a href="<?php echo BASE_URL; ?>dashboard/shared/messages.php?request_id=<?php echo $r['id']; ?>" class="btn btn-light btn-xs border py-1 px-2.5 rounded d-inline-block">
                                                <i class="bi bi-chat-dots-fill text-success"></i> Chat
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
