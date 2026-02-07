<?php
// verify_signup_code.php
// Verifies the code entered during signup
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

// Log for debugging
error_log("Verification attempt - Email: $email, Code: $code, Code length: " . strlen($code));

// Validate input
if ($email === '' || $code === '') {
    respond_json(['success' => false, 'message' => 'Email and code are required'], 400);
}

// Validate code format (6 digits)
if (!preg_match('/^\d{6}$/', $code)) {
    error_log("Code format validation failed for: $code");
    respond_json(['success' => false, 'message' => 'Invalid verification code format'], 400);
}

// Hash the code to compare with database
$code_hash = hash('sha256', $code);
error_log("Generated hash: $code_hash");

// Find verification record with valid code
$stmt = $conn->prepare("SELECT id, fullname FROM email_verifications WHERE email = ? AND code_hash = ? AND expires_at > NOW() AND verified = 0 LIMIT 1");

if (!$stmt) {
    error_log("Database prepare failed: " . $conn->error);
    respond_json(['success' => false, 'message' => 'Database error occurred'], 500);
}

$stmt->bind_param("ss", $email, $code_hash);
$stmt->execute();
$result = $stmt->get_result();

// Log database result
error_log("Database query executed. Rows found: " . $result->num_rows);

if ($result->num_rows === 0) {
    $stmt->close();
    
    // Debug: Check if code exists with any status
    $debugStmt = $conn->prepare("SELECT code_hash, expires_at, verified FROM email_verifications WHERE email = ? ORDER BY created_at DESC LIMIT 1");
    if ($debugStmt) {
        $debugStmt->bind_param("s", $email);
        $debugStmt->execute();
        $debugResult = $debugStmt->get_result();
        if ($debugResult->num_rows > 0) {
            $debugRow = $debugResult->fetch_assoc();
            error_log("Found record - Hash in DB: {$debugRow['code_hash']}, Expires: {$debugRow['expires_at']}, Verified: {$debugRow['verified']}");
            error_log("Expected hash: $code_hash");
        } else {
            error_log("No verification record found for email: $email");
        }
        $debugStmt->close();
    }
    
    // Check if code exists but is expired
    $expiredStmt = $conn->prepare("SELECT id FROM email_verifications WHERE email = ? AND code_hash = ? LIMIT 1");
    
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

$verification = $result->fetch_assoc();
$stmt->close();

// Mark the verification as completed
$updateStmt = $conn->prepare("UPDATE email_verifications SET verified = 1 WHERE id = ?");
if ($updateStmt) {
    $updateStmt->bind_param("i", $verification['id']);
    $updateStmt->execute();
    $updateStmt->close();
}

error_log("Email verification successful for: " . $email);
respond_json(['success' => true, 'message' => 'Email verified successfully']);
?>