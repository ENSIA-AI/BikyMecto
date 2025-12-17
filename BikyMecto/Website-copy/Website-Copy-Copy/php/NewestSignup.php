<?php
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
    if (wants_json()) {
        respond_json([
            'success' => true,
            'user' => [
                'fullname' => $fullname,
                'username' => $username,
                'email' => $email
            ]
        ]);
    }
    header("Location: ../html/Landing.html?signup=success");
    exit();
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