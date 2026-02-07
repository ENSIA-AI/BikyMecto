<?php
// manual_verification_insert.php - Manually insert a test verification code
require_once __DIR__ . '/db.php';

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html>
<head>
    <title>Manual Verification Code Insert</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; max-width: 800px; margin: 0 auto; }
        .form-group { margin: 15px 0; }
        label { display: block; font-weight: bold; margin-bottom: 5px; }
        input, button { padding: 10px; font-size: 16px; width: 100%; box-sizing: border-box; }
        button { background: #4CAF50; color: white; border: none; cursor: pointer; margin-top: 10px; }
        button:hover { background: #45a049; }
        .success { background: #e8f5e9; color: green; padding: 15px; margin: 15px 0; border-radius: 5px; }
        .error { background: #ffebee; color: red; padding: 15px; margin: 15px 0; border-radius: 5px; }
        .info { background: #e3f2fd; color: #1976d2; padding: 15px; margin: 15px 0; border-radius: 5px; }
        .code-display { background: #fff3e0; padding: 20px; border-radius: 10px; margin: 15px 0; }
        .code-display .code { font-size: 32px; font-weight: bold; color: #003d20; letter-spacing: 5px; text-align: center; font-family: 'Courier New', monospace; }
    </style>
</head>
<body>
    <h1>Manual Verification Code Insert</h1>
    <p>This tool will manually insert a verification code into the database for testing.</p>

    <form method="POST">
        <div class="form-group">
            <label>Email:</label>
            <input type="email" name="email" required placeholder="user@example.com" />
        </div>
        
        <div class="form-group">
            <label>Full Name:</label>
            <input type="text" name="fullname" placeholder="John Doe" />
        </div>
        
        <button type="submit" name="generate">Generate & Insert Code</button>
    </form>

<?php
if (isset($_POST['generate'])) {
    $email = trim($_POST['email']);
    $fullname = trim($_POST['fullname']);
    
    // Generate code
    $code = sprintf("%06d", random_int(0, 999999));
    $code_hash = hash('sha256', $code);
    $expires_at = date('Y-m-d H:i:s', strtotime('+15 minutes'));
    
    // Delete old records
    $deleteStmt = $conn->prepare("DELETE FROM email_verifications WHERE email = ?");
    if ($deleteStmt) {
        $deleteStmt->bind_param("s", $email);
        $deleteStmt->execute();
        $deleted = $deleteStmt->affected_rows;
        $deleteStmt->close();
        echo "<div class='info'>Deleted $deleted old records for this email</div>";
    }
    
    // Insert new code
    $insertStmt = $conn->prepare("INSERT INTO email_verifications (email, code_hash, fullname, expires_at, verified) VALUES (?, ?, ?, ?, 0)");
    if ($insertStmt) {
        $insertStmt->bind_param("ssss", $email, $code_hash, $fullname, $expires_at);
        
        if ($insertStmt->execute()) {
            $insertId = $insertStmt->insert_id;
            
            echo "<div class='success'>✓ Successfully inserted verification code!</div>";
            echo "<div class='code-display'>";
            echo "<p><strong>Use this code to test:</strong></p>";
            echo "<div class='code'>$code</div>";
            echo "</div>";
            
            echo "<div class='info'>";
            echo "<strong>Details:</strong><br>";
            echo "Email: $email<br>";
            echo "Code: $code<br>";
            echo "Hash: $code_hash<br>";
            echo "Expires: $expires_at<br>";
            echo "Insert ID: $insertId<br>";
            echo "</div>";
            
            // Verify it was inserted
            $verifyStmt = $conn->prepare("SELECT * FROM email_verifications WHERE id = ?");
            $verifyStmt->bind_param("i", $insertId);
            $verifyStmt->execute();
            $result = $verifyStmt->get_result();
            
            if ($result->num_rows > 0) {
                $row = $result->fetch_assoc();
                echo "<div class='success'>✓ Verified: Record exists in database</div>";
                echo "<div class='info'>";
                echo "<strong>Database Record:</strong><br>";
                echo "ID: {$row['id']}<br>";
                echo "Email: {$row['email']}<br>";
                echo "Hash: {$row['code_hash']}<br>";
                echo "Fullname: {$row['fullname']}<br>";
                echo "Created: {$row['created_at']}<br>";
                echo "Expires: {$row['expires_at']}<br>";
                echo "Verified: {$row['verified']}<br>";
                echo "</div>";
            } else {
                echo "<div class='error'>✗ WARNING: Record not found after insert!</div>";
            }
            
        } else {
            echo "<div class='error'>✗ Failed to insert: " . $insertStmt->error . "</div>";
        }
        $insertStmt->close();
    } else {
        echo "<div class='error'>✗ Failed to prepare statement: " . $conn->error . "</div>";
    }
}
?>

    <hr>
    <h2>Current Records</h2>
    <?php
    $result = $conn->query("SELECT * FROM email_verifications ORDER BY created_at DESC LIMIT 5");
    if ($result && $result->num_rows > 0) {
        echo "<table border='1' cellpadding='10' style='width: 100%; border-collapse: collapse;'>";
        echo "<tr style='background: #4CAF50; color: white;'>";
        echo "<th>ID</th><th>Email</th><th>Hash (first 20)</th><th>Created</th><th>Expires</th><th>Verified</th>";
        echo "</tr>";
        
        while ($row = $result->fetch_assoc()) {
            $expired = strtotime($row['expires_at']) < time();
            $rowStyle = $expired ? "background: #ffcdd2;" : "background: white;";
            echo "<tr style='$rowStyle'>";
            echo "<td>{$row['id']}</td>";
            echo "<td>{$row['email']}</td>";
            echo "<td>" . substr($row['code_hash'], 0, 20) . "...</td>";
            echo "<td>{$row['created_at']}</td>";
            echo "<td>{$row['expires_at']}</td>";
            echo "<td>" . ($row['verified'] ? 'Yes' : 'No') . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p>No records found</p>";
    }
    ?>

</body>
</html>