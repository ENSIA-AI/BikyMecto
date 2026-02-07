<?php
session_start();
include "../php/db.php";
include "../php/check_bike_rental.php";

// Check if user has an active bike rental (only check if logged in)
$has_rental = false;
$is_logged_in = isset($_SESSION['user_id']) && isset($_SESSION['username']);
if ($is_logged_in) {
    $has_rental = hasActiveBikeRental($conn, $_SESSION['user_id']);
}

// AUTOMATIC CLEANUP: Archive past trips when page loads
try {
    // Create trip_history table if it doesn't exist
    $create_history_table = "CREATE TABLE IF NOT EXISTS trip_history (
        trip_id INT PRIMARY KEY,
        creator_id INT NOT NULL,
        title VARCHAR(255) NOT NULL,
        starting_point VARCHAR(255) NOT NULL,
        destination VARCHAR(255) NOT NULL,
        trip_date_time DATETIME NOT NULL,
        duration_minutes INT NOT NULL,
        available_spots INT DEFAULT 0,
        `condition` TEXT,
        rating DECIMAL(2,1) DEFAULT 5.0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        archived_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_creator (creator_id),
        INDEX idx_trip_date (trip_date_time)
    )";
    $conn->query($create_history_table);
    
    // Find and archive past trips
    $conn->begin_transaction();
    
    $archive_sql = "INSERT INTO trip_history 
                    (trip_id, creator_id, title, starting_point, destination, 
                     trip_date_time, duration_minutes, available_spots, `condition`, rating, created_at)
                    SELECT trip_id, creator_id, title, starting_point, destination, 
                           trip_date_time, duration_minutes, available_spots, `condition`, rating, created_at
                    FROM trips 
                    WHERE TIMESTAMPADD(MINUTE, duration_minutes, trip_date_time) < NOW()";
    
    $conn->query($archive_sql);
    
    $delete_requests_sql = "DELETE FROM join_requests 
                           WHERE trip_id IN (
                               SELECT trip_id FROM trips 
                               WHERE TIMESTAMPADD(MINUTE, duration_minutes, trip_date_time) < NOW()
                           )";
    $conn->query($delete_requests_sql);
    
    $delete_trips_sql = "DELETE FROM trips 
                        WHERE TIMESTAMPADD(MINUTE, duration_minutes, trip_date_time) < NOW()";
    $conn->query($delete_trips_sql);
    
    $conn->commit();
    
} catch (Exception $e) {
    $conn->rollback();
    error_log("Failed to archive past trips: " . $e->getMessage());
}

// Check for success message
$success_message = '';
if (isset($_SESSION['success_message'])) {
    $success_message = $_SESSION['success_message'];
    unset($_SESSION['success_message']);
}

// Check for error message
$error_message = '';
if (isset($_SESSION['error_message'])) {
    $error_message = $_SESSION['error_message'];
    unset($_SESSION['error_message']);
}

// Check for warning message
$warning_message = '';
if (isset($_SESSION['warning_message'])) {
    $warning_message = $_SESSION['warning_message'];
    unset($_SESSION['warning_message']);
}

// Check if user_ratings table exists
$ratings_table_exists = false;
$check_ratings_table = $conn->query("SHOW TABLES LIKE 'user_ratings'");
if ($check_ratings_table && $check_ratings_table->num_rows > 0) {
    $ratings_table_exists = true;
}

