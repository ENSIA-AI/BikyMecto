
<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: NewestLogIn.html");
    exit();
}

include "../php/db.php";

$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];

// Get all notifications for the user with sender information
$sql = "SELECT n.*, 
        u.fullname as sender_name, 
        u.phone as sender_phone,
        u.age as sender_age
        FROM notifications n
        LEFT JOIN users u ON n.sender_id = u.user_id
        WHERE n.user_id = ? 
        ORDER BY 
            CASE WHEN n.status = 'pending' THEN 0 ELSE 1 END,
            n.created_at DESC";

$stmt = $conn->prepare($sql);

if ($stmt === false) {
    die("SQL Error: " . $conn->error);
}

$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$notifications = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Get counts for different notification types
$unread_count = 0;
$pending_request_count = 0;
$accepted_count = 0;
$rejected_count = 0;

foreach ($notifications as $notif) {
    if ($notif['is_read'] == 0) $unread_count++;
    if ($notif['type'] == 'request' && $notif['status'] == 'pending') $pending_request_count++;
    if ($notif['status'] == 'accepted') $accepted_count++;
    if ($notif['status'] == 'rejected') $rejected_count++;
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications - BikyMecto</title>
    <link rel="icon" href="../assets/icons/Abstract_Green.png" type="image/png">
    <link href="https://fonts.googleapis.com/css2?family=Alata&family=Montserrat:ital,wght@0,700;0,800;1,700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined" />
    <link rel="stylesheet" href="../css/style.css" />
    <link rel="stylesheet" href="../css/NavBar.css">
    <link rel="stylesheet" href="../css/Footer.css">
    
    <style>
        body {
            background: linear-gradient(135deg, #f1ffc6 0%, #f8ffe3 100%);
            min-height: 100vh;
        }

        .notifications-container {
            max-width: 1100px;
            margin: 120px auto 60px;
            padding: 0 30px;
            min-height: 65vh;
        }

        .notifications-header {
            margin-bottom: 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
        }

        .header-left h1 {
            color: var(--main-green);
            margin-bottom: 8px;
            font-size: 2.5rem;
            font-weight: 800;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .header-left h1 .material-symbols-outlined {
            font-size: 2.5rem;
        }

        .header-left p {
            color: #666;
            font-size: 1.1rem;
        }

        .header-stats {
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
        }

        .stat-badge {
            padding: 12px 24px;
            border-radius: 25px;
            background: white;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 600;
        }

        .stat-badge i {
            font-size: 1.2rem;
        }

        .stat-badge.unread {
            background: linear-gradient(135deg, #ff4444, #cc0000);
            color: white;
        }

        .stat-badge.pending {
            background: linear-gradient(135deg, #3b82f6, #2563eb);
            color: white;
        }

        .stat-badge.accepted {
            background: linear-gradient(135deg, #10b981, #059669);
            color: white;
        }

        .stat-badge.rejected {
            background: linear-gradient(135deg, #ef4444, #dc2626);
            color: white;
        }

        .filter-tabs {
            display: flex;
            gap: 12px;
            margin-bottom: 30px;
            flex-wrap: wrap;
            background: white;
            padding: 8px;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
        }

        .filter-tab {
            padding: 12px 24px;
            border: none;
            background: transparent;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            color: #666;
            transition: all 0.3s ease;
            font-family: 'Alata', sans-serif;
        }

        .filter-tab:hover {
            background: rgba(0, 85, 45, 0.1);
            color: var(--main-green);
        }

        .filter-tab.active {
            background: var(--main-green);
            color: white;
        }

        .notification-card {
            background: white;
            border-radius: 16px;
            padding: 28px;
            margin-bottom: 20px;
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.08);
            transition: all 0.3s ease;
            border-left: 6px solid transparent;
            position: relative;
            overflow: hidden;
        }

        .notification-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, transparent 0%, rgba(0, 85, 45, 0.02) 100%);
            pointer-events: none;
        }

        .notification-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.12);
        }

        .notification-card.unread {
            border-left-color: var(--main-green);
            background: linear-gradient(135deg, #f0fdf4 0%, white 100%);
        }

        .notification-card.unread::after {
            content: 'NEW';
            position: absolute;
            top: 20px;
            right: 20px;
            background: var(--main-green);
            color: white;
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 0.75rem;
            font-weight: 700;
            letter-spacing: 0.5px;
        }

        .notification-card.status-pending {
            border-left-color: #3b82f6;
        }

        .notification-card.status-accepted {
            border-left-color: #10b981;
        }

        .notification-card.status-rejected {
            border-left-color: #ef4444;
        }

        .notification-content {
            display: flex;
            gap: 20px;
            align-items: flex-start;
            position: relative;
            z-index: 1;
        }

        .notification-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            font-size: 28px;
            color: white;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }

        .notification-icon.type-request {
            background: linear-gradient(135deg, #3b82f6, #2563eb);
        }

        .notification-icon.type-accepted {
            background: linear-gradient(135deg, #10b981, #059669);
        }

        .notification-icon.type-rejected {
            background: linear-gradient(135deg, #ef4444, #dc2626);
        }

        .notification-icon.type-info {
            background: linear-gradient(135deg, #00552d, #003d1f);
        }

        .notification-text {
            flex: 1;
        }

        .notification-title {
            font-size: 1.3rem;
            font-weight: 700;
            color: var(--main-green);
            margin-bottom: 10px;
            font-family: 'Montserrat', sans-serif;
        }

        .notification-message {
            color: #444;
            line-height: 1.7;
            margin-bottom: 12px;
            font-size: 1.05rem;
        }

        .notification-details {
            background: rgba(0, 85, 45, 0.05);
            padding: 16px;
            border-radius: 10px;
            margin: 16px 0;
            border-left: 3px solid var(--main-green);
        }

        .detail-row {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 8px;
            color: #333;
        }

        .detail-row:last-child {
            margin-bottom: 0;
        }

        .detail-row i,
        .detail-row .material-symbols-outlined {
            color: var(--main-green);
            font-size: 1.2rem;
        }

        .detail-row strong {
            color: var(--main-green);
            min-width: 100px;
        }

        .contact-info {
            background: linear-gradient(135deg, #10b981, #059669);
            color: white;
            padding: 20px;
            border-radius: 12px;
            margin: 16px 0;
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);
        }

        .contact-info h4 {
            color: white;
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .contact-info p {
            display: flex;
            align-items: center;
            gap: 10px;
            margin: 8px 0;
            color: white;
            font-size: 1.1rem;
        }

        .contact-info i {
            font-size: 1.2rem;
        }

        .notification-time {
            color: #999;
            font-size: 0.95rem;
            display: flex;
            align-items: center;
            gap: 6px;
            margin-top: 12px;
        }

        .notification-time i {
            font-size: 1rem;
        }

        .notification-actions {
            display: flex;
            gap: 12px;
            margin-top: 20px;
            flex-wrap: wrap;
        }

        .action-btn {
            padding: 14px 28px;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font-weight: 600;
            font-size: 1rem;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-family: 'Alata', sans-serif;
            text-decoration: none;
        }

        .action-btn i {
            font-size: 1.1rem;
        }

        .btn-accept {
            background: linear-gradient(135deg, #10b981, #059669);
            color: white;
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);
        }

        .btn-accept:hover {
            background: linear-gradient(135deg, #059669, #047857);
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(16, 185, 129, 0.4);
        }

        .btn-delete {
            background: linear-gradient(135deg, #ef4444, #dc2626);
            color: white;
            box-shadow: 0 4px 12px rgba(239, 68, 68, 0.3);
        }

        .btn-delete:hover {
            background: linear-gradient(135deg, #dc2626, #b91c1c);
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(239, 68, 68, 0.4);
        }

        .btn-view {
            background: var(--main-green);
            color: white;
            box-shadow: 0 4px 12px rgba(0, 85, 45, 0.3);
        }

        .btn-view:hover {
            background: #003d1f;
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(0, 85, 45, 0.4);
        }

        .no-notifications {
            text-align: center;
            padding: 100px 30px;
            background: white;
            border-radius: 20px;
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.08);
        }

        .no-notifications i {
            font-size: 100px;
            color: #ddd;
            margin-bottom: 25px;
            display: block;
        }

        .no-notifications h2 {
            color: #666;
            margin-bottom: 12px;
            font-size: 1.8rem;
        }

        .no-notifications p {
            color: #999;
            font-size: 1.1rem;
        }

        .back-button {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 14px 28px;
            background: var(--main-green);
            color: white;
            border-radius: 10px;
            text-decoration: none;
            transition: all 0.3s ease;
            margin-bottom: 30px;
            font-weight: 600;
            box-shadow: 0 4px 12px rgba(0, 85, 45, 0.3);
        }

        .back-button:hover {
            background: #003d1f;
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(0, 85, 45, 0.4);
        }

        .mark-all-read-btn {
            padding: 12px 24px;
            background: white;
            color: var(--main-green);
            border: 2px solid var(--main-green);
            border-radius: 10px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
            font-family: 'Alata', sans-serif;
        }

        .mark-all-read-btn:hover {
            background: var(--main-green);
            color: white;
        }

        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 16px;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: 600;
            margin-top: 8px;
        }

        .status-badge.accepted {
            background: rgba(16, 185, 129, 0.1);
            color: #059669;
        }

        .status-badge.rejected {
            background: rgba(239, 68, 68, 0.1);
            color: #dc2626;
        }

        .status-badge.pending {
            background: rgba(59, 130, 246, 0.1);
            color: #2563eb;
        }

        /* Success/Error Messages */
        .alert {
            padding: 16px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 12px;
            font-weight: 500;
        }

        .alert-success {
            background: rgba(16, 185, 129, 0.1);
            color: #059669;
            border-left: 4px solid #10b981;
        }

        .alert-error {
            background: rgba(239, 68, 68, 0.1);
            color: #dc2626;
            border-left: 4px solid #ef4444;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .notifications-container {
                margin: 100px auto 40px;
                padding: 0 20px;
            }

            .header-left h1 {
                font-size: 2rem;
            }

            .notification-card {
                padding: 20px;
            }

            .notification-content {
                flex-direction: column;
                gap: 15px;
            }

            .notification-icon {
                width: 50px;
                height: 50px;
                font-size: 24px;
            }

            .notification-actions {
                flex-direction: column;
            }

            .action-btn {
                width: 100%;
                justify-content: center;
            }

            .filter-tabs {
                overflow-x: auto;
                padding: 6px;
            }

            .header-stats {
                width: 100%;
                justify-content: space-between;
            }

            .stat-badge {
                padding: 10px 16px;
                font-size: 0.9rem;
            }
        }

        @media (max-width: 480px) {
            .header-left h1 {
                font-size: 1.75rem;
            }

            .notification-title {
                font-size: 1.1rem;
            }

            .notification-message {
                font-size: 0.95rem;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation Bar -->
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
                    <a href="./notifications.php" class="NavBar_notification-link" aria-label="Notifications">
                        <svg class="NavBar_notification-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path>
                            <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
                        </svg>
                        <span class="NavBar_notification-badge" id="notificationBadge"><?= $unread_count ?></span>
                    </a>
                    <a href="../php/logout.php" class="Button">Log out</a>
                    <span class="Button2" style="cursor: default;"><?= htmlspecialchars($username) ?></span>
                </li>
            </ul>
        </div>
    </nav>

    <!-- Notifications Content -->
    <div class="notifications-container">
        <a href="javascript:history.back()" class="back-button">
            <i class="fas fa-arrow-left"></i> Back
        </a>

        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <?= htmlspecialchars($_SESSION['success_message']) ?>
            </div>
            <?php unset($_SESSION['success_message']); ?>
        <?php endif; ?>

        <?php if (isset($_SESSION['error_message'])): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <?= htmlspecialchars($_SESSION['error_message']) ?>
            </div>
            <?php unset($_SESSION['error_message']); ?>
        <?php endif; ?>

        <div class="notifications-header">
            <div class="header-left">
                <h1>
                    <span class="material-symbols-outlined">notifications</span>
                    Notifications
                </h1>
                <p>Stay updated with your trip requests and responses</p>
            </div>
            <div class="header-stats">
                <?php if ($unread_count > 0): ?>
                <div class="stat-badge unread">
                    <i class="fas fa-circle"></i>
                    <?= $unread_count ?> Unread
                </div>
                <?php endif; ?>
                <?php if ($pending_request_count > 0): ?>
                <div class="stat-badge pending">
                    <i class="fas fa-user-plus"></i>
                    <?= $pending_request_count ?> Pending
                </div>
                <?php endif; ?>
                <?php if ($accepted_count > 0): ?>
                <div class="stat-badge accepted">
                    <i class="fas fa-check-circle"></i>
                    <?= $accepted_count ?> Accepted
                </div>
                <?php endif; ?>
                <?php if ($rejected_count > 0): ?>
                <div class="stat-badge rejected">
                    <i class="fas fa-times-circle"></i>
                    <?= $rejected_count ?> Rejected
                </div>
                <?php endif; ?>
                <?php if ($unread_count > 0): ?>
                <button class="mark-all-read-btn" onclick="markAllAsRead()">
                    <i class="fas fa-check-double"></i> Mark All Read
                </button>
                <?php endif; ?>
            </div>
        </div>

        <!-- Filter Tabs -->
        <div class="filter-tabs">
            <button class="filter-tab active" data-filter="all">All Notifications</button>
            <button class="filter-tab" data-filter="pending">Pending Requests</button>
            <button class="filter-tab" data-filter="accepted">Accepted Requests</button>
            <button class="filter-tab" data-filter="rejected">Rejected</button>
        </div>

        <!-- Notifications List -->
        <div id="notificationsList">
            <?php if (empty($notifications)): ?>
                <div class="no-notifications">
                    <i class="fas fa-bell-slash"></i>
                    <h2>No Notifications Yet</h2>
                    <p>You'll see notifications here when you have updates about your trips</p>
                </div>
            <?php else: ?>
                <?php foreach ($notifications as $notif): ?>
                    <div class="notification-card <?= $notif['is_read'] == 0 ? 'unread' : '' ?> status-<?= $notif['status'] ?>" 
                         data-status="<?= $notif['status'] ?>"
                         data-id="<?= $notif['notification_id'] ?>">
                        <div class="notification-content">
                            <div class="notification-icon type-<?= $notif['type'] ?>">
                                <?php
                                $icons = [
                                    'request' => 'fa-user-plus',
                                    'accepted' => 'fa-check-circle',
                                    'rejected' => 'fa-times-circle',
                                    'info' => 'fa-info-circle'
                                ];
                                $icon = $icons[$notif['type']] ?? 'fa-bell';
                                ?>
                                <i class="fas <?= $icon ?>"></i>
                            </div>
                            <div class="notification-text">
                                <div class="notification-title"><?= htmlspecialchars($notif['title']) ?></div>
                                <div class="notification-message"><?= htmlspecialchars($notif['message']) ?></div>

                                <?php if ($notif['type'] == 'request' && $notif['status'] == 'pending'): ?>
                                    <!-- Pending Trip Request -->
                                    <div class="notification-details">
                                        <?php if ($notif['sender_name']): ?>
                                        <div class="detail-row">
                                            <i class="fas fa-user"></i>
                                            <strong>Requester:</strong>
                                            <span><?= htmlspecialchars($notif['sender_name']) ?></span>
                                        </div>
                                        <?php endif; ?>
                                        <?php if ($notif['sender_age']): ?>
                                        <div class="detail-row">
                                            <i class="fas fa-birthday-cake"></i>
                                            <strong>Age:</strong>
                                            <span><?= htmlspecialchars($notif['sender_age']) ?> years old</span>
                                        </div>
                                        <?php endif; ?>
                                        <div class="detail-row">
                                            <span class="material-symbols-outlined">schedule</span>
                                            <strong>Requested:</strong>
                                            <span><?= date('M j, Y \a\t g:i A', strtotime($notif['created_at'])) ?></span>
                                        </div>
                                        
                                        <?php 
                                        // Extract message from notification if it exists
                                        $notif_text = $notif['message'];
                                        $message_start = strpos($notif_text, 'Message: "');
                                        if ($message_start !== false) {
                                            $message_start += 10; // Length of 'Message: "'
                                            $message_end = strrpos($notif_text, '"');
                                            $requester_message = substr($notif_text, $message_start, $message_end - $message_start);
                                        ?>
                                        <div class="detail-row" style="margin-top: 12px; padding-top: 12px; border-top: 1px solid rgba(0, 85, 45, 0.1);">
                                            <i class="fas fa-comment"></i>
                                            <strong>Message:</strong>
                                        </div>
                                        <div style="margin-left: 32px; margin-top: 8px; padding: 12px; background: rgba(0, 85, 45, 0.03); border-radius: 8px; font-style: italic; color: #555;">
                                            "<?= htmlspecialchars($requester_message) ?>"
                                        </div>
                                        <?php } ?>
                                    </div>

                                    <div class="notification-actions">
                                        <form action="../php/handle-request.php" method="POST" style="display: inline;">
                                            <input type="hidden" name="notification_id" value="<?= $notif['notification_id'] ?>">
                                            <input type="hidden" name="action" value="accept">
                                            <button type="submit" class="action-btn btn-accept">
                                                <i class="fas fa-check"></i> Accept Request
                                            </button>
                                        </form>
                                        <form action="../php/handle-request.php" method="POST" style="display: inline;">
                                            <input type="hidden" name="notification_id" value="<?= $notif['notification_id'] ?>">
                                            <input type="hidden" name="action" value="delete">
                                            <button type="submit" class="action-btn btn-delete">
                                                <i class="fas fa-trash"></i> Reject Request
                                            </button>
                                        </form>
                                    </div>

                                <?php elseif ($notif['status'] == 'accepted'): ?>
                                    <!-- Accepted Request -->
                                    <span class="status-badge accepted">
                                        <i class="fas fa-check-circle"></i> Request Accepted
                                    </span>

                                    <?php if ($notif['sender_phone']): ?>
                                    <div class="contact-info">
                                        <h4><i class="fas fa-address-card"></i> Contact Information</h4>
                                        <p>
                                            <i class="fas fa-user"></i>
                                            <strong><?= htmlspecialchars($notif['sender_name']) ?></strong>
                                        </p>
                                        <p>
                                            <i class="fas fa-phone"></i>
                                            <?php
                                            $phone = $notif['sender_phone'];
                                            if (strlen($phone) == 10) {
                                                $phone = substr($phone, 0, 2) . ' ' . 
                                                        substr($phone, 2, 2) . ' ' . 
                                                        substr($phone, 4, 2) . ' ' . 
                                                        substr($phone, 6, 2) . ' ' . 
                                                        substr($phone, 8, 2);
                                            }
                                            echo htmlspecialchars($phone);
                                            ?>
                                        </p>
                                    </div>
                                    <?php endif; ?>

                                <?php elseif ($notif['status'] == 'rejected'): ?>
                                    <!-- Rejected Request -->
                                    <span class="status-badge rejected">
                                        <i class="fas fa-times-circle"></i> Request Not Accepted
                                    </span>
                                    <div class="notification-actions">
                                        <a href="find-ride.php" class="action-btn btn-view">
                                            <i class="fas fa-search"></i> Find Other Trips
                                        </a>
                                    </div>
                                <?php endif; ?>

                                <div class="notification-time">
                                    <i class="far fa-clock"></i>
                                    <?php
                                    $time = strtotime($notif['created_at']);
                                    $now = time();
                                    $diff = $now - $time;
                                    
                                    if ($diff < 60) echo 'Just now';
                                    elseif ($diff < 3600) echo floor($diff / 60) . ' minutes ago';
                                    elseif ($diff < 86400) echo floor($diff / 3600) . ' hours ago';
                                    elseif ($diff < 604800) echo floor($diff / 86400) . ' days ago';
                                    else echo date('M j, Y \a\t g:i A', $time);
                                    ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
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
    <script src="../js/auth.js"></script>
    
    <script>
        // Filter functionality
        const filterTabs = document.querySelectorAll('.filter-tab');
        const notificationCards = document.querySelectorAll('.notification-card');

        filterTabs.forEach(tab => {
            tab.addEventListener('click', () => {
                // Remove active class from all tabs
                filterTabs.forEach(t => t.classList.remove('active'));
                // Add active class to clicked tab
                tab.classList.add('active');

                const filter = tab.dataset.filter;

                notificationCards.forEach(card => {
                    if (filter === 'all') {
                        card.style.display = 'block';
                    } else {
                        const cardStatus = card.dataset.status;
                        card.style.display = cardStatus === filter ? 'block' : 'none';
                    }
                });

                // Check if no notifications match filter
                const visibleCards = Array.from(notificationCards).filter(card => card.style.display !== 'none');
                const notificationsList = document.getElementById('notificationsList');
                
                if (visibleCards.length === 0) {
                    // Show no notifications message
                    const existingMsg = notificationsList.querySelector('.no-notifications');
                    if (!existingMsg) {
                        const noNotifDiv = document.createElement('div');
                        noNotifDiv.className = 'no-notifications';
                        noNotifDiv.innerHTML = `
                            <i class="fas fa-bell-slash"></i>
                            <h2>No ${filter.charAt(0).toUpperCase() + filter.slice(1)} Notifications</h2>
                            <p>You don't have any ${filter} notifications at the moment</p>
                        `;
                        notificationsList.appendChild(noNotifDiv);
                    }
                } else {
                    // Remove no notifications message if it exists
                    const existingMsg = notificationsList.querySelector('.no-notifications');
                    if (existingMsg && existingMsg.parentElement === notificationsList) {
                        existingMsg.remove();
                    }
                }
            });
        });

        // Mark all as read
        function markAllAsRead() {
            if (!confirm('Mark all notifications as read?')) {
                return;
            }
            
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
                    location.reload();
                }
            })
            .catch(error => console.error('Error:', error));
        }

        // Auto-mark as read when viewing
        window.addEventListener('load', () => {
            const unreadCards = document.querySelectorAll('.notification-card.unread');
            const notificationIds = Array.from(unreadCards).map(card => card.dataset.id);

            if (notificationIds.length > 0) {
                setTimeout(() => {
                    fetch('../php/mark-notification-read.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: 'notification_ids=' + JSON.stringify(notificationIds)
                    });
                }, 2000); // Mark as read after 2 seconds
            }
        });
    </script>
</body>
</html>