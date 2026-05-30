<?php
/**
 * Asynchronous Geolocation City Nearby Listing Endpoint (AJAX)
 */
header("Content-Type: application/json");
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';

$city = isset($_GET['city']) ? trim(sanitize($_GET['city'])) : '';

$database = new Database();
$db = $database->getConnection();

try {
    if (empty($city)) {
        // Fallback: If logged in, use user's registered city
        if (isset($_SESSION['user_city'])) {
            $city = $_SESSION['user_city'];
        } else {
            $city = 'Mumbai'; // Global fallback
        }
    }

    // Query listings within same city area limit to 6
    $query = "SELECT d.*, 
             (SELECT image_path FROM donation_images WHERE donation_id = d.id LIMIT 1) as image 
             FROM donations d 
             WHERE d.city = :city AND d.status = 'available' 
             ORDER BY d.created_at DESC LIMIT 6";
    $stmt = $db->prepare($query);
    $stmt->execute([':city' => $city]);
    $items = $stmt->fetchAll();

    $formatted = [];
    foreach ($items as $item) {
        $formatted[] = [
            "id" => $item['id'],
            "title" => $item['title'],
            "category" => $item['category'],
            "condition" => $item['item_condition'],
            "city" => $item['city'],
            "image" => !empty($item['image']) ? BASE_URL . "uploads/items/" . $item['image'] : null
        ];
    }

    echo json_encode([
        "status" => "success",
        "city" => $city,
        "items" => $formatted
    ]);
    exit;

} catch (Exception $e) {
    echo json_encode(["status" => "error", "message" => "Queries failed: " . $e->getMessage()]);
    exit;
}
?>
