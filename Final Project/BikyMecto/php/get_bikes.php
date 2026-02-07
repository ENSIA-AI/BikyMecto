<?php
header("Content-Type: application/json; charset=utf-8");
session_start();
require __DIR__ . "/db.php";

$user_id = intval($_SESSION["user_id"] ?? 0);

/*
  - Return all bikes
  - Detect if there is an ACTIVE rental (now between start & end)
  - Mark availability:
      available
      rented_to_you
      unavailable
*/

$sql = "
  SELECT
    b.bike_id,
    b.bike_type,
    b.status_bike,
    b.photo,
    b.price_per_hour,
    b.current_user_id,
    b.description,

    ar.user_id AS rented_by,
    ar.rental_id AS active_rental_id,
    ar.rental_start_TIME AS rented_from,
    ar.rental_end_TIME AS rented_until,

    CASE
      WHEN ar.rental_id IS NULL THEN 'available'
      WHEN ? > 0 AND ar.user_id = ? THEN 'rented_to_you'
      ELSE 'unavailable'
    END AS availability

  FROM bikes b

  LEFT JOIN (
    SELECT r1.*
    FROM rentals r1
    INNER JOIN (
      SELECT bike_id, MAX(rental_end_TIME) AS max_end
      FROM rentals
      WHERE status_rental IN ('Booked','Active')
        AND NOW() >= rental_start_TIME
        AND NOW() < rental_end_TIME
      GROUP BY bike_id
    ) x
      ON x.bike_id = r1.bike_id
     AND x.max_end = r1.rental_end_TIME
    WHERE r1.status_rental IN ('Booked','Active')
      AND NOW() >= r1.rental_start_TIME
      AND NOW() < r1.rental_end_TIME
  ) ar ON ar.bike_id = b.bike_id

  ORDER BY b.bike_id ASC
";

$stmt = $conn->prepare($sql);
if (!$stmt) {
  http_response_code(500);
  echo json_encode([
    "error" => "Prepare failed",
    "details" => $conn->error
  ]);
  exit;
}

$stmt->bind_param("ii", $user_id, $user_id);
$stmt->execute();
$res = $stmt->get_result();

$bikes = [];
while ($row = $res->fetch_assoc()) {
  $bikes[] = $row;
}

echo json_encode($bikes, JSON_UNESCAPED_UNICODE);
?>
