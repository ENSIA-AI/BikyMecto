// handle-request.php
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
    // Get notification details to find the related trip request
    $get_notif = "SELECT n.*, n.related_id as request_id
                  FROM notifications n
                  WHERE n.notification_id = ? AND n.user_id = ? AND n.type = 'request'";
    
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
    $request_id = $notification['request_id'];
    $stmt->close();

    // Get the actual trip request details
    $get_request = "SELECT tr.*, t.title, t.creator_id, t.available_spots, t.trip_id, 
                           u.phone as creator_phone, u.fullname as creator_name,
                           req_user.fullname as requester_name, req_user.user_id as requester_id
                    FROM trip_requests tr
                    JOIN trips t ON tr.trip_id = t.trip_id
                    JOIN users u ON t.creator_id = u.user_id
                    JOIN users req_user ON tr.user_id = req_user.user_id
                    WHERE tr.request_id = ? AND t.creator_id = ?";
    
    $stmt = $conn->prepare($get_request);
    $stmt->bind_param("ii", $request_id, $creator_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        $_SESSION['error_message'] = "Request not found or unauthorized";
        header("Location: ../html/notifications.php");
        exit();
    }
    
    $request = $result->fetch_assoc();
    $stmt->close();
    
    if ($action === 'accept') {
        // Check if spots available
        if ($request['available_spots'] <= 0) {
            $_SESSION['error_message'] = "No spots available for this trip";
            header("Location: ../html/notifications.php");
            exit();
        }
        
        // Add to trip_participants
        $add_participant = "INSERT INTO trip_participants (trip_id, user_id, joined_at) 
                           VALUES (?, ?, NOW())";
        $stmt = $conn->prepare($add_participant);
        $stmt->bind_param("ii", $request['trip_id'], $request['requester_id']);
        $stmt->execute();
        $stmt->close();
        
        // Delete the trip request
        $delete_request = "DELETE FROM trip_requests WHERE request_id = ?";
        $stmt = $conn->prepare($delete_request);
        $stmt->bind_param("i", $request_id);
        $stmt->execute();
        $stmt->close();
        
        // Decrease available spots
        $update_spots = "UPDATE trips SET available_spots = available_spots - 1 WHERE trip_id = ?";
        $stmt = $conn->prepare($update_spots);
        $stmt->bind_param("i", $request['trip_id']);
        $stmt->execute();
        $stmt->close();
        
        // Mark the original request notification as read and delete it
        $delete_notif = "DELETE FROM notifications WHERE notification_id = ?";
        $stmt = $conn->prepare($delete_notif);
        $stmt->bind_param("i", $notification_id);
        $stmt->execute();
        $stmt->close();
        
        // Format creator phone for display
        $creator_phone_formatted = $request['creator_phone'];
        if (strlen($creator_phone_formatted) == 10) {
            $creator_phone_formatted = substr($creator_phone_formatted, 0, 2) . ' ' . 
                                      substr($creator_phone_formatted, 2, 2) . ' ' . 
                                      substr($creator_phone_formatted, 4, 2) . ' ' . 
                                      substr($creator_phone_formatted, 6, 2) . ' ' . 
                                      substr($creator_phone_formatted, 8, 2);
        }
        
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
            $creator_id,               // sender (this links to creator's phone)
            $notif_title, 
            $notif_message, 
            $notif_link, 
            $request['trip_id']
        );
        $notif_stmt->execute();
        $notif_stmt->close();
        
        $_SESSION['success_message'] = "Request accepted! The requester has been notified and can now see your contact information.";
        
    } else if ($action === 'delete') {
        // Simply delete the trip request
        $delete_request = "DELETE FROM trip_requests WHERE request_id = ?";
        $stmt = $conn->prepare($delete_request);
        $stmt->bind_param("i", $request_id);
        $stmt->execute();
        $stmt->close();
        
        // Delete the notification
        $delete_notif = "DELETE FROM notifications WHERE notification_id = ?";
        $stmt = $conn->prepare($delete_notif);
        $stmt->bind_param("i", $notification_id);
        $stmt->execute();
        $stmt->close();
        
        // Optionally send a rejection notification to the requester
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
        $notif_stmt->execute();
        $notif_stmt->close();
        
        $_SESSION['success_message'] = "Request deleted successfully.";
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