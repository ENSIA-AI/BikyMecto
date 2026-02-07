<?php
// Disable error display to prevent breaking JSON responses
ini_set('display_errors', 0);
error_reporting(E_ALL);

session_start();
require_once __DIR__ . "/db.php";

// Function to check if request wants JSON
function wants_json() {
    return (isset($_SERVER['HTTP_ACCEPT']) && stripos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false) ||
           (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest');
}

// Function to respond with JSON
function respond_json($data, $status = 200) {
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit();
}

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    if (wants_json()) {
        respond_json(['success' => false, 'message' => 'You must be logged in to submit a rating.'], 401);
    }
    $_SESSION['error_message'] = 'You must be logged in to submit a rating.';
    header("Location: ../html/NewestLogIn.html");
    exit();
}

// Check if form was submitted
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    if (wants_json()) {
        respond_json(['success' => false, 'message' => 'Invalid request method.'], 405);
    }
    header("Location: ../html/find-ride.php");
    exit();
}

$rater_user_id = (int)$_SESSION['user_id'];
$rated_user_id = isset($_POST['rated_user_id']) ? (int)$_POST['rated_user_id'] : 0;
$rating = isset($_POST['rating']) ? (int)$_POST['rating'] : 0;
$comment = isset($_POST['comment']) ? trim($_POST['comment']) : '';

// Validation
$errors = [];

if ($rated_user_id <= 0) {
    $errors[] = 'Invalid user to rate.';
}

if ($rater_user_id === $rated_user_id) {
    $errors[] = 'You cannot rate yourself.';
}

if ($rating < 1 || $rating > 5) {
    $errors[] = 'Rating must be between 1 and 5 stars.';
}

if (strlen($comment) > 500) {
    $errors[] = 'Comment must be less than 500 characters.';
}

// Check if rated user exists
$check_user = $conn->prepare("SELECT user_id, fullname FROM users WHERE user_id = ?");
$check_user->bind_param("i", $rated_user_id);
$check_user->execute();
$user_result = $check_user->get_result();

if ($user_result->num_rows === 0) {
    $errors[] = 'User to rate does not exist.';
}
$check_user->close();

// If there are errors, respond accordingly
if (!empty($errors)) {
    $error_message = implode(' ', $errors);
    if (wants_json()) {
        respond_json(['success' => false, 'message' => $error_message], 400);
    }
    $_SESSION['error_message'] = $error_message;
    header("Location: ../html/profile.php?user_id=" . $rated_user_id);
    exit();
}

try {
    // Check if user_ratings table exists
    $check_table = $conn->query("SHOW TABLES LIKE 'user_ratings'");
    if (!$check_table || $check_table->num_rows === 0) {
        // Create the table if it doesn't exist
        $create_table = "
        CREATE TABLE IF NOT EXISTS `user_ratings` (
            `rating_id` INT AUTO_INCREMENT PRIMARY KEY,
            `rater_user_id` INT NOT NULL,
            `rated_user_id` INT NOT NULL,
            `rating` TINYINT NOT NULL CHECK (rating BETWEEN 1 AND 5),
            `comment` TEXT,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY `unique_rating` (`rater_user_id`, `rated_user_id`),
            FOREIGN KEY (`rater_user_id`) REFERENCES `users`(`user_id`) ON DELETE CASCADE,
            FOREIGN KEY (`rated_user_id`) REFERENCES `users`(`user_id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ";
        $conn->query($create_table);
    }

    // Check if user has already rated this person
    $check_existing = $conn->prepare("SELECT rating_id, rating, comment FROM user_ratings WHERE rater_user_id = ? AND rated_user_id = ?");
    $check_existing->bind_param("ii", $rater_user_id, $rated_user_id);
    $check_existing->execute();
    $existing_result = $check_existing->get_result();
    
    $is_update = false;
    if ($existing_result->num_rows > 0) {
        // Update existing rating
        $is_update = true;
        $check_existing->close();
        
        $update_stmt = $conn->prepare("UPDATE user_ratings SET rating = ?, comment = ?, updated_at = NOW() WHERE rater_user_id = ? AND rated_user_id = ?");
        $update_stmt->bind_param("isii", $rating, $comment, $rater_user_id, $rated_user_id);
        
        if (!$update_stmt->execute()) {
            throw new Exception('Failed to update rating: ' . $update_stmt->error);
        }
        $update_stmt->close();
        
    } else {
        // Insert new rating
        $check_existing->close();
        
        $insert_stmt = $conn->prepare("INSERT INTO user_ratings (rater_user_id, rated_user_id, rating, comment) VALUES (?, ?, ?, ?)");
        $insert_stmt->bind_param("iiis", $rater_user_id, $rated_user_id, $rating, $comment);
        
        if (!$insert_stmt->execute()) {
            throw new Exception('Failed to insert rating: ' . $insert_stmt->error);
        }
        $insert_stmt->close();
    }
    
    // Calculate new average rating
    $avg_stmt = $conn->prepare("SELECT AVG(rating) as avg_rating, COUNT(*) as total FROM user_ratings WHERE rated_user_id = ?");
    $avg_stmt->bind_param("i", $rated_user_id);
    $avg_stmt->execute();
    $avg_result = $avg_stmt->get_result()->fetch_assoc();
    $new_avg = round($avg_result['avg_rating'], 1);
    $new_total = $avg_result['total'];
    $avg_stmt->close();
    
    $success_message = $is_update ? 'Your review has been updated successfully!' : 'Your review has been submitted successfully!';
    
    if (wants_json()) {
        respond_json([
            'success' => true,
            'message' => $success_message,
            'new_average' => $new_avg,
            'total_ratings' => $new_total
        ]);
    }
    
    $_SESSION['success_message'] = $success_message;
    header("Location: ../html/profile.php?user_id=" . $rated_user_id . "#ratings-section");
    exit();
    
} catch (Exception $e) {
    error_log("Rating submission error: " . $e->getMessage());
    $error_msg = 'An error occurred while submitting your review. Please try again.';
    
    if (wants_json()) {
        respond_json(['success' => false, 'message' => $error_msg], 500);
    }
    
    $_SESSION['error_message'] = $error_msg;
    header("Location: ../html/profile.php?user_id=" . $rated_user_id);
    exit();
}
?>