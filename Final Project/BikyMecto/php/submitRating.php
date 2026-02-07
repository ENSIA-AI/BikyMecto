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
    respond_json(['success' => false, 'message' => 'Method not allowed'], 405);
}

$rawInput = file_get_contents('php://input');
$data = [];
if (!empty($rawInput) && wants_json()) {
    $decoded = json_decode($rawInput, true);
    if (is_array($decoded)) {
        $data = $decoded;
    }
}

$username = trim($data['username'] ?? '');
$tripId = isset($data['trip_id']) && $data['trip_id'] ? (int)$data['trip_id'] : null;
$stars = isset($data['stars']) ? (int)$data['stars'] : 0;
$comment = trim($data['comment'] ?? '');

if ($username === '' || $stars < 1 || $stars > 5 || $comment === '') {
    respond_json(['success' => false, 'message' => 'Username, valid rating (1-5), and comment are required'], 400);
}

// Get user_id from username
$userStmt = $conn->prepare("SELECT user_id FROM Users WHERE username = ? LIMIT 1");
$userStmt->bind_param("s", $username);
$userStmt->execute();
$userResult = $userStmt->get_result();

if ($userResult->num_rows === 0) {
    respond_json(['success' => false, 'message' => 'User not found'], 404);
}

$user = $userResult->fetch_assoc();
$userId = $user['user_id'];

// Insert rating
$stmt = $conn->prepare("INSERT INTO ratings (trip_id, rated_by, stars, comment) VALUES (?, ?, ?, ?)");
$stmt->bind_param("iiis", $tripId, $userId, $stars, $comment);

if (!$stmt->execute()) {
    respond_json(['success' => false, 'message' => 'Failed to submit rating'], 500);
}

respond_json([
    'success' => true,
    'message' => 'Rating submitted successfully'
]);
