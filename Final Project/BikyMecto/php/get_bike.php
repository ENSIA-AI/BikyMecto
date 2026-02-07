<?php
header("Content-Type: application/json; charset=utf-8");
session_start();
require __DIR__ . "/db.php";

$bike_id = intval($_GET["bike_id"] ?? 0);
if ($bike_id <= 0) {
  http_response_code(400);
  echo json_encode(["error" => "Invalid bike_id"]);
  exit;
}

$stmt = $conn->prepare("
  SELECT bike_id, bike_type, status_bike, photo, price_per_hour, description
  FROM bikes
  WHERE bike_id = ?
  LIMIT 1
");
$stmt->bind_param("i", $bike_id);
$stmt->execute();
$res = $stmt->get_result();

if (!($bike = $res->fetch_assoc())) {
  http_response_code(404);
  echo json_encode(["error" => "Bike not found"]);
  exit;
}

// availability check: is there an active rental right now?
$user_id = intval($_SESSION["user_id"] ?? 0);

$stmt2 = $conn->prepare("
  SELECT user_id, rental_start_TIME, rental_end_TIME
  FROM rentals
  WHERE bike_id = ?
    AND status_rental IN ('Booked','Active')
    AND NOW() < rental_end_TIME
  ORDER BY rental_end_TIME DESC
  LIMIT 1
");
$stmt2->bind_param("i", $bike_id);
$stmt2->execute();
$res2 = $stmt2->get_result();

$bike["availability"] = "available";
if ($r = $res2->fetch_assoc()) {
  if ($user_id > 0 && intval($r["user_id"]) === $user_id) {
    $bike["availability"] = "rented_to_you";
  } else {
    $bike["availability"] = "unavailable";
  }
  $bike["rental_end_TIME"] = $r["rental_end_TIME"];
}

echo json_encode($bike, JSON_UNESCAPED_UNICODE);
