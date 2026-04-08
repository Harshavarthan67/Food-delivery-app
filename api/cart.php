<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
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

if ($method === 'GET') {
    // Get all cart items for user
    $stmt = $conn->prepare("SELECT id, item_name, item_price, item_image, quantity, created_at 
                            FROM cart_items WHERE user_id = ? ORDER BY created_at DESC");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $cartItems = [];
    while ($row = $result->fetch_assoc()) {
        $cartItems[] = $row;
    }
    
    sendResponse(true, 'Cart items retrieved', $cartItems);
    
} elseif ($method === 'POST') {
    // Add item to cart
    $data = json_decode(file_get_contents('php://input'), true);
    
    $itemName = $data['item_name'] ?? '';
    $itemPrice = $data['item_price'] ?? 0;
    $itemImage = $data['item_image'] ?? '';
    $quantity = $data['quantity'] ?? 1;
    
    if (empty($itemName)) {
        sendResponse(false, 'Item name is required', null, 400);
    }
    
    // Check if item already exists in cart
    $stmt = $conn->prepare("SELECT id, quantity FROM cart_items WHERE user_id = ? AND item_name = ?");
    $stmt->bind_param("is", $userId, $itemName);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        // Update quantity
        $existing = $result->fetch_assoc();
        $newQuantity = $existing['quantity'] + $quantity;
        $stmt = $conn->prepare("UPDATE cart_items SET quantity = ? WHERE id = ?");
        $stmt->bind_param("ii", $newQuantity, $existing['id']);
        $stmt->execute();
        
        sendResponse(true, 'Item quantity updated in cart');
    } else {
        // Insert new item
        $stmt = $conn->prepare("INSERT INTO cart_items (user_id, item_name, item_price, item_image, quantity) 
                                VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("issdi", $userId, $itemName, $itemPrice, $itemImage, $quantity);
        $stmt->execute();
        
        sendResponse(true, 'Item added to cart');
    }
    
} elseif ($method === 'PUT') {
    // Update cart item quantity
    $data = json_decode(file_get_contents('php://input'), true);
    $itemId = $data['item_id'] ?? 0;
    $quantity = $data['quantity'] ?? 1;
    
    if ($itemId <= 0 || $quantity < 1) {
        sendResponse(false, 'Invalid item ID or quantity', null, 400);
    }
    
    $stmt = $conn->prepare("UPDATE cart_items SET quantity = ? WHERE id = ? AND user_id = ?");
    $stmt->bind_param("iii", $quantity, $itemId, $userId);
    $stmt->execute();
    
    if ($stmt->affected_rows > 0) {
        sendResponse(true, 'Cart item updated');
    } else {
        sendResponse(false, 'Item not found', null, 404);
    }
    
} elseif ($method === 'DELETE') {
    // Remove item from cart
    $itemId = $_GET['item_id'] ?? 0;
    
    if ($itemId <= 0) {
        sendResponse(false, 'Invalid item ID', null, 400);
    }
    
    $stmt = $conn->prepare("DELETE FROM cart_items WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $itemId, $userId);
    $stmt->execute();
    
    if ($stmt->affected_rows > 0) {
        sendResponse(true, 'Item removed from cart');
    } else {
        sendResponse(false, 'Item not found', null, 404);
    }
    
} else {
    sendResponse(false, 'Method not allowed', null, 405);
}

$conn->close();
    // Update cart item quantity
    $data = json_decode(file_get_contents('php://input'), true);
    
    $itemId = $data['item_id'] ?? 0;
    $quantity = $data['quantity'] ?? 1;
    
    if ($quantity <= 0) {
        // Remove item if quantity is 0 or less
        $stmt = $conn->prepare("DELETE FROM cart_items WHERE id = ? AND user_id = ?");
        $stmt->bind_param("ii", $itemId, $userId);
        $stmt->execute();
        
        logActivity($conn, $userId, 'cart_item_removed', 'Item removed from cart', null, ['item_id' => $itemId]);
    } else {
        $stmt = $conn->prepare("UPDATE cart_items SET quantity = ? WHERE id = ? AND user_id = ?");
        $stmt->bind_param("iii", $quantity, $itemId, $userId);
        $stmt->execute();
        
        logActivity($conn, $userId, 'cart_updated', 'Cart item quantity updated', null, [
            'item_id' => $itemId,
            'quantity' => $quantity
        ]);
    }
    
    sendResponse(true, 'Cart updated');
    
} elseif ($method === 'DELETE') {
    // Remove item from cart
    $data = json_decode(file_get_contents('php://input'), true);
    $itemId = $data['item_id'] ?? 0;
    
    $stmt = $conn->prepare("DELETE FROM cart_items WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $itemId, $userId);
    $stmt->execute();
    
    logActivity($conn, $userId, 'cart_item_removed', 'Item removed from cart', null, ['item_id' => $itemId]);
    
    sendResponse(true, 'Item removed from cart');
    
} else {
    sendResponse(false, 'Method not allowed', null, 405);
}

$conn->close();
?>

