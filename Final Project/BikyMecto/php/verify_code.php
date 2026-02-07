<?php
// verify_code.php
// Disable error display to prevent HTML in JSON response
ini_set('display_errors', 0);
error_reporting(E_ALL);

require_once __DIR__ . '/db.php';

// Set JSON header
header('Content-Type: application/json');

function respond_json(array $payload, int $status = 200): void {
    http_response_code($status);
    echo json_encode($payload);
    exit();
}

// Check request method
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond_json(['success' => false, 'message' => 'Method not allowed'], 405);
}

// Get JSON input
$rawInput = file_get_contents('php://input');
$data = json_decode($rawInput, true);

if (json_last_error() !== JSON_ERROR_NONE) {
    respond_json(['success' => false, 'message' => 'Invalid JSON data'], 400);
}

$email = trim($data['email'] ?? '');
$code = trim($data['code'] ?? '');

// Validate input
if ($email === '' || $code === '') {
    respond_json(['success' => false, 'message' => 'Email and code are required'], 400);
}

// Validate code format (6 digits)
if (!preg_match('/^\d{6}$/', $code)) {
    respond_json(['success' => false, 'message' => 'Invalid verification code format'], 400);
}

// Hash the code to compare with database
$code_hash = hash('sha256', $code);

// Find user with valid code
$stmt = $conn->prepare("SELECT user_id, username FROM users WHERE email = ? AND reset_token = ? AND reset_token_expires > NOW() LIMIT 1");
if (!$stmt) {
    // Try uppercase table name
    $stmt = $conn->prepare("SELECT user_id, username FROM Users WHERE email = ? AND reset_token = ? AND reset_token_expires > NOW() LIMIT 1");
}

if (!$stmt) {
    error_log("Database prepare failed: " . $conn->error);
    respond_json(['success' => false, 'message' => 'Database error occurred'], 500);
}

$stmt->bind_param("ss", $email, $code_hash);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $stmt->close();
    
    // Check if code exists but is expired
    $expiredStmt = $conn->prepare("SELECT user_id FROM users WHERE email = ? AND reset_token = ? LIMIT 1");
    if (!$expiredStmt) {
        $expiredStmt = $conn->prepare("SELECT user_id FROM Users WHERE email = ? AND reset_token = ? LIMIT 1");
    }
    
    if ($expiredStmt) {
        $expiredStmt->bind_param("ss", $email, $code_hash);
        $expiredStmt->execute();
        $expiredResult = $expiredStmt->get_result();
        $expiredStmt->close();
        
        if ($expiredResult->num_rows > 0) {
            respond_json(['success' => false, 'message' => 'Verification code has expired. Please request a new one.'], 401);
        }
    }
    
    respond_json(['success' => false, 'message' => 'Invalid verification code'], 401);
}

$user = $result->fetch_assoc();
$stmt->close();

error_log("Verification code validated for user: " . $user['username']);
respond_json(['success' => true, 'message' => 'Code verified successfully']);
?>