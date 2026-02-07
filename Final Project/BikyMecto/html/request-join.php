<?php
session_start();

// Check if user is logged in
$is_logged_in = isset($_SESSION['user_id']) && isset($_SESSION['username']);

if (!$is_logged_in) {
    // User is not logged in - store where they wanted to go
    $_SESSION['redirect_after_login'] = 'request-join.php?id=' . (isset($_GET['id']) ? intval($_GET['id']) : '');
    $_SESSION['login_message'] = 'Please log in to request joining a trip';
}

// Get logged-in user information (if logged in)
$logged_in_user_id = $is_logged_in ? $_SESSION['user_id'] : null;
$logged_in_username = $is_logged_in ? $_SESSION['username'] : null;

include "../php/db.php";

// Check trip ID
if (!isset($_GET['id'])) {
    header("Location: find-ride.php");
    exit();
}

$trip_id = intval($_GET['id']);

// Fetch selected trip with creator information
$sql = "SELECT t.*, u.fullname as creator_name, u.age as creator_age, u.phone as creator_phone
        FROM trips t 
        LEFT JOIN users u ON t.creator_id = u.user_id
        WHERE t.trip_id = ?";
        
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $trip_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header("Location: find-ride.php");
    exit();
}

$trip = $result->fetch_assoc();

// Check if user is trying to request their own trip
if ($is_logged_in && $trip['creator_id'] == $logged_in_user_id) {
    $_SESSION['error_message'] = "You cannot request to join your own trip";
    header("Location: find-ride.php");
    exit();
}

// Check if user has already requested this trip
if ($is_logged_in) {
    $check_existing = "SELECT request_id FROM trip_requests WHERE trip_id = ? AND user_id = ?";
    $stmt_check = $conn->prepare($check_existing);
    $stmt_check->bind_param("ii", $trip_id, $logged_in_user_id);
    $stmt_check->execute();
    $result_check = $stmt_check->get_result();
    
    if ($result_check->num_rows > 0) {
        $_SESSION['error_message'] = "You have already requested to join this trip";
        header("Location: find-ride.php");
        exit();
    }
    $stmt_check->close();
}

// Check if trip is still available
if ($trip['available_spots'] <= 0) {
    $_SESSION['error_message'] = "This trip is already full";
    header("Location: find-ride.php");
    exit();
}

// Format date and time
$datetime = new DateTime($trip['trip_date_time']);
$trip_date = $datetime->format('M d, Y');
$trip_time = $datetime->format('h:i A');

// Calculate hours and minutes for duration
$hours = floor($trip['duration_minutes'] / 60);
$minutes = $trip['duration_minutes'] % 60;
$duration_text = $hours . ' hour' . ($hours != 1 ? 's' : '');
if ($minutes > 0) {
    $duration_text .= ' ' . $minutes . ' min';
}

// Get creator initials for avatar
$creator_initials = strtoupper(substr($trip['creator_name'], 0, 2));

