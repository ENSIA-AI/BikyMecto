<?php
// login.php
// Disable error display to prevent HTML in JSON response
ini_set('display_errors', 0);
error_reporting(E_ALL);

// Configure session BEFORE starting it
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_samesite', 'Lax');

// START SESSION FIRST
session_start();

require_once __DIR__ . '/db.php';

// Set JSON header immediately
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

$username = trim($data['username'] ?? '');
$password = trim($data['password'] ?? '');

// Validate input
if ($username === '' || $password === '') {
    respond_json(['success' => false, 'message' => 'Username and password are required.'], 400);
}

// Query database
$stmt = $conn->prepare("SELECT user_id, fullname, username, email, phone, password_hash FROM users WHERE username = ? LIMIT 1");
if (!$stmt) {
    // Try uppercase table name
    $stmt = $conn->prepare("SELECT user_id, fullname, username, email, phone, password_hash FROM Users WHERE username = ? LIMIT 1");
}

if (!$stmt) {
    error_log("Database prepare failed: " . $conn->error);
    respond_json(['success' => false, 'message' => 'Database error occurred'], 500);
}

$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $stmt->close();
    respond_json(['success' => false, 'message' => 'Invalid username or password'], 401);
}

$user = $result->fetch_assoc();
$stmt->close();

// Verify password
if (!password_verify($password, $user['password_hash'])) {
    respond_json(['success' => false, 'message' => 'Invalid username or password'], 401);
}

// Clear and set session data
$_SESSION = array();
$_SESSION['user_id'] = (int)$user['user_id'];
$_SESSION['fullname'] = $user['fullname'];
$_SESSION['username'] = $user['username'];
$_SESSION['email'] = $user['email'];
$_SESSION['phone'] = $user['phone'] ?? '';
$_SESSION['logged_in'] = true;
$_SESSION['login_time'] = time();

// Log for debugging
error_log("User logged in: " . $user['username'] . " (ID: " . $user['user_id'] . ")");

// Success response
respond_json([
    'success' => true,
    'message' => 'Login successful',
    'user' => [
        'user_id' => $user['user_id'],
        'fullname' => $user['fullname'],
        'username' => $user['username'],
        'email' => $user['email'],
        'phone' => $user['phone'] ?? ''
    ]
]);
?>