<?php
require_once __DIR__ . '/db.php';

function wants_json(): bool {
    $acceptsJson = isset($_SERVER['HTTP_ACCEPT']) && stripos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false;
    $isAjax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    return $acceptsJson || $isAjax;
}

function respond_json(array $payload, int $status = 200): void {
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($payload);
    exit();
}

$username = $_GET['username'] ?? '';

if ($username === '') {
    respond_json(['success' => false, 'message' => 'Username is required.'], 400);
}

$checkColumn = $conn->query("SHOW COLUMNS FROM Users LIKE 'email_notifications'");
if ($checkColumn->num_rows === 0) {
    respond_json([
        'success' => true,
        'preferences' => [
            'emailNotifications' => true,
            'smsNotifications' => false,
            'marketingEmails' => false
        ]
    ]);
    exit();
}

$stmt = $conn->prepare("SELECT email_notifications, sms_notifications, marketing_emails FROM Users WHERE username = ? LIMIT 1");
$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    respond_json(['success' => false, 'message' => 'User not found.'], 404);
    exit();
}

$user = $result->fetch_assoc();

respond_json([
    'success' => true,
    'preferences' => [
        'emailNotifications' => (bool)$user['email_notifications'],
        'smsNotifications' => (bool)$user['sms_notifications'],
        'marketingEmails' => (bool)$user['marketing_emails']
    ]
]);

$conn->close();
?>

