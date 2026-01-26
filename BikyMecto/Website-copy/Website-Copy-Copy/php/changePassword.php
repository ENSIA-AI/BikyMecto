<?php
require_once __DIR__ . '/db.php';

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
    header('Location: ../html/settings.html');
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

$currentPassword = $data['currentPassword'] ?? '';
$newPassword = $data['newPassword'] ?? '';
$username = $data['username'] ?? '';

if ($currentPassword === '' || $newPassword === '') {
    $message = 'Current password and new password are required.';
    if (wants_json()) {
        respond_json(['success' => false, 'message' => $message], 400);
    }
    header('Location: ../html/settings.html?error=missing_fields');
    exit();
}

if (strlen($newPassword) < 6) {
    $message = 'New password must be at least 6 characters.';
    if (wants_json()) {
        respond_json(['success' => false, 'message' => $message], 400);
    }
    header('Location: ../html/settings.html?error=password_too_short');
    exit();
}

$stmt = $conn->prepare("SELECT username, password_hash FROM Users WHERE username = ? LIMIT 1");
$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $message = 'User not found.';
    if (wants_json()) {
        respond_json(['success' => false, 'message' => $message], 404);
    }
    header('Location: ../html/settings.html?error=user_not_found');
    exit();
}

$user = $result->fetch_assoc();

if (!password_verify($currentPassword, $user['password_hash'])) {
    $message = 'Current password is incorrect.';
    if (wants_json()) {
        respond_json(['success' => false, 'message' => $message], 401);
    }
    header('Location: ../html/settings.html?error=incorrect_password');
    exit();
}

$password_hash = password_hash($newPassword, PASSWORD_DEFAULT);
$update = $conn->prepare("UPDATE Users SET password_hash = ? WHERE username = ?");
$update->bind_param("ss", $password_hash, $username);

if ($update->execute()) {
    if (wants_json()) {
        respond_json(['success' => true, 'message' => 'Password changed successfully.']);
    }
    header('Location: ../html/settings.html?success=password_changed');
    exit();
} else {
    $message = 'Database error, please try again.';
    if (wants_json()) {
        respond_json(['success' => false, 'message' => $message], 500);
    }
    header('Location: ../html/settings.html?error=database_error');
    exit();
}

$conn->close();
?>

