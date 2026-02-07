<?php
session_start();
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/security.php';

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-Requested-With');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit();
}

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

// Ensure comments table exists (safe if it already exists)
$createTableSql = "
CREATE TABLE IF NOT EXISTS comments (
    comment_id INT(11) NOT NULL AUTO_INCREMENT,
    user_id INT(11) DEFAULT NULL,
    name VARCHAR(100) NOT NULL,
    message TEXT NOT NULL,
    client_token VARCHAR(100) DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (comment_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci";

if (!$conn->query($createTableSql)) {
    respond_json(['success' => false, 'message' => 'Database error initialising comments table'], 500);
}

$method = $_SERVER['REQUEST_METHOD'];

// Helper to read JSON body
function get_json_body(): array {
    $raw = file_get_contents('php://input');
    if (!$raw) return [];
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
}

// Get current user ID if logged in
$current_user_id = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;

if ($method === 'GET') {
    // List all comments with ownership info, newest first
    $result = $conn->query("
        SELECT 
            c.comment_id, 
            c.user_id,
            c.name, 
            c.message, 
            c.client_token, 
            c.created_at, 
            c.updated_at,
            u.fullname as user_fullname
        FROM comments c
        LEFT JOIN users u ON c.user_id = u.user_id
        ORDER BY c.created_at DESC
    ");
    
    if (!$result) {
        respond_json(['success' => false, 'message' => 'Failed to load comments'], 500);
    }
    
    $comments = [];
    while ($row = $result->fetch_assoc()) {
        // Add ownership flag
        $row['is_mine'] = false;
        if ($current_user_id && $row['user_id'] == $current_user_id) {
            $row['is_mine'] = true;
        }
        $comments[] = $row;
    }
    
    respond_json([
        'success' => true, 
        'comments' => $comments,
        'current_user_id' => $current_user_id
    ]);
}

if ($method === 'POST') {
    $data = wants_json() ? get_json_body() : $_POST;
    $name = trim($data['name'] ?? '');
    $message = trim($data['message'] ?? '');
    $clientToken = trim($data['client_token'] ?? '');

    if ($message === '') {
        respond_json(['success' => false, 'message' => 'Message is required'], 400);
    }

    // If user is logged in, use their fullname and user_id
    if ($current_user_id) {
        $stmt_user = $conn->prepare("SELECT fullname FROM users WHERE user_id = ?");
        $stmt_user->bind_param("i", $current_user_id);
        $stmt_user->execute();
        $result_user = $stmt_user->get_result();
        if ($row = $result_user->fetch_assoc()) {
            $name = $row['fullname'];
        }
        $stmt_user->close();
    } else {
        // Guest user - require name
        if ($name === '') {
            respond_json(['success' => false, 'message' => 'Name is required'], 400);
        }
    }

    // Sanitize inputs
    $name = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
    $message = htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
    
    // Limit lengths
    if (strlen($name) > 100) {
        respond_json(['success' => false, 'message' => 'Name too long'], 400);
    }

    $stmt = $conn->prepare("INSERT INTO comments (user_id, name, message, client_token) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("isss", $current_user_id, $name, $message, $clientToken);

    if (!$stmt->execute()) {
        respond_json(['success' => false, 'message' => 'Failed to save comment'], 500);
    }

    $newId = $stmt->insert_id;
    respond_json([
        'success' => true,
        'comment' => [
            'comment_id' => $newId,
            'user_id' => $current_user_id,
            'name' => $name,
            'message' => $message,
            'client_token' => $clientToken,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
            'is_mine' => true
        ]
    ], 201);
}

if ($method === 'PUT' || $method === 'PATCH') {
    $data = get_json_body();
    $id = isset($data['comment_id']) ? (int)$data['comment_id'] : 0;
    $message = trim($data['message'] ?? '');
    $clientToken = trim($data['client_token'] ?? '');

    if ($id <= 0 || $message === '') {
        respond_json(['success' => false, 'message' => 'Comment id and message are required'], 400);
    }

    // Check if comment exists and verify ownership
    $check = $conn->prepare("SELECT comment_id, user_id, client_token FROM comments WHERE comment_id = ? LIMIT 1");
    $check->bind_param("i", $id);
    $check->execute();
    $checkResult = $check->get_result();

    if ($checkResult->num_rows === 0) {
        respond_json(['success' => false, 'message' => 'Comment not found'], 404);
    }

    $commentData = $checkResult->fetch_assoc();
    $commentUserId = $commentData['user_id'];
    $existingToken = $commentData['client_token'];

    // Verify ownership: Either user_id matches OR client_token matches (for guests)
    $canEdit = false;
    
    if ($current_user_id && $commentUserId && $current_user_id == $commentUserId) {
        // Logged-in user editing their own comment
        $canEdit = true;
    } elseif (!$commentUserId && $existingToken && $clientToken && $clientToken === $existingToken) {
        // Guest editing their own comment via token
        $canEdit = true;
    }

    if (!$canEdit) {
        respond_json(['success' => false, 'message' => 'You can only edit your own comments'], 403);
    }

    // Sanitize message
    $message = htmlspecialchars($message, ENT_QUOTES, 'UTF-8');

    $stmt = $conn->prepare("UPDATE comments SET message = ? WHERE comment_id = ?");
    $stmt->bind_param("si", $message, $id);

    if (!$stmt->execute()) {
        respond_json(['success' => false, 'message' => 'Failed to update comment'], 500);
    }

    respond_json(['success' => true]);
}

if ($method === 'DELETE') {
    // ID can come from query string or JSON body
    $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    $clientToken = isset($_GET['client_token']) ? trim($_GET['client_token']) : '';
    
    if ($id <= 0) {
        $data = get_json_body();
        $id = isset($data['comment_id']) ? (int)$data['comment_id'] : 0;
        $clientToken = isset($data['client_token']) ? trim($data['client_token']) : '';
    }

    if ($id <= 0) {
        respond_json(['success' => false, 'message' => 'Comment id is required'], 400);
    }

    // Check if comment exists and verify ownership
    $check = $conn->prepare("SELECT comment_id, user_id, client_token FROM comments WHERE comment_id = ? LIMIT 1");
    $check->bind_param("i", $id);
    $check->execute();
    $checkResult = $check->get_result();

    if ($checkResult->num_rows === 0) {
        respond_json(['success' => false, 'message' => 'Comment not found'], 404);
    }

    $commentData = $checkResult->fetch_assoc();
    $commentUserId = $commentData['user_id'];
    $existingToken = $commentData['client_token'];

    // Verify ownership: Either user_id matches OR client_token matches (for guests)
    $canDelete = false;
    
    if ($current_user_id && $commentUserId && $current_user_id == $commentUserId) {
        // Logged-in user deleting their own comment
        $canDelete = true;
    } elseif (!$commentUserId && $existingToken && $clientToken && $clientToken === $existingToken) {
        // Guest deleting their own comment via token
        $canDelete = true;
    }

    if (!$canDelete) {
        respond_json(['success' => false, 'message' => 'You can only delete your own comments'], 403);
    }

    $stmt = $conn->prepare("DELETE FROM comments WHERE comment_id = ?");
    $stmt->bind_param("i", $id);

    if (!$stmt->execute()) {
        respond_json(['success' => false, 'message' => 'Failed to delete comment'], 500);
    }

    respond_json(['success' => true]);
}

respond_json(['success' => false, 'message' => 'Method not allowed'], 405);