<?php
// test_setup.php - Diagnostic tool to check email verification setup
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>BikyMecto Email Verification - Setup Diagnostic</h1>";
echo "<style>
    body { font-family: Arial, sans-serif; padding: 20px; background: #f5f5f5; }
    .success { color: green; background: #e8f5e9; padding: 10px; margin: 10px 0; border-left: 4px solid green; }
    .error { color: red; background: #ffebee; padding: 10px; margin: 10px 0; border-left: 4px solid red; }
    .warning { color: orange; background: #fff3e0; padding: 10px; margin: 10px 0; border-left: 4px solid orange; }
    .info { color: blue; background: #e3f2fd; padding: 10px; margin: 10px 0; border-left: 4px solid blue; }
    h2 { margin-top: 30px; border-bottom: 2px solid #333; padding-bottom: 5px; }
</style>";

// 1. Check database connection
echo "<h2>1. Database Connection</h2>";
if (file_exists(__DIR__ . '/db.php')) {
    require_once __DIR__ . '/db.php';
    if (isset($conn) && $conn->ping()) {
        echo "<div class='success'>✓ Database connection successful</div>";
    } else {
        echo "<div class='error'>✗ Database connection failed</div>";
        exit;
    }
} else {
    echo "<div class='error'>✗ db.php file not found</div>";
    exit;
}

// 2. Check if email_verifications table exists
echo "<h2>2. Email Verifications Table</h2>";
$tableCheck = $conn->query("SHOW TABLES LIKE 'email_verifications'");
if ($tableCheck && $tableCheck->num_rows > 0) {
    echo "<div class='success'>✓ email_verifications table exists</div>";
    
    // Show table structure
    $structure = $conn->query("DESCRIBE email_verifications");
    echo "<div class='info'><strong>Table structure:</strong><br>";
    echo "<table border='1' cellpadding='5' style='background: white; margin-top: 10px;'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th></tr>";
    while ($row = $structure->fetch_assoc()) {
        echo "<tr><td>{$row['Field']}</td><td>{$row['Type']}</td><td>{$row['Null']}</td><td>{$row['Key']}</td></tr>";
    }
    echo "</table></div>";
} else {
    echo "<div class='error'>✗ email_verifications table does NOT exist</div>";
    echo "<div class='warning'>Run this SQL to create it:</div>";
    echo "<pre style='background: white; padding: 15px; overflow: auto;'>
CREATE TABLE IF NOT EXISTS email_verifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(255) NOT NULL,
    code_hash VARCHAR(64) NOT NULL,
    fullname VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    expires_at DATETIME NOT NULL,
    verified TINYINT(1) DEFAULT 0,
    INDEX idx_email (email),
    INDEX idx_expires (expires_at)
);
    </pre>";
}

// 3. Check PHPMailer
echo "<h2>3. PHPMailer Installation</h2>";
$possiblePaths = [
    __DIR__ . '/vendor/autoload.php',
    __DIR__ . '/../vendor/autoload.php',
    dirname(dirname(__DIR__)) . '/vendor/autoload.php'
];

$phpmailerFound = false;
foreach ($possiblePaths as $path) {
    if (file_exists($path)) {
        echo "<div class='success'>✓ Found autoload.php at: $path</div>";
        require_once $path;
        $phpmailerFound = true;
        
        if (class_exists('PHPMailer\PHPMailer\PHPMailer')) {
            echo "<div class='success'>✓ PHPMailer class is available</div>";
        } else {
            echo "<div class='error'>✗ PHPMailer class not found after loading autoload.php</div>";
        }
        break;
    }
}

if (!$phpmailerFound) {
    echo "<div class='error'>✗ vendor/autoload.php not found in any expected location</div>";
    echo "<div class='warning'>Run: composer require phpmailer/phpmailer</div>";
}

// 4. Check required PHP files
echo "<h2>4. Required PHP Files</h2>";
$requiredFiles = [
    'send_signup_verification.php',
    'verify_signup_code.php',
    'NewestSignup.php'
];

foreach ($requiredFiles as $file) {
    if (file_exists(__DIR__ . '/' . $file)) {
        echo "<div class='success'>✓ $file exists</div>";
    } else {
        echo "<div class='error'>✗ $file NOT found</div>";
    }
}

// 5. Check HTML and JS files
echo "<h2>5. Frontend Files</h2>";
$htmlPath = __DIR__ . '/../html/NewestSignup.html';
$jsPath = __DIR__ . '/../js/signup-verification.js';

if (file_exists($htmlPath)) {
    echo "<div class='success'>✓ NewestSignup.html exists</div>";
    
    // Check if it includes the verification script
    $htmlContent = file_get_contents($htmlPath);
    if (strpos($htmlContent, 'signup-verification.js') !== false) {
        echo "<div class='success'>✓ HTML includes signup-verification.js</div>";
    } else {
        echo "<div class='error'>✗ HTML does NOT include signup-verification.js</div>";
        echo "<div class='warning'>Add this before &lt;/body&gt;: &lt;script src=\"../js/signup-verification.js\"&gt;&lt;/script&gt;</div>";
    }
    
    if (strpos($htmlContent, 'verification-modal') !== false) {
        echo "<div class='success'>✓ HTML includes verification modal</div>";
    } else {
        echo "<div class='error'>✗ HTML does NOT include verification modal</div>";
    }
} else {
    echo "<div class='error'>✗ NewestSignup.html NOT found at $htmlPath</div>";
}

if (file_exists($jsPath)) {
    echo "<div class='success'>✓ signup-verification.js exists</div>";
} else {
    echo "<div class='error'>✗ signup-verification.js NOT found at $jsPath</div>";
}

// 6. Email configuration check
echo "<h2>6. Email Configuration</h2>";
echo "<div class='info'>Check send_signup_verification.php for these settings:</div>";
echo "<pre style='background: white; padding: 15px;'>
\$mail->Host       = 'smtp.gmail.com';
\$mail->Username   = 'hibarahibara566@gmail.com';
\$mail->Password   = 'huxv qzpb vpsk ifrx';  // App Password
\$mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
\$mail->Port       = 587;
</pre>";
echo "<div class='warning'>⚠ Make sure you're using a Gmail App Password, not your regular password</div>";

// 7. Test email sending (optional - commented out for safety)
echo "<h2>7. Test Email Send</h2>";
echo "<div class='info'>To test email sending, create a simple test form on a separate page that calls send_signup_verification.php</div>";

echo "<h2>Summary</h2>";
echo "<div class='info'>
<strong>Next Steps:</strong><br>
1. Fix any errors shown above in red<br>
2. If table doesn't exist, create it using the SQL provided<br>
3. Ensure all files are in the correct directories<br>
4. Check browser console (F12) for JavaScript errors<br>
5. Try the signup process and check for specific error messages
</div>";

echo "<hr><p style='text-align: center; color: #666;'>Diagnostic complete. Check all items above.</p>";
?>