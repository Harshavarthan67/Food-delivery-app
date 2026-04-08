<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Content-Type: application/json");

// Handle preflight request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once '../config.php';

$conn = getDBConnection();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'POST') {
    $headers = getallheaders();
    $token = $headers['Authorization'] ?? '';
    $token = str_replace('Bearer ', '', $token);
    
    if (empty($token)) {
        sendResponse(false, 'Token required', null, 401);
    }
    
    // Get user_id before deleting session
    $stmt = $conn->prepare("SELECT user_id FROM user_sessions WHERE session_token = ?");
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $session = $result->fetch_assoc();
        $userId = $session['user_id'];
        
        // Delete session
        $stmt = $conn->prepare("DELETE FROM user_sessions WHERE session_token = ?");
        $stmt->bind_param("s", $token);
        $stmt->execute();
        
        // Log logout activity
        logActivity($conn, $userId, 'user_logout', 'User logged out');
    }
    
    sendResponse(true, 'Logged out successfully');
    
} else {
    sendResponse(false, 'Method not allowed', null, 405);
}

$conn->close();

