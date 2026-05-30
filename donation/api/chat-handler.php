<?php
/**
 * Asynchronous AJAX Live Chat Handler Endpoint
 */
header("Content-Type: application/json");
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';

// Auth checks
if (!isset($_SESSION['user_id'])) {
    echo json_encode(["status" => "error", "message" => "Authentication required."]);
    exit;
}

$user_id = $_SESSION['user_id'];
$database = new Database();
$db = $database->getConnection();

// --- GET Request: Load Chat messages ---
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $request_id = isset($_GET['request_id']) ? intval($_GET['request_id']) : 0;

    if ($request_id <= 0) {
        echo json_encode(["status" => "error", "message" => "Invalid request parameters."]);
        exit;
    }

    try {
        // Verify user participates in the request thread (as receiver or donor owner)
        $verify_q = "SELECT r.id FROM requests r 
                     JOIN donations d ON r.donation_id = d.id 
                     WHERE r.id = :rid AND (r.requester_id = :uid OR d.donor_id = :uid) LIMIT 1";
        $v_stmt = $db->prepare($verify_q);
        $v_stmt->execute([':rid' => $request_id, ':uid' => $user_id]);

        if ($v_stmt->rowCount() === 0) {
            echo json_encode(["status" => "error", "message" => "Unauthorized access to thread details."]);
            exit;
        }

        // Fetch messages
        $msg_stmt = $db->prepare("SELECT * FROM messages WHERE request_id = :rid ORDER BY sent_at ASC");
        $msg_stmt->execute([':rid' => $request_id]);
        $messages = $msg_stmt->fetchAll();

        // Mark incoming messages as read (where receiver is the current user)
        $read_stmt = $db->prepare("UPDATE messages SET is_read = 1 WHERE request_id = :rid AND receiver_id = :uid");
        $read_stmt->execute([':rid' => $request_id, ':uid' => $user_id]);

        // Format dates nicely for JS rendering
        $formatted_messages = [];
        foreach ($messages as $m) {
            $formatted_messages[] = [
                "sender_id" => $m['sender_id'],
                "receiver_id" => $m['receiver_id'],
                "message" => $m['message'],
                "sent_at" => date('h:i A', strtotime($m['sent_at']))
            ];
        }

        echo json_encode(["status" => "success", "messages" => $formatted_messages]);
        exit;

    } catch (Exception $e) {
        echo json_encode(["status" => "error", "message" => "Query failed: " . $e->getMessage()]);
        exit;
    }
}

// --- POST Request: Send message ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $request_id = isset($_POST['request_id']) ? intval($_POST['request_id']) : 0;
    $receiver_id = isset($_POST['receiver_id']) ? intval($_POST['receiver_id']) : 0;
    $message = isset($_POST['message']) ? trim($_POST['message']) : '';
    $csrf_token = $_POST['csrf_token'] ?? '';

    // Verify token
    if (!verify_csrf($csrf_token)) {
        echo json_encode(["status" => "error", "message" => "CSRF token validation failed."]);
        exit;
    }

    if ($request_id <= 0 || $receiver_id <= 0 || empty($message)) {
        echo json_encode(["status" => "error", "message" => "Empty message fields or invalid targets."]);
        exit;
    }

    try {
        // Verify sender owns or requested the item
        $verify_q = "SELECT r.id FROM requests r 
                     JOIN donations d ON r.donation_id = d.id 
                     WHERE r.id = :rid AND (r.requester_id = :uid OR d.donor_id = :uid) LIMIT 1";
        $v_stmt = $db->prepare($verify_q);
        $v_stmt->execute([':rid' => $request_id, ':uid' => $user_id]);

        if ($v_stmt->rowCount() === 0) {
            echo json_encode(["status" => "error", "message" => "Access denied."]);
            exit;
        }

        // Insert message
        $ins_query = "INSERT INTO messages (request_id, sender_id, receiver_id, message, is_read) 
                      VALUES (:request_id, :sender_id, :receiver_id, :message, 0)";
        $ins_stmt = $db->prepare($ins_query);
        $ins_stmt->execute([
            ':request_id' => $request_id,
            ':sender_id' => $user_id,
            ':receiver_id' => $receiver_id,
            ':message' => $message
        ]);

        echo json_encode(["status" => "success", "message" => "Message sent."]);
        exit;

    } catch (Exception $e) {
        echo json_encode(["status" => "error", "message" => "Transmission failed: " . $e->getMessage()]);
        exit;
    }
}
?>
