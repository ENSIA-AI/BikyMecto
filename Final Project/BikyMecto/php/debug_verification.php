<?php
// debug_verification.php - Check verification codes in database
require_once __DIR__ . '/db.php';

header('Content-Type: text/html; charset=utf-8');

echo "<h1>Email Verification Debug Tool</h1>";
echo "<style>
    body { font-family: Arial, sans-serif; padding: 20px; }
    table { border-collapse: collapse; width: 100%; margin: 20px 0; }
    th, td { border: 1px solid #ddd; padding: 12px; text-align: left; }
    th { background-color: #4CAF50; color: white; }
    .success { color: green; background: #e8f5e9; padding: 10px; margin: 10px 0; }
    .error { color: red; background: #ffebee; padding: 10px; margin: 10px 0; }
    .info { color: blue; background: #e3f2fd; padding: 10px; margin: 10px 0; }
    input, button { padding: 10px; margin: 5px; font-size: 16px; }
    button { background: #4CAF50; color: white; border: none; cursor: pointer; border-radius: 5px; }
</style>";

// Display all verification records
echo "<h2>Current Verification Records</h2>";
$result = $conn->query("SELECT * FROM email_verifications ORDER BY created_at DESC LIMIT 10");

if ($result && $result->num_rows > 0) {
    echo "<table>";
    echo "<tr><th>ID</th><th>Email</th><th>Code Hash (first 20 chars)</th><th>Fullname</th><th>Created</th><th>Expires</th><th>Verified</th></tr>";
    
    while ($row = $result->fetch_assoc()) {
        $expired = strtotime($row['expires_at']) < time() ? ' style="background-color: #ffcdd2;"' : '';
        echo "<tr$expired>";
        echo "<td>{$row['id']}</td>";
        echo "<td>{$row['email']}</td>";
        echo "<td>" . substr($row['code_hash'], 0, 20) . "...</td>";
        echo "<td>{$row['fullname']}</td>";
        echo "<td>{$row['created_at']}</td>";
        echo "<td>{$row['expires_at']}</td>";
        echo "<td>" . ($row['verified'] ? 'Yes' : 'No') . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    if ($result->num_rows > 0) {
        echo "<div class='info'>Red rows are expired</div>";
    }
} else {
    echo "<div class='error'>No verification records found</div>";
}

// Test code verification
echo "<h2>Test Code Verification</h2>";
echo "<form method='POST'>";
echo "<input type='email' name='test_email' placeholder='Email' required />";
echo "<input type='text' name='test_code' placeholder='6-digit code' maxlength='6' required />";
echo "<button type='submit' name='test_verify'>Test Verification</button>";
echo "</form>";

if (isset($_POST['test_verify'])) {
    $testEmail = trim($_POST['test_email']);
    $testCode = trim($_POST['test_code']);
    
    echo "<h3>Debug Information:</h3>";
    echo "<div class='info'>";
    echo "<strong>Email:</strong> " . htmlspecialchars($testEmail) . "<br>";
    echo "<strong>Code entered:</strong> " . htmlspecialchars($testCode) . "<br>";
    echo "<strong>Code length:</strong> " . strlen($testCode) . "<br>";
    echo "<strong>Code hash:</strong> " . hash('sha256', $testCode) . "<br>";
    echo "</div>";
    
    // Check database
    $stmt = $conn->prepare("SELECT * FROM email_verifications WHERE email = ? ORDER BY created_at DESC LIMIT 1");
    $stmt->bind_param("s", $testEmail);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $record = $result->fetch_assoc();
        $code_hash = hash('sha256', $testCode);
        
        echo "<div class='info'>";
        echo "<strong>Database code hash:</strong> " . $record['code_hash'] . "<br>";
        echo "<strong>Generated code hash:</strong> " . $code_hash . "<br>";
        echo "<strong>Hashes match:</strong> " . ($code_hash === $record['code_hash'] ? 'YES ✓' : 'NO ✗') . "<br>";
        echo "<strong>Expired:</strong> " . (strtotime($record['expires_at']) < time() ? 'YES' : 'NO') . "<br>";
        echo "<strong>Already verified:</strong> " . ($record['verified'] ? 'YES' : 'NO') . "<br>";
        echo "</div>";
        
        // Try to verify with actual logic
        $code_hash_test = hash('sha256', $testCode);
        $verify_stmt = $conn->prepare("SELECT id FROM email_verifications WHERE email = ? AND code_hash = ? AND expires_at > NOW() AND verified = 0");
        $verify_stmt->bind_param("ss", $testEmail, $code_hash_test);
        $verify_stmt->execute();
        $verify_result = $verify_stmt->get_result();
        
        if ($verify_result->num_rows > 0) {
            echo "<div class='success'>✓ Code verification would SUCCEED</div>";
        } else {
            echo "<div class='error'>✗ Code verification would FAIL</div>";
            
            // Check why
            if (strtotime($record['expires_at']) < time()) {
                echo "<div class='error'>Reason: Code is EXPIRED</div>";
            } elseif ($record['verified'] == 1) {
                echo "<div class='error'>Reason: Code already VERIFIED</div>";
            } elseif ($code_hash !== $record['code_hash']) {
                echo "<div class='error'>Reason: Code HASH doesn't match</div>";
            }
        }
    } else {
        echo "<div class='error'>No verification record found for this email</div>";
    }
}

// Manual code entry test
echo "<h2>Manual Hash Test</h2>";
echo "<form method='POST'>";
echo "<input type='text' name='manual_code' placeholder='Enter any code' />";
echo "<button type='submit' name='test_hash'>Generate Hash</button>";
echo "</form>";

if (isset($_POST['test_hash'])) {
    $manualCode = $_POST['manual_code'];
    echo "<div class='info'>";
    echo "<strong>Original code:</strong> '$manualCode'<br>";
    echo "<strong>Code with sprintf(\"%06d\"):</strong> '" . sprintf("%06d", (int)$manualCode) . "'<br>";
    echo "<strong>Hash of original:</strong> " . hash('sha256', $manualCode) . "<br>";
    echo "<strong>Hash of sprintf version:</strong> " . hash('sha256', sprintf("%06d", (int)$manualCode)) . "<br>";
    echo "</div>";
}

?>