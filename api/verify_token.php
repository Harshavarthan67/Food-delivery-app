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

if ($method === 'GET') {
    $headers = getallheaders();
    $token = $headers['Authorization'] ?? '';
    
    // Remove 'Bearer ' prefix if present
    $token = str_replace('Bearer ', '', $token);
    
    if (empty($token)) {
        sendResponse(false, 'Token required', null, 401);
    }
    
    $stmt = $conn->prepare("SELECT us.user_id, u.email, u.name FROM user_sessions us 
                            JOIN users u ON us.user_id = u.id 
                            WHERE us.session_token = ? AND us.expires_at > NOW()");
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        sendResponse(false, 'Invalid or expired token', null, 401);
    }
    
    $user = $result->fetch_assoc();
    sendResponse(true, 'Token valid', ['user' => $user]);
    
} else {
    sendResponse(false, 'Method not allowed', null, 405);
}

$conn->close();

