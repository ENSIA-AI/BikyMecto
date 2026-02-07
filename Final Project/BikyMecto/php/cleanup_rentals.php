<?php
// cleanup_rentals.php - Auto-complete expired rentals
require __DIR__ . "/db.php";

$now = date('Y-m-d H:i:s');

// Start transaction
$conn->begin_transaction();

try {
  // Find expired rentals
  $stmt = $conn->prepare("
  SELECT rental_id, bike_id, user_id
  FROM rentals 
  WHERE status_rental = 'Booked' 
  AND rental_end_TIME <= ?
");
  
  $stmt->bind_param("s", $now);
  $stmt->execute();
  $result = $stmt->get_result();
  
  $count = 0;
  while ($row = $result->fetch_assoc()) {
    // Mark rental as completed
   $updateRental = $conn->prepare("
  UPDATE rentals 
  SET status_rental = 'completed' 
  WHERE rental_id = ?
");
    $updateRental->bind_param("i", $row['rental_id']);
    $updateRental->execute();
    
    // Free up the bike
    $updateBike = $conn->prepare("
      UPDATE bikes 
      SET current_user_id = NULL,
          status_bike = 'available'
      WHERE bike_id = ?
    ");
    $updateBike->bind_param("i", $row['bike_id']);
    $updateBike->execute();
    
    $count++;
  }
  
  $conn->commit();
  
  echo json_encode([
    "success" => true,
    "cleaned" => $count,
    "message" => "Cleaned up {$count} expired rentals"
  ]);
  
} catch (Exception $e) {
  $conn->rollback();
  echo json_encode(["error" => $e->getMessage()]);
}
?>
