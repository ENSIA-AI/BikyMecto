// manage-requests.php
<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: NewestLogIn.html");
    exit();
}

include "../php/db.php";

$user_id = $_SESSION['user_id'];
$trip_id = isset($_GET['trip_id']) ? intval($_GET['trip_id']) : 0;

// Get trip details
$trip_sql = "SELECT * FROM trips WHERE trip_id = ? AND creator_id = ?";
$trip_stmt = $conn->prepare($trip_sql);
$trip_stmt->bind_param("ii", $trip_id, $user_id);
$trip_stmt->execute();
$trip_result = $trip_stmt->get_result();

if ($trip_result->num_rows === 0) {
    $_SESSION['error_message'] = "Trip not found or you don't have permission";
    header("Location: find-ride.php");
    exit();
}

$trip = $trip_result->fetch_assoc();
$trip_stmt->close();

// Get pending requests with proper column names
$requests_sql = "SELECT tr.*, u.fullname as requester_name, u.age as requester_age 
                 FROM trip_requests tr
                 LEFT JOIN users u ON tr.user_id = u.user_id
                 WHERE tr.trip_id = ?
                 ORDER BY tr.created_at DESC";

$req_stmt = $conn->prepare($requests_sql);
$req_stmt->bind_param("i", $trip_id);
$req_stmt->execute();
$requests_result = $req_stmt->get_result();
$requests = $requests_result->fetch_all(MYSQLI_ASSOC);
$req_stmt->close();

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Requests - BikyMecto</title>
    <link rel="icon" href="../assets/icons/Abstract_Green.png" type="image/png">
    <link href="https://fonts.googleapis.com/css2?family=Alata&family=Montserrat:ital,wght@0,700;0,800;1,700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
    <link rel="stylesheet" href="../css/style.css" />
    <link rel="stylesheet" href="../css/NavBar.css">
    <link rel="stylesheet" href="../css/Footer.css">
    
    <style>
        .manage-container {
            max-width: 1000px;
            margin: 100px auto 50px;
            padding: 0 20px;
            min-height: 60vh;
        }

        .trip-info-box {
            background: linear-gradient(135deg, var(--main-green), #003d1f);
            color: white;
            padding: 30px;
            border-radius: 12px;
            margin-bottom: 30px;
        }

        .trip-info-box h2 {
            color: white;
            margin-bottom: 10px;
        }

        .request-card {
            background: white;
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 20px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }

        .request-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }

        .requester-info h3 {
            color: var(--main-green);
            margin-bottom: 5px;
        }

        .request-details {
            margin-bottom: 20px;
            line-height: 1.8;
        }

        .request-actions {
            display: flex;
            gap: 10px;
        }

        .btn-accept {
            background: #10b981;
            color: white;
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-accept:hover {
            background: #059669;
            transform: translateY(-2px);
        }

        .btn-reject {
            background: #ef4444;
            color: white;
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-reject:hover {
            background: #dc2626;
            transform: translateY(-2px);
        }

        .no-requests {
            text-align: center;
            padding: 60px 20px;
        }

        .no-requests i {
            font-size: 60px;
            color: #ddd;
            margin-bottom: 20px;
        }

        .back-button {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 12px 24px;
            background: var(--main-green);
            color: white;
            border-radius: 8px;
            text-decoration: none;
            transition: all 0.3s ease;
            margin-bottom: 30px;
        }

        .back-button:hover {
            background: #003d1f;
            transform: translateY(-2px);
        }
    </style>
</head>
<body>
    <!-- Navigation -->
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
                <li class="NavBar_item"><a href="./Landing.html" class="NavBar_link">Home</a></li>
                <li class="NavBar_item"><a href="./Landing.html#About" class="NavBar_link">About Us</a></li>
                <li class="NavBar_item"><a href="./howitworks.html" class="NavBar_link">How It Works</a></li>
                <li class="NavBar_item"><a href="./services.html" class="NavBar_link">Services</a></li>
                <li class="NavBar_btn">
                    <a href="./notifications.php" class="NavBar_notification-link">
                        <svg class="NavBar_notification-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path>
                            <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
                        </svg>
                        <span class="NavBar_notification-badge" id="notificationBadge">0</span>
                    </a>
                    <a href="../php/logout.php" class="Button">Log out</a>
                    <span class="Button2"><?= htmlspecialchars($_SESSION['username']) ?></span>
                </li>
            </ul>
        </div>
    </nav>

    <div class="manage-container">
        <a href="find-ride.php" class="back-button">
            <i class="fas fa-arrow-left"></i> Back to Trips
        </a>

        <div class="trip-info-box">
            <h2><?= htmlspecialchars($trip['title']) ?></h2>
            <p><?= htmlspecialchars($trip['starting_point']) ?> → <?= htmlspecialchars($trip['destination']) ?></p>
            <p>Available Spots: <?= $trip['available_spots'] ?></p>
        </div>

        <h1 style="margin-bottom: 30px;">Pending Requests</h1>

        <?php if (empty($requests)): ?>
            <div class="no-requests">
                <i class="fas fa-inbox"></i>
                <h2>No Pending Requests</h2>
                <p>You don't have any pending requests for this trip</p>
            </div>
        <?php else: ?>
            <?php foreach ($requests as $request): ?>
                <div class="request-card">
                    <div class="request-header">
                        <div class="requester-info">
                            <h3><?= htmlspecialchars($request['requester_name']) ?></h3>
                            <p>Age: <?= htmlspecialchars($request['requester_age']) ?> years old</p>
                        </div>
                    </div>
                    
                    <div class="request-details">
                        <?php if (!empty($request['message'])): ?>
                            <p><strong>Message:</strong></p>
                            <p><?= htmlspecialchars($request['message']) ?></p>
                        <?php endif; ?>
                        <p><strong>Requested:</strong> <?= date('M j, Y \a\t g:i A', strtotime($request['created_at'])) ?></p>
                    </div>

                    <div class="request-actions">
                        <form action="../php/handle-request.php" method="POST" style="display: inline;">
                            <input type="hidden" name="request_id" value="<?= $request['request_id'] ?>">
                            <input type="hidden" name="action" value="accept">
                            <button type="submit" class="btn-accept">
                                <i class="fas fa-check"></i> Accept
                            </button>
                        </form>
                        
                        <form action="../php/handle-request.php" method="POST" style="display: inline;">
                            <input type="hidden" name="request_id" value="<?= $request['request_id'] ?>">
                            <input type="hidden" name="action" value="reject">
                            <button type="submit" class="btn-reject">
                                <i class="fas fa-times"></i> Reject
                            </button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <!-- Footer -->
    <footer class="footer">
        <div class="footer__top">
            <div class="footer__brand">
                <a href="Landing.html" class="footer__logo">
                    <img src="../assets/icons/Logo.png" alt="BikyMecto logo">
                </a>
                <p class="footer__tagline">
                    Your eco-friendly bike rental and ride-sharing platform.
                </p>
            </div>
            <nav class="footer__nav">
                <ul class="footer__list">
                    <li><a href="./Landing.html">Home</a></li>
                    <li><a href="./howitworks.html">How It Works</a></li>
                    <li><a href="./services.html">Rent a Bike</a></li>
                    <li><a href="./find-ride.php">Co-Op Rides</a></li>
                </ul>
            </nav>
            <div class="footer__contact">
                <h3>Contact Us</h3>
                <ul>
                    <li><a href="mailto:bikymecto@gmail.com">bikymecto@gmail.com</a></li>
                    <li><a href="tel:+15551234567">+1 (555) 123-4567</a></li>
                </ul>
            </div>
        </div>
        <hr class="footer__divider">
        <div class="footer__bottom">
            <p>© 2025 BikyMecto. All rights reserved.</p>
        </div>
    </footer>

    <script src="../js/LandingPage/NavBar.js"></script>
    <script src="../js/notification-badge.js"></script>
</body>
</html>