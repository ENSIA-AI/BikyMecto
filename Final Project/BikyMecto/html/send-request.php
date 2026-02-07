<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: find-ride.php");
    exit();
}

include "../php/db.php";
include "../php/check_bike_rental.php";

$trip_id = intval($_POST['trip_id']);
$user_id = $_SESSION['user_id'];
$message = isset($_POST['message']) ? trim($_POST['message']) : '';

// CHECK: User must have an active bike rental to request a trip
$has_rental = hasActiveBikeRental($conn, $user_id);
if (!$has_rental) {
    $_SESSION['error_message'] = '❌ You must rent a bike before requesting to join a trip! Please rent a bike from our services first.';
    header('Location: find-ride.php');
    exit();
}

try {
    // ===================================================================
    // CHECK #1: Get trip details - Does the trip exist?
    // ===================================================================
    $trip_sql = "SELECT t.*, u.fullname as creator_name 
                 FROM trips t
                 JOIN users u ON t.creator_id = u.user_id
                 WHERE t.trip_id = ?";
    $trip_stmt = $conn->prepare($trip_sql);
    
    if (!$trip_stmt) {
        die("Error preparing trip query: " . $conn->error);
    }
    
    $trip_stmt->bind_param("i", $trip_id);
    $trip_stmt->execute();
    $trip_result = $trip_stmt->get_result();
    
    if ($trip_result->num_rows === 0) {
        $_SESSION['error_message'] = "❌ Trip not found or has been deleted.";
        header("Location: find-ride.php");
        exit();
    }
    
    $trip = $trip_result->fetch_assoc();
    $trip_stmt->close();
    
    // ===================================================================
    // CHECK #2: PREVENT SELF-REQUEST - Is this your own trip?
    // ===================================================================
    if ($trip['creator_id'] == $user_id) {
        $_SESSION['error_message'] = "❌ You cannot request to join your own trip!";
        header("Location: find-ride.php");
        exit();
    }
    
    // ===================================================================
    // CHECK #3: PREVENT DUPLICATE REQUESTS - Already requested?
    // ===================================================================
    $check_existing = "SELECT request_id, status FROM trip_requests WHERE trip_id = ? AND user_id = ?";
    $check_stmt = $conn->prepare($check_existing);
    
    if (!$check_stmt) {
        die("Error preparing check query: " . $conn->error);
    }
    
    $check_stmt->bind_param("ii", $trip_id, $user_id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    
    if ($check_result->num_rows > 0) {
        $existing_request = $check_result->fetch_assoc();
        $status = $existing_request['status'];
        
        // Customize error message based on request status
        switch($status) {
            case 'pending':
                $_SESSION['error_message'] = "⏳ You have already requested to join this trip! Your request is pending approval from the trip creator.";
                break;
            case 'accepted':
                $_SESSION['error_message'] = "✅ Your request for this trip has already been accepted! Check your notifications.";
                break;
            case 'rejected':
                $_SESSION['error_message'] = "❌ Your previous request for this trip was rejected. Please contact the trip creator if you have questions.";
                break;
            default:
                $_SESSION['error_message'] = "⚠️ You have already sent a request for this trip.";
        }
        
        $check_stmt->close();
        header("Location: find-ride.php");
        exit();
    }
    $check_stmt->close();
    
    // ===================================================================
    // CHECK #4: PREVENT DUPLICATE - Already a participant?
    // ===================================================================
    $check_participant = "SELECT * FROM trip_participants WHERE trip_id = ? AND user_id = ?";
    $check_part_stmt = $conn->prepare($check_participant);
    
    if (!$check_part_stmt) {
        die("Error preparing participant check: " . $conn->error);
    }
    
    $check_part_stmt->bind_param("ii", $trip_id, $user_id);
    $check_part_stmt->execute();
    $part_result = $check_part_stmt->get_result();
    
    if ($part_result->num_rows > 0) {
        $_SESSION['error_message'] = "✅ You are already a participant in this trip!";
        $check_part_stmt->close();
        header("Location: find-ride.php");
        exit();
    }
    $check_part_stmt->close();
    
    // ===================================================================
    // CHECK #5: Trip availability - Are there spots available?
    // ===================================================================
    if ($trip['available_spots'] <= 0) {
        $_SESSION['error_message'] = "😔 Sorry, this trip is already full. No spots available.";
        header("Location: find-ride.php");
        exit();
    }
    
    // ===================================================================
    // CHECK #6: Trip timing - Is the trip still in the future?
    // ===================================================================
    $trip_start = strtotime($trip['trip_date_time']);
    $current_time = time();
    
    if ($trip_start <= $current_time) {
        $_SESSION['error_message'] = "⏰ Sorry, this trip has already started or passed. You cannot join trips that have already begun.";
        header("Location: find-ride.php");
        exit();
    }
    
    // Get requester name
    $user_sql = "SELECT fullname FROM users WHERE user_id = ?";
    $user_stmt = $conn->prepare($user_sql);
    
    if (!$user_stmt) {
        die("Error preparing user query: " . $conn->error);
    }
    
    $user_stmt->bind_param("i", $user_id);
    $user_stmt->execute();
    $user_result = $user_stmt->get_result();
    $user_data = $user_result->fetch_assoc();
    $user_stmt->close();
    
    // ===================================================================
    // ALL CHECKS PASSED - Now create the trip request
    // ===================================================================
    $insert_sql = "INSERT INTO trip_requests (trip_id, user_id, message, status, created_at, updated_at) 
                   VALUES (?, ?, ?, 'pending', NOW(), NOW())";
    $insert_stmt = $conn->prepare($insert_sql);
    
    if (!$insert_stmt) {
        die("Error preparing insert query: " . $conn->error);
    }
    
    $insert_stmt->bind_param("iis", $trip_id, $user_id, $message);
    
    if (!$insert_stmt->execute()) {
        die("Error executing insert: " . $insert_stmt->error);
    }
    
    $insert_stmt->close();
    
    // ===================================================================
    // CREATE NOTIFICATION FOR TRIP CREATOR
    // ===================================================================
    
    $notif_title = "New Trip Request";
    
    // Include the user's message if they wrote one
    if (!empty($message)) {
        $notif_message = $user_data['fullname'] . " wants to join your trip '" . $trip['title'] . "'. Message: \"" . $message . "\"";
    } else {
        $notif_message = $user_data['fullname'] . " wants to join your trip '" . $trip['title'] . "'";
    }
    
    $notif_type = "request";
    $notif_link = "notifications.php";
    
    $notif_sql = "INSERT INTO notifications 
                  (user_id, sender_id, type, title, message, link, related_id, status, is_read, created_at) 
                  VALUES (?, ?, ?, ?, ?, ?, ?, 'pending', 0, NOW())";
    
    $notif_stmt = $conn->prepare($notif_sql);
    
    if (!$notif_stmt) {
        error_log("Notification insert preparation failed: " . $conn->error);
        $_SESSION['warning_message'] = "Request sent but notification failed.";
    } else {
        $notif_stmt->bind_param(
            "iissssi",
            $trip['creator_id'],  // user_id: trip creator receives notification
            $user_id,             // sender_id: current user sends request
            $notif_type,          // type: 'request'
            $notif_title,         // title
            $notif_message,       // message
            $notif_link,          // link
            $trip_id              // related_id: the trip_id
        );
        
        if (!$notif_stmt->execute()) {
            error_log("Notification insert execution failed: " . $notif_stmt->error);
            $_SESSION['warning_message'] = "Request sent but notification failed.";
        }
        
        $notif_stmt->close();
    }
    
    $_SESSION['success_message'] = "✅ Request sent successfully! Wait for the trip creator to respond.";
    $conn->close();
    header("Location: find-ride.php");
    exit();
    
} catch (Exception $e) {
    $_SESSION['error_message'] = "❌ Error: " . $e->getMessage();
    error_log("Exception in send-request.php: " . $e->getMessage());
    header("Location: find-ride.php");
    exit();
}
?>