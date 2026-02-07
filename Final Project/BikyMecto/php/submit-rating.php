<?php
session_start();
require_once __DIR__ . "/db.php";

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    $_SESSION['error_message'] = 'You must be logged in to submit a rating.';
    header("Location: ../html/NewestLogIn.html");
    exit();
}

// Check if form was submitted
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['error_message'] = 'Invalid request method.';
    header("Location: ../html/find-ride.php");
    exit();
}

$rater_user_id = (int)$_SESSION['user_id'];
$rated_user_id = isset($_POST['rated_user_id']) ? (int)$_POST['rated_user_id'] : 0;
$rating = isset($_POST['rating']) ? (int)$_POST['rating'] : 0;
$comment = isset($_POST['comment']) ? trim($_POST['comment']) : '';

// Validation
$errors = [];

// Check if rated_user_id is valid
if ($rated_user_id <= 0) {
    $errors[] = 'Invalid user to rate.';
}

// Check if user is trying to rate themselves
if ($rater_user_id === $rated_user_id) {
    $errors[] = 'You cannot rate yourself.';
}

// Check if rating is valid (1-5)
if ($rating < 1 || $rating > 5) {
    $errors[] = 'Rating must be between 1 and 5 stars.';
}

// Check if comment is too long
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
$rated_user = $user_result->fetch_assoc();
$check_user->close();

// If there are errors, redirect back
if (!empty($errors)) {
    $_SESSION['error_message'] = implode(' ', $errors);
    header("Location: ../html/profile.php?user_id=" . $rated_user_id);
    exit();
}

try {
    // Check if user has already rated this person
    $check_existing = $conn->prepare("SELECT rating_id, rating, comment FROM user_ratings WHERE rater_user_id = ? AND rated_user_id = ?");
    $check_existing->bind_param("ii", $rater_user_id, $rated_user_id);
    $check_existing->execute();
    $existing_result = $check_existing->get_result();
    
    if ($existing_result->num_rows > 0) {
        // Update existing rating
        $existing_rating = $existing_result->fetch_assoc();
        $check_existing->close();
        
        $update_stmt = $conn->prepare("UPDATE user_ratings SET rating = ?, comment = ?, updated_at = NOW() WHERE rater_user_id = ? AND rated_user_id = ?");
        $update_stmt->bind_param("isii", $rating, $comment, $rater_user_id, $rated_user_id);
        
        if ($update_stmt->execute()) {
            $_SESSION['success_message'] = 'Your review has been updated successfully!';
        } else {
            throw new Exception('Failed to update rating: ' . $update_stmt->error);
        }
        $update_stmt->close();
        
    } else {
        // Insert new rating
        $check_existing->close();
        
        $insert_stmt = $conn->prepare("INSERT INTO user_ratings (rater_user_id, rated_user_id, rating, comment) VALUES (?, ?, ?, ?)");
        $insert_stmt->bind_param("iiis", $rater_user_id, $rated_user_id, $rating, $comment);
        
        if ($insert_stmt->execute()) {
            $_SESSION['success_message'] = 'Your review has been submitted successfully!';
        } else {
            throw new Exception('Failed to insert rating: ' . $insert_stmt->error);
        }
        $insert_stmt->close();
    }
    
    // Update the user's average rating in the users table (if triggers are not working)
    $update_avg = $conn->prepare("
        UPDATE users 
        SET 
            average_rating = (SELECT AVG(rating) FROM user_ratings WHERE rated_user_id = ?),
            total_ratings = (SELECT COUNT(*) FROM user_ratings WHERE rated_user_id = ?)
        WHERE user_id = ?
    ");
    $update_avg->bind_param("iii", $rated_user_id, $rated_user_id, $rated_user_id);
    $update_avg->execute();
    $update_avg->close();
    
} catch (Exception $e) {
    error_log("Rating submission error: " . $e->getMessage());
    $_SESSION['error_message'] = 'An error occurred while submitting your review. Please try again.';
}

// Redirect back to the user's profile
header("Location: ../html/profile.php?user_id=" . $rated_user_id);
exit();
?>