<?php
// Start session to check authentication
session_start();

header('Content-Type: application/json');

// Check if user is logged in
if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true && isset($_SESSION['user_id'])) {
    // User is logged in
    echo json_encode([
        'logged_in' => true,
        'user_id' => $_SESSION['user_id'],
        'username' => $_SESSION['username'] ?? '',
        'fullname' => $_SESSION['fullname'] ?? ''
    ]);
} else {
    // User is not logged in
    echo json_encode([
        'logged_in' => false
    ]);
}
?>