// mark-notification-read.php
<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit();
}

include "db.php";

$user_id = $_SESSION['user_id'];

try {
    // Check if marking all as read
    if (isset($_POST['mark_all']) && $_POST['mark_all'] === 'true') {
        $sql = "UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $stmt->close();
        
        echo json_encode(['success' => true, 'message' => 'All notifications marked as read']);
        
    // Check if marking specific notifications
    } elseif (isset($_POST['notification_ids'])) {
        $ids = json_decode($_POST['notification_ids'], true);
        
        if (is_array($ids) && count($ids) > 0) {
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $sql = "UPDATE notifications SET is_read = 1 WHERE notification_id IN ($placeholders) AND user_id = ?";
            
            $stmt = $conn->prepare($sql);
            $types = str_repeat('i', count($ids)) . 'i';
            $params = array_merge($ids, [$user_id]);
            $stmt->bind_param($types, ...$params);
            $stmt->execute();
            $stmt->close();
            
            echo json_encode(['success' => true, 'message' => 'Notifications marked as read']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Invalid notification IDs']);
        }
        
    // Check if marking single notification
    } elseif (isset($_POST['notification_id'])) {
        $notification_id = intval($_POST['notification_id']);
        
        $sql = "UPDATE notifications SET is_read = 1 WHERE notification_id = ? AND user_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ii", $notification_id, $user_id);
        $stmt->execute();
        $stmt->close();
        
        echo json_encode(['success' => true, 'message' => 'Notification marked as read']);
        
    } else {
        echo json_encode(['success' => false, 'message' => 'No notification specified']);
    }
    
    $conn->close();
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>