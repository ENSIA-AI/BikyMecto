// get-session-data.php
<?php
session_start();

header('Content-Type: application/json');

// Check if user is logged in
if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
    echo json_encode([
        'success' => true,
        'user' => [
            'user_id' => $_SESSION['user_id'] ?? null,
            'username' => $_SESSION['username'] ?? '',
            'email' => $_SESSION['email'] ?? '',
            'fullname' => $_SESSION['fullname'] ?? '',
            'phone' => $_SESSION['phone'] ?? '',
            'avatar' => $_SESSION['avatar'] ?? null
        ]
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Not logged in'
    ]);
}
?>