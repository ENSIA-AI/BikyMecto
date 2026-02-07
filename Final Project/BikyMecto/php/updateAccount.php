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

$fullname = trim($data['fullname'] ?? '');
$email = trim($data['email'] ?? '');
$username = trim($data['username'] ?? '');
$currentUsername = trim($data['currentUsername'] ?? '');
$phone = trim($data['phone'] ?? '');

if ($fullname === '' || $email === '' || $username === '' || $currentUsername === '') {
    $message = 'Full name, email, and username are required.';
    if (wants_json()) {
        respond_json(['success' => false, 'message' => $message], 400);
    }
    header('Location: ../html/settings.html?error=missing_fields');
    exit();
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $message = 'Email is not valid.';
    if (wants_json()) {
        respond_json(['success' => false, 'message' => $message], 400);
    }
    header('Location: ../html/settings.html?error=invalid_email');
    exit();
}

// Sanitize inputs
$fullname = htmlspecialchars($fullname, ENT_QUOTES, 'UTF-8');
$email = filter_var($email, FILTER_SANITIZE_EMAIL);
$username = htmlspecialchars($username, ENT_QUOTES, 'UTF-8');
$phone = htmlspecialchars($phone, ENT_QUOTES, 'UTF-8');

if ($username !== $currentUsername) {
    $check = $conn->prepare("SELECT username FROM Users WHERE (username = ? OR email = ?) LIMIT 1");
    $check->bind_param("ss", $username, $email);
    $check->execute();
    $checkResult = $check->get_result();

    if ($checkResult->num_rows > 0) {
        $message = 'Username or email already taken.';
        if (wants_json()) {
            respond_json(['success' => false, 'message' => $message], 409);
        }
        header('Location: ../html/settings.html?error=username_taken');
        exit();
    }
}

$update = $conn->prepare("UPDATE Users SET fullname = ?, email = ?, username = ?, phone = ? WHERE username = ?");
$update->bind_param("sssss", $fullname, $email, $username, $phone, $currentUsername);

if ($update->execute()) {
    if (wants_json()) {
        respond_json([
            'success' => true,
            'user' => [
                'fullname' => $fullname,
                'username' => $username,
                'email' => $email,
                'phone' => $phone
            ]
        ]);
    }
    header('Location: ../html/settings.html?success=account_updated');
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

