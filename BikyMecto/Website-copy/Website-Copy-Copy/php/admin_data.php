<?php
require_once __DIR__ . '/db.php';

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-Requested-With');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit();
}

function respond_json(array $payload, int $status = 200): void {
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($payload);
    exit();
}

// Basic security: Check if request has proper headers (admin should be logged in via frontend)
// In production, you'd want to verify session/token here
// For now, we'll rely on frontend session management

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $commentsRes = $conn->query("SELECT comment_id, name, message, created_at FROM comments ORDER BY created_at DESC");
    $messagesRes = $conn->query("SELECT message_id, name, email, subject, message, created_at FROM contact_messages ORDER BY created_at DESC");
    $bikesRes = $conn->query("SELECT bike_id, bike_type, status_bike, photo, price_per_hour, description FROM bikes ORDER BY bike_id DESC");

    $comments = [];
    if ($commentsRes) {
        while ($row = $commentsRes->fetch_assoc()) {
            $comments[] = $row;
        }
    }

    $messages = [];
    if ($messagesRes) {
        while ($row = $messagesRes->fetch_assoc()) {
            $messages[] = $row;
        }
    }

    $bikes = [];
    if ($bikesRes) {
        while ($row = $bikesRes->fetch_assoc()) {
            $bikes[] = $row;
        }
    }

    respond_json([
        'success' => true,
        'comments' => $comments,
        'messages' => $messages,
        'bikes' => $bikes
    ]);
}

if ($method === 'POST') {
    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);
    if (!is_array($data)) {
        $data = [];
    }

    $action = $data['action'] ?? '';

    if ($action === 'delete_comment') {
        $id = isset($data['comment_id']) ? (int)$data['comment_id'] : 0;
        if ($id <= 0) {
            respond_json(['success' => false, 'message' => 'Invalid comment id'], 400);
        }
        $stmt = $conn->prepare("DELETE FROM comments WHERE comment_id = ?");
        $stmt->bind_param("i", $id);
        if (!$stmt->execute()) {
            respond_json(['success' => false, 'message' => 'Failed to delete comment'], 500);
        }
        respond_json(['success' => true]);
    }

    if ($action === 'delete_message') {
        $id = isset($data['message_id']) ? (int)$data['message_id'] : 0;
        if ($id <= 0) {
            respond_json(['success' => false, 'message' => 'Invalid message id'], 400);
        }
        $stmt = $conn->prepare("DELETE FROM contact_messages WHERE message_id = ?");
        $stmt->bind_param("i", $id);
        if (!$stmt->execute()) {
            respond_json(['success' => false, 'message' => 'Failed to delete message'], 500);
        }
        respond_json(['success' => true]);
    }

    if ($action === 'add_bike') {
        $bikeType = trim($data['bike_type'] ?? '');
        $status = trim($data['status_bike'] ?? 'Available');
        $price = isset($data['price_per_hour']) ? (float)$data['price_per_hour'] : 0;
        $description = trim($data['description'] ?? '');
        $photo = trim($data['photo'] ?? '');

        if ($bikeType === '') {
            respond_json(['success' => false, 'message' => 'Bike type is required'], 400);
        }

        // Sanitize inputs
        $bikeType = htmlspecialchars($bikeType, ENT_QUOTES, 'UTF-8');
        $status = htmlspecialchars($status, ENT_QUOTES, 'UTF-8');
        $description = htmlspecialchars($description, ENT_QUOTES, 'UTF-8');
        $photo = htmlspecialchars($photo, ENT_QUOTES, 'UTF-8');

        $stmt = $conn->prepare("INSERT INTO bikes (bike_type, status_bike, price_per_hour, description, photo) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("ssdss", $bikeType, $status, $price, $description, $photo);
        if (!$stmt->execute()) {
            respond_json(['success' => false, 'message' => 'Failed to add bike: ' . $stmt->error], 500);
        }
        respond_json(['success' => true, 'message' => 'Bike added successfully']);
    }

    if ($action === 'update_bike') {
        $id = isset($data['bike_id']) ? (int)$data['bike_id'] : 0;
        $bikeType = trim($data['bike_type'] ?? '');
        $status = trim($data['status_bike'] ?? 'Available');
        $price = isset($data['price_per_hour']) ? (float)$data['price_per_hour'] : 0;
        $description = trim($data['description'] ?? '');
        $photo = trim($data['photo'] ?? '');

        if ($id <= 0 || $bikeType === '') {
            respond_json(['success' => false, 'message' => 'Bike id and type are required'], 400);
        }

        // Sanitize inputs
        $bikeType = htmlspecialchars($bikeType, ENT_QUOTES, 'UTF-8');
        $status = htmlspecialchars($status, ENT_QUOTES, 'UTF-8');
        $description = htmlspecialchars($description, ENT_QUOTES, 'UTF-8');
        $photo = htmlspecialchars($photo, ENT_QUOTES, 'UTF-8');

        $stmt = $conn->prepare("UPDATE bikes SET bike_type = ?, status_bike = ?, price_per_hour = ?, description = ?, photo = ? WHERE bike_id = ?");
        $stmt->bind_param("ssdssi", $bikeType, $status, $price, $description, $photo, $id);
        if (!$stmt->execute()) {
            respond_json(['success' => false, 'message' => 'Failed to update bike: ' . $stmt->error], 500);
        }
        respond_json(['success' => true, 'message' => 'Bike updated successfully']);
    }

    if ($action === 'delete_bike') {
        $id = isset($data['bike_id']) ? (int)$data['bike_id'] : 0;
        if ($id <= 0) {
            respond_json(['success' => false, 'message' => 'Invalid bike id'], 400);
        }
        $stmt = $conn->prepare("DELETE FROM bikes WHERE bike_id = ?");
        $stmt->bind_param("i", $id);
        if (!$stmt->execute()) {
            respond_json(['success' => false, 'message' => 'Failed to delete bike: ' . $stmt->error], 500);
        }
        respond_json(['success' => true, 'message' => 'Bike deleted successfully']);
    }

    respond_json(['success' => false, 'message' => 'Unknown action'], 400);
}

respond_json(['success' => false, 'message' => 'Method not allowed'], 405);