// Fetch all FUTURE trips with creator information AND their ratings
if ($ratings_table_exists) {
    // If ratings table exists, fetch actual ratings
    $sql = "SELECT t.*, 
            u.fullname as creator_name, 
            u.age as creator_age, 
            u.phone as creator_phone, 
            u.profile_image as creator_profile_image,
            COALESCE(AVG(r.rating), 5.0) as avg_rating,
            COUNT(r.rating_id) as total_ratings,
            TIMESTAMPADD(MINUTE, t.duration_minutes, t.trip_date_time) as end_time,
            CASE 
                WHEN t.trip_date_time > NOW() THEN 'upcoming'
                WHEN t.trip_date_time <= NOW() AND TIMESTAMPADD(MINUTE, t.duration_minutes, t.trip_date_time) >= NOW() THEN 'ongoing'
                ELSE 'past'
            END as trip_status
            FROM trips t 
            LEFT JOIN users u ON t.creator_id = u.user_id
            LEFT JOIN user_ratings r ON u.user_id = r.rated_user_id
            WHERE TIMESTAMPADD(MINUTE, t.duration_minutes, t.trip_date_time) >= NOW()
            AND t.available_spots > 0
            GROUP BY t.trip_id
            ORDER BY t.trip_date_time ASC";
} else {
    // Fallback: no ratings table, use default
    $sql = "SELECT t.*, 
            u.fullname as creator_name, 
            u.age as creator_age, 
            u.phone as creator_phone, 
            u.profile_image as creator_profile_image,
            5.0 as avg_rating,
            0 as total_ratings,
            TIMESTAMPADD(MINUTE, t.duration_minutes, t.trip_date_time) as end_time,
            CASE 
                WHEN t.trip_date_time > NOW() THEN 'upcoming'
                WHEN t.trip_date_time <= NOW() AND TIMESTAMPADD(MINUTE, t.duration_minutes, t.trip_date_time) >= NOW() THEN 'ongoing'
                ELSE 'past'
            END as trip_status
            FROM trips t 
            LEFT JOIN users u ON t.creator_id = u.user_id
            WHERE TIMESTAMPADD(MINUTE, t.duration_minutes, t.trip_date_time) >= NOW()
            AND t.available_spots > 0
            ORDER BY t.trip_date_time ASC";
}
        
$result = $conn->query($sql);
$trips = [];
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $trips[] = $row;
    }
}

