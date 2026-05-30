<?php
/**
 * Asynchronous Wishlist Toggle Handler (AJAX)
 */
header("Content-Type: application/json");
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';

// Authorization verify
if (!isset($_SESSION['user_id'])) {
    echo json_encode(["status" => "error", "message" => "Please login to bookmark items."]);
    exit;
}

$user_id = $_SESSION['user_id'];
$donation_id = isset($_POST['donation_id']) ? intval($_POST['donation_id']) : 0;

if ($donation_id <= 0) {
    echo json_encode(["status" => "error", "message" => "Invalid donation selection."]);
    exit;
}

$database = new Database();
$db = $database->getConnection();

try {
    // Check if listing already bookmarked
    $stmt = $db->prepare("SELECT id FROM wishlist WHERE user_id = :uid AND donation_id = :did LIMIT 1");
    $stmt->execute([':uid' => $user_id, ':did' => $donation_id]);

    if ($stmt->rowCount() > 0) {
        $row = $stmt->fetch();
        // Remove from wishlist
        $del_stmt = $db->prepare("DELETE FROM wishlist WHERE id = :id");
        $del_stmt->execute([':id' => $row['id']]);
        
        echo json_encode([
            "status" => "success",
            "action" => "removed",
            "message" => "Item removed from wishlist."
        ]);
        exit;
    } else {
        // Insert bookmark
        $ins_stmt = $db->prepare("INSERT INTO wishlist (user_id, donation_id) VALUES (:uid, :did)");
        $ins_stmt->execute([':uid' => $user_id, ':did' => $donation_id]);
        
        echo json_encode([
            "status" => "success",
            "action" => "added",
            "message" => "Item bookmarked to wishlist successfully!"
        ]);
        exit;
    }
} catch (Exception $e) {
    echo json_encode(["status" => "error", "message" => "Database exception: " . $e->getMessage()]);
    exit;
}
?>
