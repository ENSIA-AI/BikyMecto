<?php
// get_my_rental.php  —  place in your /php/ folder
// Returns the logged-in user's current active rental (joined with bikes for bike_type)

session_start();
header("Content-Type: application/json; charset=utf-8");

if (!isset($_SESSION['user_id'])) {
    // not logged in — just return null, no error (banner simply won't show)
    echo json_encode(["rental" => null]);
    exit;
}

require __DIR__ . "/db.php";

$user_id = intval($_SESSION['user_id']);

try {
    $stmt = $conn->prepare("
    SELECT
        r.rental_id,
        r.bike_id,
        r.status_rental,
        r.rental_start_TIME,
        r.rental_end_TIME,
        r.rental_start_position,
        r.rental_end_position,
        r.amount_paid,
        b.bike_type,
        b.photo
    FROM rentals r
    JOIN bikes b ON r.bike_id = b.bike_id
    WHERE r.user_id = ?
      AND r.status_rental = 'Booked'
    ORDER BY r.rental_start_TIME DESC
    LIMIT 1
");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();

    $rental = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    echo json_encode(["rental" => $rental ?: null]);

} catch (Exception $e) {
    echo json_encode(["error" => $e->getMessage()]);
}
?>