// Function to get user initials
function getInitials($name) {
    $words = explode(' ', trim($name));
    if (count($words) >= 2) {
        return strtoupper(substr($words[0], 0, 1) . substr($words[1], 0, 1));
    } else {
        return strtoupper(substr($name, 0, 2));
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Ride Requests</title>
  <link rel="icon" href="../assets/icons/Abstract_Green.png" type="image/png">
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined" />
  <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,400,0,0&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Alata&family=Montserrat:ital,wght@0,700;0,800;1,700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
  <link rel="stylesheet" href="../css/style.css">
  <link rel="stylesheet" href="../css/find-ride.css">
  <link rel="stylesheet" href="../css/NavBar.css">
  <link rel="stylesheet" href="../css/Footer.css">
  <link rel="stylesheet" href="../css/loading.css">
  <script src="../js/script-find.js"></script>
  <style>
/* Success Message Banner */
.success-banner {
    background: linear-gradient(135deg, #00552d 0%, #009426 100%);
    color: white;
    padding: 20px;
    margin: 20px auto;
    max-width: 1200px;
    border-radius: 10px;
    text-align: center;
    box-shadow: 0 4px 15px rgba(0, 85, 45, 0.3);
    animation: slideInDown 0.5s ease-out;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
}

.success-banner i {
    font-size: 24px;
}

.success-banner strong {
    font-size: 18px;
}

@keyframes slideInDown {
    from {
        opacity: 0;
        transform: translateY(-30px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

/* Error Message Banner */
.error-banner {
    background: linear-gradient(135deg, #c0392b 0%, #e74c3c 100%);
    color: white;
    padding: 20px;
    margin: 20px auto;
    max-width: 1200px;
    border-radius: 10px;
    text-align: center;
    box-shadow: 0 4px 15px rgba(231, 76, 60, 0.3);
    animation: slideInDown 0.5s ease-out, shake 0.5s ease-in-out 0.5s;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
}

.error-banner i {
    font-size: 24px;
    animation: pulse 2s infinite;
}

.error-banner strong {
    font-size: 18px;
}

/* Warning Message Banner */
.warning-banner {
    background: linear-gradient(135deg, #d68910 0%, #f39c12 100%);
    color: white;
    padding: 20px;
    margin: 20px auto;
    max-width: 1200px;
    border-radius: 10px;
    text-align: center;
    box-shadow: 0 4px 15px rgba(243, 156, 18, 0.3);
    animation: slideInDown 0.5s ease-out;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
}

.warning-banner i {
    font-size: 24px;
}

.warning-banner strong {
    font-size: 18px;
}

/* Shake animation for errors */
@keyframes shake {
    0%, 100% { transform: translateX(0); }
    10%, 30%, 50%, 70%, 90% { transform: translateX(-5px); }
    20%, 40%, 60%, 80% { transform: translateX(5px); }
}

/* Auto-hide messages after 10 seconds */
.success-banner,
.error-banner,
.warning-banner {
    animation-fill-mode: forwards;
    position: relative;
}

.success-banner::after,
.error-banner::after,
.warning-banner::after {
    content: '';
    position: absolute;
    bottom: 0;
    left: 0;
    height: 3px;
    background: rgba(255, 255, 255, 0.5);
    animation: countdown 10s linear forwards;
}

@keyframes countdown {
    from { width: 100%; }
    to { width: 0%; }
}

/* Empty State */
.empty-state {
    text-align: center;
    padding: 60px 20px;
    color: #555;
}

.empty-state i {
    font-size: 80px;
    color: var(--main-green);
    margin-bottom: 20px;
}

.empty-state h3 {
    font-size: 24px;
    color: var(--main-green);
    margin-bottom: 10px;
}

.empty-state p {
    font-size: 16px;
    margin-bottom: 30px;
}

/* Trip Status Badge */
.trip-status-badge {
    display: inline-block;
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: bold;
    margin-left: 10px;
}

.status-ongoing {
    background-color: #fff3e0;
    color: #f57c00;
    animation: pulse 2s infinite;
}

@keyframes pulse {
    0%, 100% { opacity: 1; }
    50% { opacity: 0.7; }
}

/* Avatar link styles */
.avatar-link {
    text-decoration: none;
    display: inline-block;
    transition: transform 0.3s ease, box-shadow 0.3s ease;
    border-radius: 50%;
}

.avatar-link:hover {
    transform: scale(1.1);
}

.avatar-link .avatar {
    cursor: pointer;
    transition: all 0.3s ease;
}

.avatar-link:hover .avatar {
    box-shadow: 0 4px 12px rgba(0, 85, 45, 0.3);
}

.avatar-image {
    width: 100%;
    height: 100%;
    object-fit: cover;
    border-radius: 50%;
}

/* Name link styles */
.name-link {
    text-decoration: none;
    color: inherit;
    transition: color 0.3s ease;
}

.name-link:hover .name {
    color: var(--main-green);
    text-decoration: underline;
}

/* Rating display with one star and average */
.rating {
    display: flex;
    align-items: center;
    gap: 5px;
    font-weight: 600;
}
</style>
</head>

<body>

<!-- RENTAL CHECK MODAL -->
<style>
.rental-required-overlay-find {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.85);
    z-index: 9999;
    display: none;
    align-items: center;
    justify-content: center;
    animation: fadeIn 0.3s ease;
}

.rental-required-overlay-find.show {
    display: flex;
}

.rental-required-card-find {
    background: white;
    padding: 40px 35px;
    border-radius: 20px;
    max-width: 520px;
    width: 90%;
    text-align: center;
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.5);
    animation: slideUp 0.5s ease;
    border-top: 5px solid #e74c3c;
}

.rental-required-card-find .bike-icon {
    width: 90px;
    height: 90px;
    background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 25px;
    box-shadow: 0 8px 20px rgba(231, 76, 60, 0.3);
}

.rental-required-card-find .bike-icon i {
    font-size: 45px;
    color: white;
}

.rental-required-card-find h2 {
    color: #e74c3c;
    margin-bottom: 15px;
    font-size: 28px;
    font-weight: 800;
    font-family: 'Montserrat', sans-serif;
}

.rental-required-card-find .message {
    color: #333;
    margin-bottom: 30px;
    font-size: 16px;
    line-height: 1.6;
    font-family: 'Alata', sans-serif;
}

.rental-required-card-find .message strong {
    color: #e74c3c;
    font-weight: 600;
}

.info-box-find {
    background: #fff5f5;
    border: 2px solid #ffcdd2;
    border-radius: 12px;
    padding: 20px;
    margin-bottom: 25px;
    text-align: left;
}

.info-box-find .info-item {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 12px;
    font-size: 14px;
    color: #555;
}

.info-box-find .info-item:last-child {
    margin-bottom: 0;
}

.info-box-find .info-item i {
    color: #e74c3c;
    font-size: 20px;
    flex-shrink: 0;
}

.button-group-find {
    display: flex;
    gap: 12px;
    justify-content: center;
    margin-top: 25px;
}

.btn-rent-now-find {
    background: linear-gradient(135deg, var(--main-green) 0%, var(--gradient-end) 100%);
    color: white;
    border: none;
    border-radius: var(--radius);
    padding: 14px 32px;
    font-size: 16px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    font-family: 'Alata', sans-serif;
    box-shadow: 0 4px 15px rgba(0, 85, 45, 0.3);
}

.btn-rent-now-find:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(0, 85, 45, 0.4);
}

.btn-close-modal-find {
    background: white;
    color: var(--main-green);
    border: 2px solid var(--main-green);
    border-radius: var(--radius);
    padding: 14px 32px;
    font-size: 16px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    font-family: 'Alata', sans-serif;
}

.btn-close-modal-find:hover {
    background: var(--accent-yellow);
    transform: translateY(-2px);
}

@media (max-width: 600px) {
    .rental-required-card-find {
        padding: 30px 20px;
        width: 95%;
    }
    
    .rental-required-card-find h2 {
        font-size: 24px;
    }
    
    .button-group-find {
        flex-direction: column;
    }
    
    .btn-rent-now-find, .btn-close-modal-find {
        width: 100%;
    }
}
</style>

<div class="rental-required-overlay-find" id="rentalModalFind">
    <div class="rental-required-card-find">
        <div class="bike-icon">
            <i class="fa-solid fa-bicycle"></i>
        </div>
        
        <h2>🚫 Bike Rental Required</h2>
        
        <p class="message">
            You must have an <strong>active bike rental</strong> to request to join a trip.
        </p>
        
        <div class="info-box-find">
            <div class="info-item">
                <i class="fa-solid fa-circle-exclamation"></i>
                <span>No active bike rental found in your account</span>
            </div>
            <div class="info-item">
                <i class="fa-solid fa-bicycle"></i>
                <span>Rent a bike to start joining trips</span>
            </div>
            <div class="info-item">
                <i class="fa-solid fa-clock"></i>
                <span>Takes less than 2 minutes to rent a bike</span>
            </div>
        </div>
        
        <div class="button-group-find">
            <button class="btn-rent-now-find" onclick="window.location.href='rent.html'">
                <i class="fa-solid fa-bicycle"></i> Rent a Bike Now
            </button>
            <button class="btn-close-modal-find" onclick="closeRentalModal()">
                Close
            </button>
        </div>
    </div>
</div>

<script>
// Store rental status globally
window.userHasRental = <?php echo $has_rental ? 'true' : 'false'; ?>;
window.userIsLoggedIn = <?php echo $is_logged_in ? 'true' : 'false'; ?>;

// Function to show rental modal
function showRentalModal() {
    const modal = document.getElementById('rentalModalFind');
    if (modal) {
        modal.classList.add('show');
    }
}

// Function to close rental modal
function closeRentalModal() {
    const modal = document.getElementById('rentalModalFind');
    if (modal) {
        modal.classList.remove('show');
    }
}

// Intercept all sendRequest calls
const originalSendRequest = window.sendRequest;
window.sendRequest = function(tripId, tripTitle) {
    // Check if user is logged in
    if (!window.userIsLoggedIn) {
        window.location.href = 'NewestLogIn.html';
        return false;
    }
    
    // Check if user has rental
    if (!window.userHasRental) {
        showRentalModal();
        return false;
    }
    
    // If user has rental, call original function
    if (originalSendRequest) {
        return originalSendRequest(tripId, tripTitle);
    }
    return true;
};

// Prevent closing modal by clicking outside
document.addEventListener('DOMContentLoaded', function() {
    const modal = document.getElementById('rentalModalFind');
    if (modal) {
        modal.addEventListener('click', function(e) {
            if (e.target === modal) {
                closeRentalModal();
            }
        });
    }
});
</script>
<!-- END RENTAL CHECK MODAL -->

  <!-- Loading Animation -->
  <div id="loading-overlay" class="loading-overlay">
      <div class="loading-container">
          <div class="loading-spinner">
              <svg viewBox="0 0 100 70" xmlns="http://www.w3.org/2000/svg">
                  <circle class="bike-wheel" cx="25" cy="50" r="12" fill="none" stroke="currentColor" stroke-width="2.5"/>
                  <circle cx="25" cy="50" r="2" fill="currentColor"/>
                  <circle class="bike-wheel" cx="75" cy="50" r="12" fill="none" stroke="currentColor" stroke-width="2.5"/>
                  <circle cx="75" cy="50" r="2" fill="currentColor"/>
                  <path d="M25 50 L45 30 L65 50 L75 50" stroke="currentColor" stroke-width="3" fill="none" stroke-linecap="round" stroke-linejoin="round"/>
                  <path d="M75 50 L80 40" stroke="currentColor" stroke-width="2.5" fill="none" stroke-linecap="round"/>
                  <path d="M80 40 L85 38 L85 42 Z" fill="currentColor"/>
                  <path d="M45 30 L40 20" stroke="currentColor" stroke-width="2.5" fill="none" stroke-linecap="round"/>
                  <path d="M40 20 L50 20" stroke="currentColor" stroke-width="2.5" fill="none" stroke-linecap="round"/>
                  <circle cx="50" cy="50" r="8" fill="none" stroke="currentColor" stroke-width="2"/>
                  <circle cx="50" cy="50" r="2" fill="currentColor"/>
                  <path d="M50 50 L75 50" stroke="currentColor" stroke-width="1.5" fill="none" stroke-dasharray="2,2"/>
              </svg>
          </div>
          <div class="loading-text">Loading...</div>
      </div>
  </div>

  <!-- Navigation Bar section -->
    <nav class="navbar">
        <div class="NavBar">
            <div class="logo">
                <a href="Landing.html"><img src="../assets/icons/Logo.png" alt="BikyMecto Logo"></a>
            </div>
            <div class="NavBar_toggle" id="mobile-menu">
                <span class="bar"></span>
                <span class="bar"></span>
                <span class="bar"></span>
            </div>
            <ul class="NavBar_Menu">
                <li class="NavBar_item">
                    <a href="./Landing.html" class="NavBar_link">Home</a>
                </li>
                <li class="NavBar_item">
                    <a href="./Landing.html" class="NavBar_link">About Us</a>
                </li>
                <li class="NavBar_item">
                    <a href="./howitworks.html" class="NavBar_link">How It Works</a>
                </li>
                <li class="NavBar_item">
                    <a href="./services.html" class="NavBar_link">Services</a>
                </li>
                <li class="NavBar_btn">
                    <a href="./NewestLogIn.html" class="Button">Log in</a>
                    <a href="./NewestSignup.html" class="Button2">Sign Up</a>
                </li>
            </ul>
        </div>
    </nav>
  <div class="blur-header"></div>
  <section class="Co-Op_Rides">
    <h1>Co-Op Rides</h1>
    <p>Join existing rides or create your own trip. Share the journey, split costs, and make new friends!</p>
    
    <!-- Success Message -->
    <?php if (!empty($success_message)): ?>
    <div class="success-banner">
        <i class="fas fa-check-circle"></i>
        <strong><?= htmlspecialchars($success_message) ?></strong>
    </div>
    <?php endif; ?>
    
    <!-- Error Message -->
    <?php if (!empty($error_message)): ?>
    <div class="error-banner">
        <i class="fas fa-exclamation-circle"></i>
        <strong><?= htmlspecialchars($error_message) ?></strong>
    </div>
    <?php endif; ?>
    
    <!-- Warning Message -->
    <?php if (!empty($warning_message)): ?>
    <div class="warning-banner">
        <i class="fas fa-exclamation-triangle"></i>
        <strong><?= htmlspecialchars($warning_message) ?></strong>
    </div>
    <?php endif; ?>
    
    <button class="create-trip" onclick="window.location.href='create-trip.php';">
        <span class="material-symbols-outlined">add_circle</span>Create New Trip
    </button>

    <div class="cards">
        <?php if(count($trips) === 0): ?>
            <div class="empty-state">
                <i class="fas fa-bicycle"></i>
                <h3>No Trips Available</h3>
                <p>Be the first to create a trip and start your adventure!</p>
                <button class="create-trip" onclick="window.location.href='create-trip.php';" style="margin: 0 auto;">
                    <span class="material-symbols-outlined">add_circle</span>Create First Trip
                </button>
            </div>
        <?php else: ?>
            <?php foreach($trips as $trip): 
                // Check if creator has profile image
                $has_creator_image = !empty($trip['creator_profile_image']) && 
                                      $trip['creator_profile_image'] !== 'uploads/avatars/default.png' && 
                                      file_exists(__DIR__ . '/../' . $trip['creator_profile_image']);
                $creator_initials = getInitials($trip['creator_name'] ?? 'U');
                
                // Get rating data
                $avg_rating = isset($trip['avg_rating']) ? round($trip['avg_rating'], 1) : 5.0;
                $total_ratings = isset($trip['total_ratings']) ? (int)$trip['total_ratings'] : 0;
            ?>
            <div class="ride-card">
                <div class="profile">
                    <div class="subprofile">
                        <a href="profile.php?user_id=<?= $trip['creator_id'] ?>" class="avatar-link" title="View <?= htmlspecialchars($trip['creator_name'] ?? 'User') ?>'s profile">
                            <div class="avatar">
                                <?php if ($has_creator_image): ?>
                                    <img src="../<?= htmlspecialchars($trip['creator_profile_image']) ?>" 
                                         alt="<?= htmlspecialchars($trip['creator_name'] ?? 'User') ?>" 
                                         class="avatar-image">
                                <?php else: ?>
                                    <?= htmlspecialchars($creator_initials) ?>
                                <?php endif; ?>
                            </div>
                        </a>
                        <div class="info">
                            <a href="profile.php?user_id=<?= $trip['creator_id'] ?>" class="name-link">
                                <div class="name"><?= htmlspecialchars($trip['creator_name'] ?? 'Unknown User') ?></div>
                            </a>
                            <div class="age"><?= $trip['creator_age'] ?? 'N/A' ?> years old</div>
                            <?php if ($total_ratings > 0): ?>
                            <div class="rating">
                                <i class="fa-solid fa-star" style="color: gold;"></i>
                                <?= $avg_rating ?>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="spots">
                        <span style="color: #00552d; font-weight: bold;">
                            <?= $trip['available_spots'] ?> spot<?= $trip['available_spots'] > 1 ? 's' : '' ?> available
                        </span>
                    </div>
                </div>
                
                <div class="trip-info">
                    <div class="trip-title">
                        <i class="fas fa-route" style="margin-right: 8px; color: var(--main-green);"></i>
                        <?= htmlspecialchars($trip['title']) ?>
                        <?php if ($trip['trip_status'] === 'ongoing'): ?>
                            <span class="trip-status-badge status-ongoing">
                                <i class="fas fa-circle" style="font-size: 8px;"></i> ONGOING
                            </span>
                        <?php endif; ?>
                    </div>
                    <div class="trip-details">
                        <p>
                            <span class="material-symbols-outlined">location_on</span>
                            <strong>Starting from:</strong> <?= htmlspecialchars($trip['starting_point']) ?>
                        </p>
                        <p>
                            <span class="material-symbols-outlined">flag</span>
                            <strong>Destination:</strong> <?= htmlspecialchars($trip['destination']) ?>
                        </p>
                        <p>
                            <span class="material-symbols-outlined">calendar_month</span>
                            <strong>Date & Time:</strong> <?= date("M d, Y - h:i A", strtotime($trip['trip_date_time'])) ?>
                        </p>
                        <p>
                            <span class="material-symbols-outlined">schedule</span>
                            <strong>Duration:</strong> <?= $trip['duration_minutes'] ?> minutes 
                            (<?= floor($trip['duration_minutes'] / 60) ?>h <?= $trip['duration_minutes'] % 60 ?>m)
                        </p>
                        <?php if ($trip['trip_status'] === 'ongoing'): ?>
                        <p style="color: #f57c00; font-weight: bold;">
                            <span class="material-symbols-outlined">schedule</span>
                            <strong>Ends at:</strong> <?= date("h:i A", strtotime($trip['end_time'])) ?>
                        </p>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="conditions">
                    <div class="cond">
                        <h3><i class="fas fa-info-circle"></i> Conditions:</h3>
                        <p><?= htmlspecialchars($trip['condition']) ?></p>
                    </div>
                    <div class="join">
                        <button class="join-btn" onclick="window.location.href='request-join.php?id=<?= $trip['trip_id'] ?>';">
                            <i class="fas fa-paper-plane"></i> Request to Join
                        </button>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</section>
  <!-- Footer -->
    <footer class="footer">
        <div class="footer__top">
            <div class="footer__brand">
                <a href="Landing.html" class="footer__logo" aria-label="BikyMecto home">
                    <img src="../assets/icons/Logo.png" alt="BikyMecto logo">
                </a>
                <p class="footer__tagline">
                    Your eco-friendly bike rental and ride-sharing platform. Join us in making transportation sustainable and fun!
                </p>
            </div>

            <nav class="footer__nav" aria-label="Footer navigation">
                <ul class="footer__list">
                    <li><a href="./Landing.html">Home</a></li>
                    <li><a href="./howitworks.html">How It Works</a></li>
                    <li><a href="./services.html">Rent a Bike</a></li>
                    <li><a href="./find-ride.html">Co-Op Rides</a></li>
                </ul>
            </nav>

            <div class="footer__contact">
                <h3>Contact Us</h3>
                <ul>
                    <li>
                        <span class="footer__icon" aria-hidden="true">✉</span>
                        <a href="mailto:bikymecto@gmail.com">bikymecto@gmail.com</a>
                    </li>
                    <li>
                        <span class="footer__icon" aria-hidden="true">☎</span>
                        <a href="tel:+15551234567">+1 (555) 123-4567</a>
                    </li>
                    <li>
                        <span class="footer__icon" aria-hidden="true">📍</span>
                        <address>123 Green Street, Eco City</address>
                    </li>
                </ul>
            </div>
        </div>

        <hr class="footer__divider" aria-hidden="true">

        <div class="footer__bottom">
            <p>© 2025 BikyMecto. All rights reserved.</p>
        </div>
    </footer>

<script src="../js/auth.js"></script>
<script src="../js/LandingPage/NavBar.js"></script>
<script src="../js/loading.js"></script>
<script>
// Auto-hide success message after 5 seconds
setTimeout(function() {
    const successBanner = document.querySelector('.success-banner');
    if (successBanner) {
        successBanner.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
        successBanner.style.opacity = '0';
        successBanner.style.transform = 'translateY(-30px)';
        setTimeout(() => successBanner.remove(), 500);
    }
}, 5000);

// Smooth scroll animation for cards
const observerOptions = {
    threshold: 0.1,
    rootMargin: '0px 0px -50px 0px'
};

const observer = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
        if (entry.isIntersecting) {
            entry.target.style.opacity = '1';
            entry.target.style.transform = 'translateY(0)';
        }
    });
}, observerOptions);

document.querySelectorAll('.ride-card').forEach(card => {
    card.style.opacity = '0';
    card.style.transform = 'translateY(30px)';
    card.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
    observer.observe(card);
});
</script>

<script>
// Auto-hide success, error, and warning messages after 10 seconds
document.addEventListener('DOMContentLoaded', function() {
    const messageBanners = document.querySelectorAll('.success-banner, .error-banner, .warning-banner');
    
    messageBanners.forEach(function(banner) {
        setTimeout(function() {
            banner.style.transition = 'opacity 0.5s ease-out, transform 0.5s ease-out';
            banner.style.opacity = '0';
            banner.style.transform = 'translateY(-20px)';
            
            setTimeout(function() {
                banner.style.display = 'none';
            }, 500);
        }, 10000); // 10 seconds
    });
    
    // Allow manual close by clicking on the message
    messageBanners.forEach(function(banner) {
        banner.style.cursor = 'pointer';
        banner.title = 'Click to dismiss';
        
        banner.addEventListener('click', function() {
            this.style.transition = 'opacity 0.3s ease-out, transform 0.3s ease-out';
            this.style.opacity = '0';
            this.style.transform = 'translateY(-20px)';
            
            const self = this;
            setTimeout(function() {
                self.style.display = 'none';
            }, 300);
        });
    });
});
</script>
</body>
</html>