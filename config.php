<?php
// Database Configuration
define('DB_HOST', '127.0.0.1');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'mrfoodie');

// Create database connection
function getDBConnection() {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, 3307);
    if ($conn->connect_error) {
        die(json_encode(['success' => false, 'message' => 'Database connection failed: ' . $conn->connect_error]));
    }
    $conn->set_charset("utf8mb4");
    return $conn;
}

// Helper function to send JSON response
function sendResponse($success, $message, $data = null, $statusCode = 200) {
    http_response_code($statusCode);
    header('Content-Type: application/json');
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data' => $data
    ]);
    exit();
}

// Helper function to log user activities
function logActivity($conn, $userId, $actionType, $description, $itemName = null, $metadata = null) {
    $metadataJson = $metadata ? json_encode($metadata) : null;
    $stmt = $conn->prepare("INSERT INTO user_activities (user_id, action_type, action_description, item_name, metadata) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("issss", $userId, $actionType, $description, $itemName, $metadataJson);
    $stmt->execute();
}

?>

