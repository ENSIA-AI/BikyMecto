<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../html/notifications.php");
    exit();
}

include "db.php";

$notification_id = intval($_POST['notification_id']);
$action = $_POST['action']; // 'accept' or 'delete'
$creator_id = $_SESSION['user_id'];

try {
    // Get notification details - related_id contains the TRIP_ID, not request_id
    $get_notif = "SELECT n.* 
                  FROM notifications n
                  WHERE n.notification_id = ? AND n.user_id = ?";
    
    $stmt = $conn->prepare($get_notif);
    $stmt->bind_param("ii", $notification_id, $creator_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        $_SESSION['error_message'] = "Notification not found or unauthorized";
        header("Location: ../html/notifications.php");
        exit();
    }
    
    $notification = $result->fetch_assoc();
    $trip_id = $notification['related_id']; // This is the trip_id, not request_id
    $requester_id = $notification['sender_id']; // The person who sent the request
    
    // Check if this is actually a pending request
    if ($notification['status'] != 'pending') {
        $_SESSION['error_message'] = "This request has already been processed";
        header("Location: ../html/notifications.php");
        exit();
    }
    
    $stmt->close();

    // Get the actual trip request details using trip_id and sender_id (requester)
    $get_request = "SELECT tr.*, t.title, t.creator_id, t.available_spots, t.trip_id,
                           u.phone as creator_phone, u.fullname as creator_name,
                           req_user.fullname as requester_name, req_user.user_id as requester_id
                    FROM trip_requests tr
                    JOIN trips t ON tr.trip_id = t.trip_id
                    JOIN users u ON t.creator_id = u.user_id
                    JOIN users req_user ON tr.user_id = req_user.user_id
                    WHERE tr.trip_id = ? AND tr.user_id = ? AND t.creator_id = ?";
    
    $stmt = $conn->prepare($get_request);
    
    if ($stmt === false) {
        $_SESSION['error_message'] = "Database error: " . $conn->error;
        header("Location: ../html/notifications.php");
        exit();
    }
    
    $stmt->bind_param("iii", $trip_id, $requester_id, $creator_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        $_SESSION['error_message'] = "Request not found or unauthorized";
        header("Location: ../html/notifications.php");
        exit();
    }
    
    $request = $result->fetch_assoc();
    $request_id = $request['request_id']; // Now we have the actual request_id
    $stmt->close();
    
    if ($action === 'accept') {
        // Start transaction
        $conn->begin_transaction();
        
        try {
            // Check if spots available
            if ($request['available_spots'] <= 0) {
                throw new Exception("No spots available for this trip");
            }
            
            // Check if user is already a participant
            $check_participant = "SELECT * FROM trip_participants WHERE trip_id = ? AND user_id = ?";
            $stmt = $conn->prepare($check_participant);
            $stmt->bind_param("ii", $request['trip_id'], $request['requester_id']);
            $stmt->execute();
            $check_result = $stmt->get_result();
            
            if ($check_result->num_rows > 0) {
                throw new Exception("User is already a participant in this trip");
            }
            $stmt->close();
            
            // Add to trip_participants
            $add_participant = "INSERT INTO trip_participants (trip_id, user_id, joined_at) 
                               VALUES (?, ?, NOW())";
            $stmt = $conn->prepare($add_participant);
            $stmt->bind_param("ii", $request['trip_id'], $request['requester_id']);
            
            if (!$stmt->execute()) {
                throw new Exception("Failed to add participant: " . $stmt->error);
            }
            $stmt->close();
            
            // DELETE the trip request (as you requested)
            $delete_request = "DELETE FROM trip_requests WHERE request_id = ?";
            $stmt = $conn->prepare($delete_request);
            $stmt->bind_param("i", $request_id);
            
            if (!$stmt->execute()) {
                throw new Exception("Failed to delete request: " . $stmt->error);
            }
            $stmt->close();
            
            // Decrease available spots
            $update_spots = "UPDATE trips SET available_spots = available_spots - 1 WHERE trip_id = ? AND available_spots > 0";
            $stmt = $conn->prepare($update_spots);
            $stmt->bind_param("i", $request['trip_id']);
            
            if (!$stmt->execute()) {
                throw new Exception("Failed to update available spots: " . $stmt->error);
            }
            
            $affected_rows = $stmt->affected_rows;
            $stmt->close();
            
            if ($affected_rows === 0) {
                throw new Exception("Could not decrease spots - no spots available");
            }
            
            // Update the creator's notification to show as 'accepted'
            $new_title = "Request Accepted ✓";
            $new_message = "You accepted " . $request['requester_name'] . "'s request to join '" . $request['title'] . "'.";
            
            $update_notif = "UPDATE notifications 
                            SET status = 'accepted', 
                                is_read = 1,
                                title = ?,
                                message = ?,
                                type = 'accepted'
                            WHERE notification_id = ?";
            $stmt = $conn->prepare($update_notif);
            $stmt->bind_param("ssi", $new_title, $new_message, $notification_id);
            
            if (!$stmt->execute()) {
                throw new Exception("Failed to update notification: " . $stmt->error);
            }
            $stmt->close();
            
            // Send notification to requester with creator's contact info
            $notif_title = "Request Accepted! 🎉";
            $notif_message = "Great news! " . $request['creator_name'] . " has accepted your request to join '" . $request['title'] . "'. You can now contact them to coordinate the trip.";
            $notif_link = "notifications.php";
            
            $notif_sql = "INSERT INTO notifications 
                          (user_id, sender_id, type, title, message, link, related_id, status, is_read, created_at) 
                          VALUES (?, ?, 'accepted', ?, ?, ?, ?, 'accepted', 0, NOW())";
            
            $notif_stmt = $conn->prepare($notif_sql);
            $notif_stmt->bind_param("iisssi", 
                $request['requester_id'],  // receiver
                $creator_id,               // sender (creator's info will be available)
                $notif_title, 
                $notif_message, 
                $notif_link, 
                $request['trip_id']
            );
            
            if (!$notif_stmt->execute()) {
                throw new Exception("Failed to send notification: " . $notif_stmt->error);
            }
            $notif_stmt->close();
            
            // Commit transaction
            $conn->commit();
            
            $_SESSION['success_message'] = "Request accepted! " . $request['requester_name'] . " has been added to your trip.";
            
        } catch (Exception $e) {
            // Rollback on error
            $conn->rollback();
            throw $e;
        }
        
    } else if ($action === 'delete') {
        // Start transaction
        $conn->begin_transaction();
        
        try {
            // Delete the trip request
            $delete_request = "DELETE FROM trip_requests WHERE request_id = ?";
            $stmt = $conn->prepare($delete_request);
            $stmt->bind_param("i", $request_id);
            
            if (!$stmt->execute()) {
                throw new Exception("Failed to delete request: " . $stmt->error);
            }
            $stmt->close();
            
            // Update the creator's notification to show as 'rejected'
            $new_title = "Request Rejected ✗";
            $new_message = "You rejected " . $request['requester_name'] . "'s request to join '" . $request['title'] . "'.";
            
            $update_notif = "UPDATE notifications 
                            SET status = 'rejected', 
                                is_read = 1,
                                title = ?,
                                message = ?,
                                type = 'rejected'
                            WHERE notification_id = ?";
            $stmt = $conn->prepare($update_notif);
            $stmt->bind_param("ssi", $new_title, $new_message, $notification_id);
            
            if (!$stmt->execute()) {
                throw new Exception("Failed to update notification: " . $stmt->error);
            }
            $stmt->close();
            
            // Send a rejection notification to the requester
            $notif_title = "Request Not Accepted";
            $notif_message = "Unfortunately, " . $request['creator_name'] . " couldn't accept your request for '" . $request['title'] . "'. Don't worry, there are many other trips available!";
            $notif_link = "find-ride.php";
            
            $notif_sql = "INSERT INTO notifications 
                          (user_id, sender_id, type, title, message, link, related_id, status, is_read, created_at) 
                          VALUES (?, ?, 'rejected', ?, ?, ?, ?, 'rejected', 0, NOW())";
            
            $notif_stmt = $conn->prepare($notif_sql);
            $notif_stmt->bind_param("iisssi", 
                $request['requester_id'],  // receiver
                $creator_id,               // sender
                $notif_title, 
                $notif_message, 
                $notif_link, 
                $request['trip_id']
            );
            
            if (!$notif_stmt->execute()) {
                throw new Exception("Failed to send notification: " . $notif_stmt->error);
            }
            $notif_stmt->close();
            
            // Commit transaction
            $conn->commit();
            
            $_SESSION['success_message'] = "Request rejected successfully.";
            
        } catch (Exception $e) {
            // Rollback on error
            $conn->rollback();
            throw $e;
        }
    }
    
    $conn->close();
    header("Location: ../html/notifications.php");
    exit();
    
} catch (Exception $e) {
    $_SESSION['error_message'] = "Error: " . $e->getMessage();
    header("Location: ../html/notifications.php");
    exit();
}
?>