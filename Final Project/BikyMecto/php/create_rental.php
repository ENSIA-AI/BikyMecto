<?php
session_start();
require __DIR__ . "/db.php";

// ✅ CHECK AUTHENTICATION - Use session user_id instead of hardcoded value
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || !isset($_SESSION['user_id'])) {
  http_response_code(401);
  die("Unauthorized. Please log in first.");
}

$user_id = intval($_SESSION['user_id']);

// Read posted fields
$bike_id        = intval($_POST["bike_id"] ?? 0);
$hours          = intval($_POST["hours"] ?? 0);
$start_pos      = trim($_POST["starting_point"] ?? "");
$end_pos        = trim($_POST["destination"] ?? "");
$payment_method = $_POST["payment_method"] ?? "online";

// From map
$distance_km    = floatval($_POST["distance_km"] ?? 0);
$duration_min   = floatval($_POST["duration_min"] ?? 0);

// Basic validation
if ($bike_id <= 0 || $hours < 1 || $start_pos === "" || $end_pos === "") {
  http_response_code(400);
  die("Missing data. Make sure: bike, hours, start, destination are filled.");
}

// ✅ Check if bike is available (not already rented)
$stmtCheck = $conn->prepare("SELECT bike_id, status_bike, current_user_id FROM bikes WHERE bike_id = ?");
$stmtCheck->bind_param("i", $bike_id);
$stmtCheck->execute();
$resCheck = $stmtCheck->get_result();

if (!$rowCheck = $resCheck->fetch_assoc()) {
  http_response_code(400);
  die("Invalid bike selected.");
}

// ✅ Verify bike is not already rented
if ($rowCheck['current_user_id'] != null && $rowCheck['current_user_id'] != 0) {
  http_response_code(400);
  die("This bike is already rented. Please choose another bike.");
}

if ($rowCheck['status_bike'] == 'maintenance') {
  http_response_code(400);
  die("This bike is under maintenance. Please choose another bike.");
}

// ✅ Fetch the real rate from bikes table
$stmtRate = $conn->prepare("SELECT price_per_hour FROM bikes WHERE bike_id = ?");
$stmtRate->bind_param("i", $bike_id);
$stmtRate->execute();
$resRate = $stmtRate->get_result();

if ($row = $resRate->fetch_assoc()) {
  $rate = floatval($row["price_per_hour"]);
} else {
  http_response_code(400);
  die("Unable to fetch bike price.");
}

// Total cost
$service_fee = 2.00;
$amount_paid = ($hours * $rate) + $service_fee;

// Times
$rental_start = date("Y-m-d H:i:s");
$rental_end   = date("Y-m-d H:i:s", time() + $hours * 3600);

// Insert into rentals
$status = "Booked";

$stmt = $conn->prepare("
  INSERT INTO rentals
  (user_id, status_rental, bike_id,
   rental_start_TIME, rental_end_TIME,
   distance,
   rental_start_position, rental_end_position,
   payment_method, amount_paid)
  VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
");

$stmt->bind_param(
  "isissdsssd",
  $user_id,
  $status,
  $bike_id,
  $rental_start,
  $rental_end,
  $distance_km,
  $start_pos,
  $end_pos,
  $payment_method,
  $amount_paid
);

if ($stmt->execute()) {
  // ✅ Update bike status - mark as rented
  $updateStmt = $conn->prepare("UPDATE bikes SET current_user_id = ?, status_bike = 'rented' WHERE bike_id = ?");
  $updateStmt->bind_param("ii", $user_id, $bike_id);
  $updateStmt->execute();
  
  // ✅ redirect back to services with success message
  header("Location: ../html/services.html?rent=success");
  exit;
} else {
  http_response_code(500);
  echo "❌ Insert failed: " . $stmt->error;
}