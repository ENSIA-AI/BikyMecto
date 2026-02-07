<?php
// Modified NewestSignup.php with email verification and proper JSON response
// START SESSION FIRST
session_start();

include __DIR__ . '/db.php';

function wants_json(): bool {
    $acceptsJson = isset($_SERVER['HTTP_ACCEPT']) && stripos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false;
    $isAjax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    $hasJsonContent = isset($_SERVER['CONTENT_TYPE']) && stripos($_SERVER['CONTENT_TYPE'], 'application/json') !== false;
    return $acceptsJson || $isAjax || $hasJsonContent;
}

function respond_json(array $payload, int $status = 200): void {
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($payload);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    if (wants_json()) {
        respond_json(['success' => false, 'message' => 'Method not allowed'], 405);
    }
    header("Location: ../html/NewestSignup.html");
    exit();
}

$rawInput = file_get_contents('php://input');
$data = [];
if (!empty($rawInput) && wants_json()) {
    $decoded = json_decode($rawInput, true);
    if (is_array($decoded)) {
        $data = $decoded;
    }
}

$fullname = trim($data['fullname'] ?? ($_POST['fullname'] ?? ''));
$email = trim($data['email'] ?? ($_POST['email'] ?? ''));
$username = trim($data['username'] ?? ($_POST['username'] ?? ''));
$password = $data['password'] ?? ($_POST['password'] ?? '');
$confirm_password = $data['confirm_password'] ?? ($_POST['confirm_password'] ?? '');

if ($fullname === '' || $email === '' || $username === '' || $password === '' || $confirm_password === '') {
    $message = 'All fields are required.';
    if (wants_json()) {
        respond_json(['success' => false, 'message' => $message], 400);
    }
    header("Location: ../html/NewestSignup.html?error=missing_fields");
    exit();
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $message = 'Email is not valid.';
    if (wants_json()) {
        respond_json(['success' => false, 'message' => $message], 400);
    }
    header("Location: ../html/NewestSignup.html?error=invalid_email");
    exit();
}

if ($password !== $confirm_password) {
    $message = 'Passwords do not match.';
    if (wants_json()) {
        respond_json(['success' => false, 'message' => $message], 400);
    }
    header("Location: ../html/NewestSignup.html?error=password_mismatch");
    exit();
}

// Check if email is verified
$verifyStmt = $conn->prepare("SELECT id FROM email_verifications WHERE email = ? AND verified = 1 ORDER BY created_at DESC LIMIT 1");
if (!$verifyStmt) {
    error_log("Failed to prepare verification check: " . $conn->error);
    $message = 'Database error occurred.';
    if (wants_json()) {
        respond_json(['success' => false, 'message' => $message], 500);
    }
    header("Location: ../html/NewestSignup.html?error=database_error");
    exit();
}

$verifyStmt->bind_param("s", $email);
$verifyStmt->execute();
$verifyResult = $verifyStmt->get_result();
$verifyStmt->close();

if ($verifyResult->num_rows === 0) {
    $message = 'Please verify your email address first.';
    if (wants_json()) {
        respond_json(['success' => false, 'message' => $message], 403);
    }
    header("Location: ../html/NewestSignup.html?error=email_not_verified");
    exit();
}

$check = $conn->prepare("SELECT username FROM Users WHERE username = ? OR email = ? LIMIT 1");
$check->bind_param("ss", $username, $email);
$check->execute();
$checkResult = $check->get_result();

if ($checkResult->num_rows > 0) {
    $message = 'Username or email already taken.';
    if (wants_json()) {
        respond_json(['success' => false, 'message' => $message], 409);
    }
    header("Location: ../html/NewestSignup.html?error=username_taken");
    exit();
}

$password_hash = password_hash($password, PASSWORD_DEFAULT);

$insert = $conn->prepare("INSERT INTO Users (fullname, username, email, password_hash) VALUES (?, ?, ?, ?)");
$insert->bind_param("ssss", $fullname, $username, $email, $password_hash);

if ($insert->execute()) {
    // Get the newly created user_id
    $user_id = $conn->insert_id;
    
    // Clean up verification record
    $deleteVerify = $conn->prepare("DELETE FROM email_verifications WHERE email = ?");
    if ($deleteVerify) {
        $deleteVerify->bind_param("s", $email);
        $deleteVerify->execute();
        $deleteVerify->close();
    }
    
    // ============================================
    // THIS IS THE CODE THAT LOGS THE USER IN
    // ============================================
    $_SESSION['user_id'] = $user_id;
    $_SESSION['fullname'] = $fullname;
    $_SESSION['username'] = $username;
    $_SESSION['email'] = $email;
    $_SESSION['phone'] = '';
    $_SESSION['avatar'] = null;
    $_SESSION['logged_in'] = true;
    $_SESSION['login_time'] = time();
    // ============================================
    
    // ALWAYS return JSON for AJAX requests (which signup-verification.js makes)
    // The Accept header from fetch() will trigger this
    respond_json([
        'success' => true,
        'user' => [
            'user_id' => $user_id,
            'fullname' => $fullname,
            'username' => $username,
            'email' => $email,
            'phone' => '',
            'avatar' => null
        ]
    ]);
} else {
    $message = 'Database error, please try again.';
    if (wants_json()) {
        respond_json(['success' => false, 'message' => $message], 500);
    }
    header("Location: ../html/NewestSignup.html?error=database_error");
    exit();
}

$conn->close();
?>