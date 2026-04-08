<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// CORS HEADERS
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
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
    $data = json_decode(file_get_contents('php://input'), true);
    $email = $data['email'] ?? '';
    $password = $data['password'] ?? '';
    $name = $data['name'] ?? '';
    if (!$email || !$password) {
        sendResponse(false, 'Missing required fields', null, 400);
    }

    // Try existing user first
    $stmt = $conn->prepare("SELECT id, password, name FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        if (!password_verify($password, $user['password'])) {
            sendResponse(false, 'Invalid credentials', null, 401);
        }
        $userId = $user['id'];
        $name = $user['name'] ?: (strstr($email, '@', true) ?: 'Guest User');
    } else {
        if (!$name) {
            $name = strstr($email, '@', true) ?: 'Guest User';
        }
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO users (email, password, name) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $email, $hashedPassword, $name);
        $stmt->execute();
        $userId = $conn->insert_id;
    }

    $token = bin2hex(random_bytes(32));
    $expiresAt = date('Y-m-d H:i:s', strtotime('+7 days'));
    $stmt = $conn->prepare("INSERT INTO user_sessions (user_id, session_token, expires_at) VALUES (?, ?, ?)");
    $stmt->bind_param("iss", $userId, $token, $expiresAt);
    $stmt->execute();

    sendResponse(true, 'Login successful', [
        'token' => $token,
        'user' => [
            'id' => $userId,
            'email' => $email,
            'name' => $name
        ]
    ]);
} else {
    sendResponse(false, 'Method not allowed', null, 405);
}

$conn->close();