// Fetch logged-in user data to pre-fill form (only if logged in)
$user_data = ['name' => '', 'age' => '', 'phone' => ''];
if ($is_logged_in) {
    try {
        $get_user = "SELECT fullname, age, phone FROM users WHERE user_id = ?";
        $stmt_user = $conn->prepare($get_user);
        $stmt_user->bind_param("i", $logged_in_user_id);
        $stmt_user->execute();
        $result_user = $stmt_user->get_result();
        
        if ($result_user->num_rows > 0) {
            $user_data = $result_user->fetch_assoc();
            $user_data['name'] = $user_data['fullname'] ?? '';
            
            // Format phone for display (add spaces)
            if (!empty($user_data['phone']) && strlen($user_data['phone']) == 10) {
                $user_data['phone'] = substr($user_data['phone'], 0, 2) . ' ' . 
                                     substr($user_data['phone'], 2, 2) . ' ' . 
                                     substr($user_data['phone'], 4, 2) . ' ' . 
                                     substr($user_data['phone'], 6, 2) . ' ' . 
                                     substr($user_data['phone'], 8, 2);
            }
        }
        $stmt_user->close();
    } catch (Exception $e) {
        // Continue with empty data if error
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Request to Join - BikyMecto</title>
  <link rel="icon" href="../assets/icons/Abstract_Green.png" type="image/png">
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined" />
  <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,400,0,0&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Alata&family=Montserrat:ital,wght@0,700;0,800;1,700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
  <link rel="stylesheet" href="../css/request-join.css" />
  <link rel="stylesheet" href="../css/style.css" />
  <link rel="stylesheet" href="../css/NavBar.css">
  <link rel="stylesheet" href="../css/Footer.css">
  <link rel="stylesheet" href="../css/loading.css">
  
  <style>
    /* Login Required Overlay */
    .login-required-overlay {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.9);
        z-index: 9999;
        display: flex;
        align-items: center;
        justify-content: center;
        animation: fadeIn 0.3s ease;
    }

    .login-required-card {
        background: white;
        padding: 50px 40px;
        border-radius: 20px;
        max-width: 480px;
        width: 90%;
        text-align: center;
        box-shadow: 0 20px 60px rgba(0, 0, 0, 0.5);
        animation: slideUp 0.5s ease;
    }

    .login-required-card .lock-icon {
        width: 80px;
        height: 80px;
        background: linear-gradient(135deg, #00552d 0%, #003d1f 100%);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 25px;
    }

    .login-required-card .lock-icon i {
        font-size: 40px;
        color: white;
    }

    .login-required-card h2 {
        color: #1a1a1a;
        margin-bottom: 15px;
        font-size: 32px;
        font-weight: 700;
    }

    .login-required-card .subtitle {
        color: #666;
        margin-bottom: 35px;
        font-size: 17px;
        line-height: 1.6;
    }

    .requirements-box {
        background: #f8f9fa;
        border-left: 4px solid #00552d;
        padding: 25px;
        border-radius: 10px;
        margin-bottom: 35px;
        text-align: left;
    }

    .requirements-box h3 {
        color: #00552d;
        margin-bottom: 18px;
        font-size: 18px;
        font-weight: 700;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .requirements-box h3 i {
        font-size: 22px;
    }

    .requirement-item {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        margin-bottom: 15px;
        color: #444;
        font-size: 15px;
        line-height: 1.5;
    }

    .requirement-item:last-child {
        margin-bottom: 0;
    }

    .requirement-number {
        background: #00552d;
        color: white;
        width: 28px;
        height: 28px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        font-size: 14px;
        flex-shrink: 0;
        margin-top: 2px;
    }

    .login-required-buttons {
        display: flex;
        gap: 12px;
        justify-content: center;
        flex-wrap: wrap;
    }

    .auth-btn {
        padding: 15px 35px;
        border-radius: 10px;
        font-size: 16px;
        font-weight: 600;
        text-decoration: none;
        transition: all 0.3s ease;
        display: inline-flex;
        align-items: center;
        gap: 10px;
        border: none;
        cursor: pointer;
    }

    .auth-btn i {
        font-size: 18px;
    }

    .login-btn {
        background: linear-gradient(135deg, #00552d 0%, #003d1f 100%);
        color: white;
        box-shadow: 0 4px 15px rgba(0, 85, 45, 0.3);
    }

    .login-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(0, 85, 45, 0.4);
    }

    .signup-btn {
        background: white;
        color: #00552d;
        border: 2px solid #00552d;
    }

    .signup-btn:hover {
        background: #00552d;
        color: white;
        transform: translateY(-2px);
    }

    @keyframes fadeIn {
        from {
            opacity: 0;
        }
        to {
            opacity: 1;
        }
    }

    @keyframes slideUp {
        from {
            opacity: 0;
            transform: translateY(30px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    /* Blur the content behind */
    body.login-required .Request {
        filter: blur(5px);
        pointer-events: none;
    }

    /* Notification Bell Styles */
    .notification-bell {
        position: relative;
        cursor: pointer;
        margin-left: 20px;
        display: inline-block;
    }

    .notification-bell i {
        font-size: 24px;
        color: #00552d;
        transition: color 0.3s ease;
    }

    .notification-bell:hover i {
        color: #003d1f;
    }

    .notification-badge {
        position: absolute;
        top: -8px;
        right: -8px;
        background: #ff4444;
        color: white;
        border-radius: 50%;
        width: 20px;
        height: 20px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 12px;
        font-weight: bold;
        animation: pulse 2s infinite;
    }

    @keyframes pulse {
        0%, 100% { transform: scale(1); }
        50% { transform: scale(1.1); }
    }

    .notification-dropdown {
        position: absolute;
        top: 40px;
        right: 0;
        background: white;
        border-radius: 12px;
        box-shadow: 0 8px 24px rgba(0, 0, 0, 0.15);
        width: 380px;
        max-height: 500px;
        overflow-y: auto;
        display: none;
        z-index: 1000;
        animation: slideDown 0.3s ease;
    }

    .notification-dropdown.show {
        display: block;
    }

    @keyframes slideDown {
        from {
            opacity: 0;
            transform: translateY(-10px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .notification-header {
        padding: 20px;
        border-bottom: 1px solid #eee;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .notification-header h3 {
        margin: 0;
        font-size: 18px;
        color: #1a1a1a;
    }

    .mark-all-read {
        color: #00552d;
        font-size: 14px;
        cursor: pointer;
        text-decoration: none;
        transition: color 0.3s ease;
    }

    .mark-all-read:hover {
        color: #003d1f;
        text-decoration: underline;
    }

    .notification-list {
        max-height: 400px;
        overflow-y: auto;
    }

    .notification-item {
        padding: 16px 20px;
        border-bottom: 1px solid #f0f0f0;
        cursor: pointer;
        transition: background-color 0.3s ease;
        position: relative;
    }

    .notification-item:hover {
        background-color: #f8f9fa;
    }

    .notification-item.unread {
        background-color: #f0fdf4;
    }

    .notification-item.unread::before {
        content: '';
        position: absolute;
        left: 0;
        top: 0;
        bottom: 0;
        width: 4px;
        background: #00552d;
    }

    .notification-content {
        display: flex;
        gap: 12px;
    }

    .notification-icon {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        background: linear-gradient(135deg, #00552d 0%, #003d1f 100%);
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .notification-icon i {
        color: white;
        font-size: 18px;
    }

    .notification-text {
        flex: 1;
    }

    .notification-text .title {
        font-weight: 600;
        color: #1a1a1a;
        margin-bottom: 4px;
        font-size: 14px;
    }

    .notification-text .message {
        color: #666;
        font-size: 13px;
        line-height: 1.4;
    }

    .notification-time {
        color: #999;
        font-size: 12px;
        margin-top: 6px;
    }

    .no-notifications {
        padding: 60px 20px;
        text-align: center;
        color: #999;
    }

    .no-notifications i {
        font-size: 48px;
        color: #ddd;
        margin-bottom: 16px;
    }

    .no-notifications p {
        margin: 0;
        font-size: 14px;
    }

    /* Responsive for notification bell */
    @media (max-width: 768px) {
        .notification-dropdown {
            width: 320px;
            right: -100px;
        }
    }
  </style>
</head>
<body <?= !$is_logged_in ? 'class="login-required"' : '' ?>>
  
  <?php if (!$is_logged_in): ?>
  <!-- Login Required Overlay -->
  <div class="login-required-overlay">
    <div class="login-required-card">
      <div class="lock-icon">
        <i class="fas fa-lock"></i>
      </div>
      
      <h2>Access Restricted</h2>
      <p class="subtitle">To request joining a trip, you need to complete two simple steps</p>
      
      <div class="requirements-box">
        <h3><i class="fas fa-clipboard-check"></i> Requirements</h3>
        
        <div class="requirement-item">
          <div class="requirement-number">1</div>
          <div>
            <strong>Login or Sign Up</strong><br>
            Create an account or login to your existing account
          </div>
        </div>
        
        <div class="requirement-item">
          <div class="requirement-number">2</div>
          <div>
            <strong>Rent a Bike</strong><br>
            You must have an active bike rental from our platform
          </div>
        </div>
      </div>
      
      <div class="login-required-buttons">
        <a href="NewestLogIn.html" class="auth-btn login-btn">
          <i class="fas fa-sign-in-alt"></i> Login
        </a>
        <a href="NewestSignup.html" class="auth-btn signup-btn">
          <i class="fas fa-user-plus"></i> Sign Up
        </a>
      </div>
    </div>
  </div>
  <?php endif; ?>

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
                <a href="./Landing.html#About" class="NavBar_link">About Us</a>
            </li>
            <li class="NavBar_item">
                <a href="./howitworks.html" class="NavBar_link">How It Works</a>
            </li>
            <li class="NavBar_item">
                <a href="./services.html" class="NavBar_link">Services</a>
            </li>
            <li class="NavBar_btn">
                <?php if ($is_logged_in): ?>
                    <!-- Notification Bell - Show when logged in -->
                    <a href="./notifications.php" class="NavBar_notification-link" aria-label="Notifications">
                        <svg class="NavBar_notification-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path>
                            <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
                        </svg>
                        <span class="NavBar_notification-badge" id="notificationBadge">0</span>
                    </a>
                    
                    <a href="../php/logout.php" class="Button">Log out</a>
                    <span class="Button2" style="cursor: default;"><?= htmlspecialchars($logged_in_username) ?></span>
                <?php else: ?>
                    <a href="./NewestLogIn.html" class="Button">Log in</a>
                    <a href="./NewestSignup.html" class="Button2">Sign Up</a>
                <?php endif; ?>
            </li>
        </ul>
    </div>
</nav>
  <section class="Request">
    <h1>Request to Join Trip</h1>
    <p>Send your request and wait for the trip creator to accept</p> 

    <div class="DetailsInfo">
      <div class="trip_privacy">
        <div class="trip-details-card">
          <h2>Trip Details</h2>
          <div class="creator-info">
            <div class="avatar"><?= $creator_initials ?></div>
            <div class="info">
              <div class="name"><?= htmlspecialchars($trip['creator_name']) ?></div>
              <div class="age"><?= htmlspecialchars($trip['creator_age']) ?> years old</div>
              <div class="rating"><i class="fa-solid fa-star" style="color: gold; font-size: 20px;"></i> <?= $trip['rating'] ?? '5.0' ?> rating</div>
            </div>
          </div>
          <hr>
          <div class="trip-info">
            <h2><?= htmlspecialchars($trip['title']) ?></h2>
            
            <p><span class="label"><span class="material-symbols-outlined">location_on</span>Starting Point:</span> <span class="value"><?= htmlspecialchars($trip['starting_point']) ?></span></p>
            <p><span class="label"><span class="material-symbols-outlined">flag</span>Destination:</span> <span class="value"><?= htmlspecialchars($trip['destination']) ?></span></p>
            <p><span class="label"><span class="material-symbols-outlined">calendar_today</span>Date:</span> <span class="value"><?= $trip_date ?></span></p>
            <p><span class="label"><span class="material-symbols-outlined">schedule</span>Time:</span> <span class="value"><?= $trip_time ?></span></p>
            <p><span class="label"><span class="material-symbols-outlined">schedule</span>Duration:</span> <span class="value"><?= $duration_text ?></span></p>
            <p><span class="label"><span class="material-symbols-outlined">group</span>Available Spots:</span>  <span class="spots"><?= $trip['available_spots'] ?> remaining</span></p>
           
          </div>
          <hr>
          <div class="conditions">
            <h3>Conditions & Requirements</h3>
            <p><?= htmlspecialchars($trip['condition']) ?></p>
          </div>
        </div>
        <div class="privacyInformation">
          <h3><span class="material-symbols-outlined">error</span>  Privacy Information</h3>
          <ul class="pInfos">
            <li>Your phone number will only be shared if your request is accepted</li>
            <li>The creator's phone number will be revealed upon acceptance</li>
            <li> You can withdraw your request at any time before acceptance</li>
          </ul>
        </div>
      </div>
      <div class="user-info-card">
        <h2>Your Information</h2>
        <form id="rideForm" method="POST" action="send-request.php">
          <input type="hidden" name="trip_id" value="<?= $trip['trip_id'] ?>">
          
          <div class="input-group">
            <label for="name">Your Name</label>
            <input type="text" id="name" name="name" placeholder="John Doe" value="<?= htmlspecialchars($user_data['name']) ?>" <?= $is_logged_in ? 'readonly style="background-color: #f5f5f5; cursor: not-allowed;"' : 'disabled' ?>>
            <small><?= $is_logged_in ? 'Your name is automatically filled from your account' : '' ?></small>
          </div>

          <div class="input-group">
            <label for="age">Age</label>
            <input type="number" id="age" name="age" placeholder="25" value="<?= htmlspecialchars($user_data['age']) ?>" <?= !$is_logged_in ? 'disabled' : 'required' ?>>
            <small></small>
          </div>

          <div class="input-group">
            <label for="phone">Phone Number (Hidden until accepted)</label>
            <input type="tel" id="phone" name="phone" placeholder="+1 (555) 123-4567" value="<?= htmlspecialchars($user_data['phone']) ?>" <?= !$is_logged_in ? 'disabled' : 'required' ?>>
            <small>Will be shared only if your request is accepted</small>
          </div>
          
          <div class="input-group">
            <label for="message">Message to Trip Creator (Optional)</label>
            <textarea id="message" name="message" placeholder="Introduce yourself..." <?= !$is_logged_in ? 'disabled' : '' ?>></textarea>
          </div>

          <div class="checkbox">
            <div class="inp"><input type="checkbox" id="agree" <?= !$is_logged_in ? 'disabled' : 'required' ?>>
            <small></small></div>
            <div class="con"><span>I agree to the trip conditions and understand the privacy policy</span></div>
          </div>

          <div class="buttons">
            <?php if ($is_logged_in): ?>
            <button class="send_btn" type="submit">Send Request</button>
            <button type="button" class="back_btn" onclick="window.location.href='find-ride.php';">Back</button>
            <?php else: ?>
            <a href="NewestLogIn.html" class="send_btn" style="text-decoration: none; display: inline-block; text-align: center;">
              <i class="fas fa-sign-in-alt"></i> Login to Send Request
            </a>
            <button type="button" class="back_btn" onclick="window.location.href='find-ride.php';">Back</button>
            <?php endif; ?>
            <small></small>
          </div>
        </form>

      </div>
  </section>
  <!-- Footer -->
    <footer class="footer">
        <div class="footer__top">
            <!-- Brand blurb -->
            <div class="footer__brand">
                <a href="Landing.html" class="footer__logo" aria-label="BikyMecto home">
                    <img src="../assets/icons/Logo.png" alt="BikyMecto logo">
                </a>
                <p class="footer__tagline">
                    Your eco-friendly bike rental and ride-sharing platform. Join us in making transportation sustainable and fun!
                </p>
            </div>

            <!-- Primary footer navigation -->
            <nav class="footer__nav" aria-label="Footer navigation">
                <ul class="footer__list">
                    <li><a href="./Landing.html">Home</a></li>
                    <li><a href="./howitworks.html">How It Works</a></li>
                    <li><a href="./services.html">Rent a Bike</a></li>
                    <li><a href="./find-ride.php">Co-Op Rides</a></li>
                </ul>
            </nav>

            <!-- Contact details -->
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
  <script src="../js/script-request.js"></script>
  
  <!-- Notification Bell JavaScript -->
  <script>
    <?php if ($is_logged_in): ?>
    // Notification functionality
    const notificationBell = document.getElementById('notificationBell');
    const notificationDropdown = document.getElementById('notificationDropdown');
    const notificationBadge = document.getElementById('notificationBadge');
    const notificationList = document.getElementById('notificationList');
    const markAllReadBtn = document.getElementById('markAllRead');

    // Toggle dropdown
    notificationBell.addEventListener('click', function(e) {
        e.stopPropagation();
        notificationDropdown.classList.toggle('show');
        
        if (notificationDropdown.classList.contains('show')) {
            loadNotifications();
        }
    });

    // Close dropdown when clicking outside
    document.addEventListener('click', function(e) {
        if (!notificationBell.contains(e.target)) {
            notificationDropdown.classList.remove('show');
        }
    });

    // Load notifications
    function loadNotifications() {
        fetch('../php/get-notifications.php')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    displayNotifications(data.notifications);
                    updateBadge(data.unread_count);
                }
            })
            .catch(error => console.error('Error loading notifications:', error));
    }

    // Display notifications
    function displayNotifications(notifications) {
        if (notifications.length === 0) {
            notificationList.innerHTML = `
                <div class="no-notifications">
                    <i class="fas fa-bell-slash"></i>
                    <p>No notifications yet</p>
                </div>
            `;
            return;
        }

        notificationList.innerHTML = notifications.map(notif => `
            <div class="notification-item ${notif.is_read == 0 ? 'unread' : ''}" 
                 data-id="${notif.notification_id}"
                 onclick="markAsRead(${notif.notification_id}, '${notif.link}')">
                <div class="notification-content">
                    <div class="notification-icon">
                        <i class="fas ${getNotificationIcon(notif.type)}"></i>
                    </div>
                    <div class="notification-text">
                        <div class="title">${notif.title}</div>
                        <div class="message">${notif.message}</div>
                        <div class="notification-time">${formatTime(notif.created_at)}</div>
                    </div>
                </div>
            </div>
        `).join('');
    }

    // Get icon based on notification type
    function getNotificationIcon(type) {
        const icons = {
            'request': 'fa-user-plus',
            'accepted': 'fa-check-circle',
            'rejected': 'fa-times-circle',
            'info': 'fa-info-circle'
        };
        return icons[type] || 'fa-bell';
    }

    // Format time (simple version)
    function formatTime(timestamp) {
        const now = new Date();
        const notifTime = new Date(timestamp);
        const diff = Math.floor((now - notifTime) / 1000); // seconds

        if (diff < 60) return 'Just now';
        if (diff < 3600) return Math.floor(diff / 60) + ' minutes ago';
        if (diff < 86400) return Math.floor(diff / 3600) + ' hours ago';
        if (diff < 604800) return Math.floor(diff / 86400) + ' days ago';
        return notifTime.toLocaleDateString();
    }

    // Update badge count
    function updateBadge(count) {
        if (count > 0) {
            notificationBadge.textContent = count > 99 ? '99+' : count;
            notificationBadge.style.display = 'flex';
        } else {
            notificationBadge.style.display = 'none';
        }
    }

    // Mark notification as read
    function markAsRead(notificationId, link) {
        fetch('../php/mark-notification-read.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'notification_id=' + notificationId
        })
        .then(response => response.json())
        .then(data => {
            if (data.success && link) {
                window.location.href = link;
            }
        })
        .catch(error => console.error('Error marking notification as read:', error));
    }

    // Mark all as read
    markAllReadBtn.addEventListener('click', function(e) {
        e.preventDefault();
        fetch('../php/mark-notification-read.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'mark_all=true'
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                loadNotifications();
            }
        })
        .catch(error => console.error('Error marking all as read:', error));
    });

    // Check for new notifications every 30 seconds
    setInterval(loadNotifications, 30000);

    // Load notifications on page load
    loadNotifications();
    <?php endif; ?>
  </script>
</body>
</html>