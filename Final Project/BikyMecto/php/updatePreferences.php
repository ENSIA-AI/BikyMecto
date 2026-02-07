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

$emailNotifications = isset($data['emailNotifications']) ? 1 : 0;
$smsNotifications = isset($data['smsNotifications']) ? 1 : 0;
$marketingEmails = isset($data['marketingEmails']) ? 1 : 0;
$username = $data['username'] ?? '';

if ($username === '') {
    $message = 'Username is required.';
    if (wants_json()) {
        respond_json(['success' => false, 'message' => $message], 400);
    }
    header('Location: ../html/settings.html?error=missing_username');
    exit();
}

$checkColumn = $conn->query("SHOW COLUMNS FROM Users LIKE 'email_notifications'");
if ($checkColumn->num_rows === 0) {
    $conn->query("ALTER TABLE Users ADD COLUMN email_notifications TINYINT(1) DEFAULT 1, ADD COLUMN sms_notifications TINYINT(1) DEFAULT 0, ADD COLUMN marketing_emails TINYINT(1) DEFAULT 0");
}

$update = $conn->prepare("UPDATE Users SET email_notifications = ?, sms_notifications = ?, marketing_emails = ? WHERE username = ?");
$update->bind_param("iiis", $emailNotifications, $smsNotifications, $marketingEmails, $username);

if ($update->execute()) {
    if (wants_json()) {
        respond_json([
            'success' => true,
            'message' => 'Preferences updated successfully.',
            'preferences' => [
                'emailNotifications' => $emailNotifications,
                'smsNotifications' => $smsNotifications,
                'marketingEmails' => $marketingEmails
            ]
        ]);
    }
    header('Location: ../html/settings.html?success=preferences_updated');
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

