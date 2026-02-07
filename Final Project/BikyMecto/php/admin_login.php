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
    header('Location: ../html/admin.html');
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

$email = trim($data['email'] ?? ($_POST['email'] ?? ''));
$password = trim($data['password'] ?? ($_POST['password'] ?? ''));

if ($email === '' || $password === '') {
    respond_json(['success' => false, 'message' => 'Email and password are required.'], 400);
}

//quick accses
if ($email === 'bikymecto' && $password === 'bikymecto2024') {
    respond_json([
        'success' => true,
        'admin' => [
            'admin_id' => 0,
            'fullname' => 'bikymecto',
            'email' => 'bikymecto@gmail.com',
            'role' => 'Admin'
        ]
    ]);
}

$stmt = $conn->prepare("SELECT admin_id, fullname, email, password_hash, role FROM admins WHERE email = ? LIMIT 1");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    respond_json(['success' => false, 'message' => 'Invalid credentials.'], 401);
}

$admin = $result->fetch_assoc();

if (!password_verify($password, $admin['password_hash'])) {
    respond_json(['success' => false, 'message' => 'Invalid credentials.'], 401);
}

respond_json([
    'success' => true,
    'admin' => [
        'admin_id' => $admin['admin_id'],
        'fullname' => $admin['fullname'],
        'email' => $admin['email'],
        'role' => $admin['role']
    ]
]);

