<?php
// check_bike_rental.php
// Function to check if user has an active bike rental

function hasActiveBikeRental($conn, $user_id) {
    try {
        $stmt = $conn->prepare("
    SELECT rental_id 
    FROM rentals 
    WHERE user_id = ? 
      AND status_rental = 'Booked'
    LIMIT 1
");
        
        if (!$stmt) {
            error_log("Error preparing rental check query: " . $conn->error);
            return false;
        }
        
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $hasRental = $result->num_rows > 0;
        $stmt->close();
        
        return $hasRental;
        
    } catch (Exception $e) {
        error_log("Exception in hasActiveBikeRental: " . $e->getMessage());
        return false;
    }
}
?>