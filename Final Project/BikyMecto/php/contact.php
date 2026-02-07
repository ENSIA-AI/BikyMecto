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
    header('Location: ../html/Landing.html');
    exit();
}

// Optional: store messages so admins can see them later
$createTableSql = "
CREATE TABLE IF NOT EXISTS contact_messages (
    message_id INT(11) NOT NULL AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL,
    subject VARCHAR(150) NOT NULL,
    message TEXT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (message_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci";

$conn->query($createTableSql);

$rawInput = file_get_contents('php://input');
$data = [];
if (!empty($rawInput) && wants_json()) {
    $decoded = json_decode($rawInput, true);
    if (is_array($decoded)) {
        $data = $decoded;
    }
}

$name = trim($data['name'] ?? ($_POST['name'] ?? ''));
$email = trim($data['email'] ?? ($_POST['email'] ?? ''));
$subject = trim($data['subject'] ?? ($_POST['subject'] ?? ''));
$message = trim($data['message'] ?? ($_POST['message'] ?? ''));

if ($name === '' || $email === '' || $subject === '' || $message === '') {
    respond_json(['success' => false, 'message' => 'All fields are required.'], 400);
}

// Validate email
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    respond_json(['success' => false, 'message' => 'Invalid email address.'], 400);
}

// Sanitize inputs
$name = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
$email = filter_var($email, FILTER_SANITIZE_EMAIL);
$subject = htmlspecialchars($subject, ENT_QUOTES, 'UTF-8');
$message = htmlspecialchars($message, ENT_QUOTES, 'UTF-8');

// Limit lengths
if (strlen($name) > 100 || strlen($email) > 150 || strlen($subject) > 150) {
    respond_json(['success' => false, 'message' => 'Input too long.'], 400);
}

// Save in DB (best-effort; ignore failure)
if ($stmt = $conn->prepare("INSERT INTO contact_messages (name, email, subject, message) VALUES (?, ?, ?, ?)")) {
    $stmt->bind_param("ssss", $name, $email, $subject, $message);
    $stmt->execute();
}

// Send email
$to = 'bikymecto@gmail.com';
$emailSubject = "Contact Form: " . $subject;
$body = "You have received a new message from the BikyMecto landing page contact form.\r\n\r\n"
      . "Name: {$name}\r\n"
      . "Email: {$email}\r\n\r\n"
      . "Message:\r\n{$message}\r\n";

$headers = "From: {$name} <{$email}>\r\n";
$headers .= "Reply-To: {$email}\r\n";

$mailSent = @mail($to, $emailSubject, $body, $headers);

if (!$mailSent) {
    respond_json([
        'success' => false,
        'message' => 'Could not send email. Please check mail configuration on the server.'
    ], 500);
}

respond_json(['success' => true, 'message' => 'Message sent successfully.']);

