<?php
session_start();
$_SESSION['user_id'] = 42; // Fake logged in user

require_once __DIR__ . '/db.php';

// Simulate what GET returns
$result = $conn->query("SELECT comment_id, name, message, created_at, updated_at, user_id FROM comments ORDER BY created_at DESC");

$comments = [];
while ($row = $result->fetch_assoc()) {
    echo "Comment ID: {$row['comment_id']}, user_id in DB: {$row['user_id']}, Session user_id: " . ($_SESSION['user_id'] ?? 'NULL') . "\n";
    
    $row['is_mine'] = false;
    if (isset($_SESSION['user_id']) && $row['user_id'] == $_SESSION['user_id']) {
        $row['is_mine'] = true;
        echo "  -> MARKED AS MINE!\n";
    } else {
        echo "  -> NOT MINE\n";
    }
    
    unset($row['user_id']);
    $comments[] = $row;
}

echo "\n\nFinal response:\n";
print_r(['success' => true, 'comments' => $comments]);
?>