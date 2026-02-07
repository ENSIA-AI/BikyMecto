<?php
// reset_password_code.php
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
$new_password = trim($data['password'] ?? '');

// Validate input
if ($email === '' || $code === '' || $new_password === '') {
    respond_json(['success' => false, 'message' => 'Email, code, and password are required'], 400);
}

// Validate email format
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    respond_json(['success' => false, 'message' => 'Invalid email format'], 400);
}

// Validate code format (6 digits)
if (!preg_match('/^\d{6}$/', $code)) {
    respond_json(['success' => false, 'message' => 'Invalid verification code format'], 400);
}

// Validate password strength
if (strlen($new_password) < 8) {
    respond_json(['success' => false, 'message' => 'Password must be at least 8 characters long'], 400);
}

// Hash the code to compare with database
$code_hash = hash('sha256', $code);

// Find user with valid code
$stmt = $conn->prepare("SELECT user_id, username, fullname FROM users WHERE email = ? AND reset_token = ? AND reset_token_expires > NOW() LIMIT 1");
if (!$stmt) {
    // Try uppercase table name
    $stmt = $conn->prepare("SELECT user_id, username, fullname FROM Users WHERE email = ? AND reset_token = ? AND reset_token_expires > NOW() LIMIT 1");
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
    
    respond_json(['success' => false, 'message' => 'Invalid or expired verification code'], 401);
}

$user = $result->fetch_assoc();
$stmt->close();

// Hash the new password
$password_hash = password_hash($new_password, PASSWORD_DEFAULT);

// Update password and clear reset token
$updateStmt = $conn->prepare("UPDATE users SET password_hash = ?, reset_token = NULL, reset_token_expires = NULL WHERE user_id = ?");
if (!$updateStmt) {
    $updateStmt = $conn->prepare("UPDATE Users SET password_hash = ?, reset_token = NULL, reset_token_expires = NULL WHERE user_id = ?");
}

if (!$updateStmt) {
    error_log("Database update prepare failed: " . $conn->error);
    respond_json(['success' => false, 'message' => 'Database error occurred'], 500);
}

$updateStmt->bind_param("si", $password_hash, $user['user_id']);

if ($updateStmt->execute()) {
    $updateStmt->close();
    error_log("Password reset successful for user: " . $user['username'] . " (ID: " . $user['user_id'] . ")");
    respond_json([
        'success' => true, 
        'message' => 'Password has been reset successfully. You can now login with your new password.'
    ]);
} else {
    $updateStmt->close();
    error_log("Password reset failed for user: " . $user['username']);
    respond_json(['success' => false, 'message' => 'Failed to reset password. Please try again.'], 500);
}
?>