<?php
// forgot_password_code.php
// Disable error display to prevent HTML in JSON response
ini_set('display_errors', 0);
error_reporting(E_ALL);

require_once __DIR__ . '/db.php';

// Import PHPMailer classes
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

// Try multiple locations for vendor/autoload.php
if (file_exists(__DIR__ . '/vendor/autoload.php')) {
    require __DIR__ . '/vendor/autoload.php';
} elseif (file_exists(__DIR__ . '/../vendor/autoload.php')) {
    require __DIR__ . '/../vendor/autoload.php';
} elseif (file_exists(dirname(dirname(__DIR__)) . '/vendor/autoload.php')) {
    require dirname(dirname(__DIR__)) . '/vendor/autoload.php';
} else {
    error_log("PHPMailer vendor/autoload.php not found");
    respond_json(['success' => false, 'message' => 'Email service is not properly configured. Please ensure PHPMailer is installed.'], 500);
}

// Set JSON header
header('Content-Type: application/json');

function respond_json(array $payload, int $status = 200): void {
    http_response_code($status);
    echo json_encode($payload);
    exit();
}

// Check request method
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond_json(['success' => false, 'message' => 'Method not allowed'], 405);
}

// Get JSON input
$rawInput = file_get_contents('php://input');
$data = json_decode($rawInput, true);

if (json_last_error() !== JSON_ERROR_NONE) {
    respond_json(['success' => false, 'message' => 'Invalid JSON data'], 400);
}

$email = trim($data['email'] ?? '');

// Validate input
if ($email === '') {
    respond_json(['success' => false, 'message' => 'Email is required'], 400);
}

// Validate email format
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    respond_json(['success' => false, 'message' => 'Invalid email format'], 400);
}

// Check if email exists in database
$stmt = $conn->prepare("SELECT user_id, username, fullname FROM users WHERE email = ? LIMIT 1");
if (!$stmt) {
    // Try uppercase table name
    $stmt = $conn->prepare("SELECT user_id, username, fullname FROM Users WHERE email = ? LIMIT 1");
}

if (!$stmt) {
    error_log("Database prepare failed: " . $conn->error);
    respond_json(['success' => false, 'message' => 'Database error occurred'], 500);
}

$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $stmt->close();
    // Don't reveal that email doesn't exist (security best practice)
    respond_json(['success' => true, 'message' => 'If the email exists, a verification code has been sent.']);
}

$user = $result->fetch_assoc();
$stmt->close();

// Generate 6-digit verification code
$code = sprintf("%06d", random_int(0, 999999));

// Hash the code before storing (security best practice)
$code_hash = hash('sha256', $code);

// Set expiration time (15 minutes from now)
$expires_at = date('Y-m-d H:i:s', strtotime('+15 minutes'));

// Store the hashed code in database
$updateStmt = $conn->prepare("UPDATE users SET reset_token = ?, reset_token_expires = ? WHERE user_id = ?");
if (!$updateStmt) {
    $updateStmt = $conn->prepare("UPDATE Users SET reset_token = ?, reset_token_expires = ? WHERE user_id = ?");
}

if (!$updateStmt) {
    error_log("Database update prepare failed: " . $conn->error);
    respond_json(['success' => false, 'message' => 'Database error occurred'], 500);
}

$updateStmt->bind_param("ssi", $code_hash, $expires_at, $user['user_id']);

if (!$updateStmt->execute()) {
    $updateStmt->close();
    error_log("Failed to store reset token for user: " . $user['username']);
    respond_json(['success' => false, 'message' => 'Failed to generate reset code'], 500);
}

$updateStmt->close();

// Send email using PHPMailer
$mail = new PHPMailer(true);

try {
    // Server settings
    $mail->isSMTP();
    $mail->Host       = 'smtp.gmail.com';  // Change to your SMTP server
    $mail->SMTPAuth   = true;
    $mail->Username   = 'hibarahibara566@gmail.com';  // YOUR GMAIL ADDRESS
    $mail->Password   = 'huxv qzpb vpsk ifrx';      // YOUR GMAIL APP PASSWORD
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port       = 587;

    // Recipients
    $mail->setFrom('hibarahibara566@gmail.com', 'BikyMecto');
    $mail->addAddress($email, $user['fullname']);

    // Content
    $mail->isHTML(true);
    $mail->Subject = 'Password Reset Verification Code - BikyMecto';
    
    $mail->Body = "
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: linear-gradient(135deg, #b5e61d 0%, #8cc63f 100%); 
                     padding: 30px; text-align: center; border-radius: 10px 10px 0 0; }
            .header h1 { color: #003d20; margin: 0; }
            .content { background: #f5ffd7; padding: 30px; border-radius: 0 0 10px 10px; }
            .code-box { background: white; padding: 20px; text-align: center; 
                       border: 2px solid #a4cc3c; border-radius: 10px; margin: 20px 0; }
            .code { font-size: 32px; font-weight: bold; color: #003d20; 
                   letter-spacing: 5px; font-family: 'Courier New', monospace; }
            .warning { color: #c41e3a; font-size: 14px; margin-top: 20px; }
            .footer { text-align: center; margin-top: 20px; font-size: 12px; color: #666; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h1>🚴 BikyMecto</h1>
            </div>
            <div class='content'>
                <h2>Password Reset Request</h2>
                <p>Hello " . htmlspecialchars($user['fullname']) . ",</p>
                <p>We received a request to reset your password. Use the verification code below to proceed:</p>
                
                <div class='code-box'>
                    <div class='code'>" . $code . "</div>
                </div>
                
                <p><strong>This code will expire in 15 minutes.</strong></p>
                
                <p>If you didn't request a password reset, please ignore this email or contact us if you have concerns.</p>
                
                <div class='warning'>
                    ⚠️ Never share this code with anyone. BikyMecto staff will never ask for your verification code.
                </div>
                
                <div class='footer'>
                    <p>© 2025 BikyMecto. All rights reserved.</p>
                    <p>This is an automated message, please do not reply.</p>
                </div>
            </div>
        </div>
    </body>
    </html>
    ";

    $mail->AltBody = "Your BikyMecto password reset code is: $code\n\nThis code will expire in 15 minutes.\n\nIf you didn't request this, please ignore this email.";

    $mail->send();
    error_log("Password reset code sent to: " . $email);
    respond_json(['success' => true, 'message' => 'Verification code sent to your email']);

} catch (Exception $e) {
    error_log("Email sending failed: " . $mail->ErrorInfo);
    respond_json(['success' => false, 'message' => 'Failed to send verification email. Please try again later.'], 500);
}
?>