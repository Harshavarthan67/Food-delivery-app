<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Access-Control-Allow-Methods: GET, OPTIONS");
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
    // Get user activities
    $limit = $_GET['limit'] ?? 50;
    $actionType = $_GET['action_type'] ?? null;
    
    if ($actionType) {
        $stmt = $conn->prepare("SELECT action_type, action_description, item_name, metadata, created_at 
                                FROM user_activities WHERE user_id = ? AND action_type = ? 
                                ORDER BY created_at DESC LIMIT ?");
        $stmt->bind_param("isi", $userId, $actionType, $limit);
    } else {
        $stmt = $conn->prepare("SELECT action_type, action_description, item_name, metadata, created_at 
                                FROM user_activities WHERE user_id = ? 
                                ORDER BY created_at DESC LIMIT ?");
        $stmt->bind_param("ii", $userId, $limit);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    
    $activities = [];
    while ($row = $result->fetch_assoc()) {
        $row['metadata'] = json_decode($row['metadata'], true);
        $activities[] = $row;
    }
    
    sendResponse(true, 'Activities retrieved', $activities);
    
} else {
    sendResponse(false, 'Method not allowed', null, 405);
}

$conn->close();

