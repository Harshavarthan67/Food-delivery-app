<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Content-Type: application/json");

// Handle preflight request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once '../config.php';

$conn = getDBConnection();
$method = $_SERVER['REQUEST_METHOD'];

// Get user from token
function getUserFromToken($conn) {
    $headers = getallheaders();
    $token = $headers['Authorization'] ?? '';
    $token = str_replace('Bearer ', '', $token);
    
    if (empty($token)) {
        return null;
    }
    
    $stmt = $conn->prepare("SELECT us.user_id, u.email FROM user_sessions us 
                            JOIN users u ON us.user_id = u.id 
                            WHERE us.session_token = ? AND us.expires_at > NOW()");
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        return null;
    }
    
    return $result->fetch_assoc();
}

$user = getUserFromToken($conn);
if (!$user) {
    sendResponse(false, 'Unauthorized', null, 401);
}

$userId = $user['user_id'];

if ($method === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    $items = $data['items'] ?? [];
    $totalAmount = $data['total_amount'] ?? 0;
    
    if (empty($items)) {
        sendResponse(false, 'No items in order', null, 400);
    }
    
    $conn->begin_transaction();
    
    try {
        $stmt = $conn->prepare("INSERT INTO orders (user_id, total_amount, order_status) VALUES (?, ?, 'pending')");
        $stmt->bind_param("id", $userId, $totalAmount);
        $stmt->execute();
        $orderId = $conn->insert_id;
        
        $stmt = $conn->prepare("INSERT INTO order_items (order_id, item_name, item_price, quantity) VALUES (?, ?, ?, ?)");
        foreach ($items as $item) {
            $stmt->bind_param("isdi", $orderId, $item['name'], $item['price'], $item['quantity']);
            $stmt->execute();
        }
        
        $stmt = $conn->prepare("DELETE FROM cart_items WHERE user_id = ?");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        
        $conn->commit();
        sendResponse(true, 'Order placed successfully', ['order_id' => $orderId]);
    } catch (Exception $e) {
        $conn->rollback();
        sendResponse(false, 'Order failed: ' . $e->getMessage(), null, 500);
    }
} elseif ($method === 'GET') {
    $stmt = $conn->prepare("SELECT o.id, o.total_amount, o.order_status, o.created_at,
                           (SELECT COUNT(*) FROM order_items oi WHERE oi.order_id = o.id) as item_count
                           FROM orders o WHERE o.user_id = ? ORDER BY o.created_at DESC");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $orders = [];
    while ($row = $result->fetch_assoc()) {
        $orders[] = $row;
    }
    
    sendResponse(true, 'Orders retrieved', $orders);
} else {
    sendResponse(false, 'Method not allowed', null, 405);
}

$conn->close();


