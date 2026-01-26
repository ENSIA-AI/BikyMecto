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
    header('Location: ../html/NewestLogIn.html');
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

$username = $data['username'] ?? ($_POST['username'] ?? '');
$password = $data['password'] ?? ($_POST['password'] ?? '');

if (trim($username) === '' || trim($password) === '') {
    $message = 'Username and password are required.';
    if (wants_json()) {
        respond_json(['success' => false, 'message' => $message], 400);
    }
    header('Location: ../html/NewestLogIn.html?error=missing_fields');
    exit();
}

$stmt = $conn->prepare("SELECT fullname, username, email, phone, password_hash FROM Users WHERE username = ? LIMIT 1");
$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $message = 'Invalid credentials.';
    if (wants_json()) {
        respond_json(['success' => false, 'message' => $message], 401);
    }
    header('Location: ../html/NewestLogIn.html?error=invalid_credentials');
    exit();
}

$user = $result->fetch_assoc();

if (!password_verify($password, $user['password_hash'])) {
    $message = 'Invalid credentials.';
    if (wants_json()) {
        respond_json(['success' => false, 'message' => $message], 401);
    }
    header('Location: ../html/NewestLogIn.html?error=invalid_credentials');
    exit();
}

if (wants_json()) {
    respond_json([
        'success' => true,
        'user' => [
            'fullname' => $user['fullname'],
            'username' => $user['username'],
            'email' => $user['email'],
            'phone' => $user['phone'] ?? ''
        ]
    ]);
}

header('Location: ../html/Landing.html?login=success');
exit();
?>

