<?php
session_start();
require_once __DIR__ . "/db.php";

header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit();
}

$user_id = (int)$_SESSION['user_id'];

// Check if file was uploaded
if (!isset($_FILES['profile_photo']) || $_FILES['profile_photo']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['success' => false, 'message' => 'No file uploaded or upload error']);
    exit();
}

$file = $_FILES['profile_photo'];

// Validate file type
$allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
$file_type = mime_content_type($file['tmp_name']);

if (!in_array($file_type, $allowed_types)) {
    echo json_encode(['success' => false, 'message' => 'Invalid file type. Only JPG, PNG, GIF, and WEBP are allowed']);
    exit();
}

// Validate file size (5MB max)
if ($file['size'] > 5 * 1024 * 1024) {
    echo json_encode(['success' => false, 'message' => 'File size exceeds 5MB limit']);
    exit();
}

// Create upload directory if it doesn't exist
$upload_dir = __DIR__ . '/../uploads/avatars/';
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0755, true);
}

// Get current profile image to delete old one
$stmt = $conn->prepare("SELECT profile_image FROM users WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$old_image = $user['profile_image'] ?? null;
$stmt->close();

// Generate unique filename
$extension = pathinfo($file['name'], PATHINFO_EXTENSION);
$filename = 'user_' . $user_id . '_' . time() . '.' . $extension;
$filepath = $upload_dir . $filename;
$db_filepath = 'uploads/avatars/' . $filename;

// Move uploaded file
if (!move_uploaded_file($file['tmp_name'], $filepath)) {
    echo json_encode(['success' => false, 'message' => 'Failed to save uploaded file']);
    exit();
}

// Update database
$stmt = $conn->prepare("UPDATE users SET profile_image = ? WHERE user_id = ?");
$stmt->bind_param("si", $db_filepath, $user_id);

if ($stmt->execute()) {
    // Delete old profile image if it exists and is not the default
    if ($old_image && $old_image !== 'uploads/avatars/default.png') {
        $old_filepath = __DIR__ . '/../' . $old_image;
        if (file_exists($old_filepath)) {
            unlink($old_filepath);
        }
    }
    
    $stmt->close();
    echo json_encode([
        'success' => true, 
        'message' => 'Profile photo updated successfully',
        'image_path' => $db_filepath
    ]);
} else {
    // Delete uploaded file if database update fails
    unlink($filepath);
    $stmt->close();
    echo json_encode(['success' => false, 'message' => 'Database update failed']);
}
?>