<?php
session_start();
require_once __DIR__ . "/../php/db.php";

// Check if viewing own profile or another user's profile
$viewing_user_id = isset($_GET['user_id']) ? (int)$_GET['user_id'] : (isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null);
$is_own_profile = isset($_SESSION['user_id']) && $_SESSION['user_id'] == $viewing_user_id;
$is_logged_in = isset($_SESSION['user_id']);
$current_user_id = $is_logged_in ? (int)$_SESSION['user_id'] : null;

if (!$viewing_user_id) {
    header("Location: ./NewestLogIn.html");
    exit();
}

// Fetch user data
$stmt = $conn->prepare("SELECT user_id, username, fullname, first_name, last_name, email, phone, age, profile_image, bio, created_at FROM users WHERE user_id = ?");

if (!$stmt) {
    die("Database error: " . $conn->error);
}

$stmt->bind_param("i", $viewing_user_id);
$stmt->execute();
$result = $stmt->get_result();

if (!$result || $result->num_rows === 0) {
    die("User not found");
}

$user = $result->fetch_assoc();
$stmt->close();

// Handle fullname
if (empty($user['fullname']) && !empty($user['first_name'])) {
    $user['fullname'] = trim($user['first_name'] . ' ' . $user['last_name']);
}

if (!isset($user['bio'])) {
    $user['bio'] = '';
}

$has_profile_image = !empty($user['profile_image']) && $user['profile_image'] !== 'uploads/avatars/default.png' && file_exists(__DIR__ . '/../' . $user['profile_image']);

function getInitials($name) {
    $words = explode(' ', trim($name));
    if (count($words) >= 2) {
        return strtoupper(substr($words[0], 0, 1) . substr($words[1], 0, 1));
    } else {
        return strtoupper(substr($name, 0, 2));
    }
}

$user_initials = getInitials($user['fullname']);

// Check if rating tables exist
$tables_exist = true;
$check_table = $conn->query("SHOW TABLES LIKE 'user_ratings'");
if (!$check_table || $check_table->num_rows === 0) {
    $tables_exist = false;
}

// Fetch rating statistics
$rating_stats = [
    'total_ratings' => 0,
    'average_rating' => 0,
    'five_star' => 0,
    'four_star' => 0,
    'three_star' => 0,
    'two_star' => 0,
    'one_star' => 0
];

if ($tables_exist) {
    $rating_stmt = $conn->prepare("
        SELECT 
            COUNT(*) as total_ratings,
            AVG(rating) as average_rating,
            SUM(CASE WHEN rating = 5 THEN 1 ELSE 0 END) as five_star,
            SUM(CASE WHEN rating = 4 THEN 1 ELSE 0 END) as four_star,
            SUM(CASE WHEN rating = 3 THEN 1 ELSE 0 END) as three_star,
            SUM(CASE WHEN rating = 2 THEN 1 ELSE 0 END) as two_star,
            SUM(CASE WHEN rating = 1 THEN 1 ELSE 0 END) as one_star
        FROM user_ratings 
        WHERE rated_user_id = ?
    ");
    
    if ($rating_stmt) {
        $rating_stmt->bind_param("i", $viewing_user_id);
        $rating_stmt->execute();
        $rating_stats = $rating_stmt->get_result()->fetch_assoc();
        $rating_stmt->close();
    }
}

// Fetch recent reviews
$reviews = null;
if ($tables_exist) {
    $reviews_stmt = $conn->prepare("
        SELECT r.*, u.username, u.fullname, u.first_name, u.last_name, u.profile_image, r.created_at
        FROM user_ratings r
        JOIN users u ON r.rater_user_id = u.user_id
        WHERE r.rated_user_id = ? AND r.comment IS NOT NULL AND r.comment != ''
        ORDER BY r.created_at DESC
        LIMIT 10
    ");
    
    if ($reviews_stmt) {
        $reviews_stmt->bind_param("i", $viewing_user_id);
        $reviews_stmt->execute();
        $reviews = $reviews_stmt->get_result();
        $reviews_stmt->close();
    }
}

// Check if current user has already rated
$user_has_rated = false;
$user_rating = null;
if ($tables_exist && $is_logged_in && !$is_own_profile) {
    $check_rating = $conn->prepare("SELECT rating, comment FROM user_ratings WHERE rater_user_id = ? AND rated_user_id = ?");
    if ($check_rating) {
        $check_rating->bind_param("ii", $current_user_id, $viewing_user_id);
        $check_rating->execute();
        $existing_rating = $check_rating->get_result()->fetch_assoc();
        if ($existing_rating) {
            $user_has_rated = true;
            $user_rating = $existing_rating;
        }
        $check_rating->close();
    }
}

// Check for interactions
$has_interacted = false;
if ($is_logged_in && !$is_own_profile) {
    $check_interactions_table = $conn->query("SHOW TABLES LIKE 'ride_interactions'");
    if ($check_interactions_table && $check_interactions_table->num_rows > 0) {
        $interaction_check = $conn->prepare("
            SELECT COUNT(*) as interaction_count 
            FROM ride_interactions 
            WHERE (user1_id = ? AND user2_id = ?) OR (user1_id = ? AND user2_id = ?)
        ");
        if ($interaction_check) {
            $interaction_check->bind_param("iiii", $current_user_id, $viewing_user_id, $viewing_user_id, $current_user_id);
            $interaction_check->execute();
            $interaction_result = $interaction_check->get_result()->fetch_assoc();
            $has_interacted = $interaction_result['interaction_count'] > 0;
            $interaction_check->close();
        }
    }
}

$avg_rating = $rating_stats['average_rating'] ? round($rating_stats['average_rating'], 1) : 0;
$total_ratings = $rating_stats['total_ratings'] ?? 0;

// Get session messages
$success_message = isset($_SESSION['success_message']) ? $_SESSION['success_message'] : null;
$error_message = isset($_SESSION['error_message']) ? $_SESSION['error_message'] : null;
unset($_SESSION['success_message'], $_SESSION['error_message']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($user['fullname']) ?> - Profile | BikyMecto</title>
    <link rel="icon" href="../assets/icons/Abstract_Green.png" type="image/png">
    <link rel="stylesheet" href="../css/NavBar.css">
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/Footer.css">
    <link rel="stylesheet" href="../css/loading.css">
    <link rel="stylesheet" href="../css/profile.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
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

    <!-- Photo Upload Modal -->
    <?php if ($is_own_profile): ?>
    <div id="photoConfirmModal" class="modal-overlay" style="display: none;">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-image"></i> Update Profile Photo</h3>
                <button class="modal-close" id="closeModal">&times;</button>
            </div>
            <div class="modal-body">
                <div class="photo-preview-container">
                    <img id="photoPreview" src="" alt="Photo preview">
                </div>
                <p class="modal-text">Do you want to save this as your profile photo?</p>
            </div>
            <div class="modal-footer">
                <button class="btn-modal-cancel" id="cancelUpload">
                    <i class="fas fa-times"></i> Cancel
                </button>
                <button class="btn-modal-confirm" id="confirmUpload">
                    <i class="fas fa-check"></i> Save Photo
                </button>
            </div>
        </div>
    </div>
    <?php endif; ?>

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
                    <?php if ($is_logged_in): ?>
                        <a href="./profile.php" class="Button">Profile</a>
                        <a href="../php/logout.php" class="Button2">Logout</a>
                    <?php else: ?>
                        <a href="./NewestLogIn.html" class="Button">Log in</a>
                        <a href="./NewestSignup.html" class="Button2">Sign Up</a>
                    <?php endif; ?>
                </li>
            </ul>
        </div>
    </nav>

    <!-- Profile Container -->
    <div class="profile-wrapper">
        <div class="profile-container">
            
            <!-- Profile Header Section -->
            <div class="profile-header-card">
                <div class="profile-cover"></div>
                <div class="profile-header-content">
                    <div class="profile-picture-wrapper">
                        <div class="profile-picture">
                            <?php if ($has_profile_image): ?>
                                <img src="../<?= htmlspecialchars($user['profile_image']) ?>" 
                                     alt="<?= htmlspecialchars($user['fullname']) ?>" 
                                     id="avatarDisplay"
                                     class="profile-image">
                            <?php else: ?>
                                <div class="profile-initials" id="avatarDisplay">
                                    <?= htmlspecialchars($user_initials) ?>
                                </div>
                            <?php endif; ?>
                            <?php if ($is_own_profile): ?>
                                <div class="camera-overlay" id="cameraOverlay">
                                    <i class="fas fa-camera"></i>
                                </div>
                                <input type="file" id="profilePhotoInput" accept="image/*" style="display: none;">
                            <?php endif; ?>
                        </div>
                        <div class="profile-badge">
                            <i class="fas fa-check"></i>
                        </div>
                    </div>

                    <div class="profile-header-info">
                        <h1 class="profile-name"><?= htmlspecialchars($user['fullname']) ?></h1>
                        <p class="profile-username">@<?= htmlspecialchars($user['username']) ?></p>
                        
                        <?php if ($tables_exist): ?>
                        <div class="profile-rating-summary" id="profileRatingSummary">
                            <div class="stars-display">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="<?= $i <= round($avg_rating) ? 'fas' : 'far' ?> fa-star"></i>
                                <?php endfor; ?>
                            </div>
                            <span class="rating-text">
                                <strong id="avgRatingDisplay"><?= $avg_rating ?></strong> 
                                (<span id="totalRatingsDisplay"><?= $total_ratings ?></span> <?= $total_ratings == 1 ? 'review' : 'reviews' ?>)
                            </span>
                        </div>
                        <?php endif; ?>

                        <p class="profile-member-since">
                            <i class="far fa-calendar-alt"></i> 
                            Member since <?= date('F Y', strtotime($user['created_at'])) ?>
                        </p>

                        <?php if ($is_own_profile): ?>
                            <a href="./settings.html" class="btn-edit-profile">
                                <i class="fas fa-cog"></i> Edit Profile Settings
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Profile Information Section -->
            <div class="profile-info-card">
                <h2 class="section-title">
                    <i class="fas fa-user-circle"></i> Profile Information
                </h2>
                
                <div class="info-grid">
                    <div class="info-item">
                        <div class="info-label">
                            <i class="fas fa-user"></i> Full Name
                        </div>
                        <div class="info-value"><?= htmlspecialchars($user['fullname']) ?></div>
                    </div>

                    <div class="info-item">
                        <div class="info-label">
                            <i class="fas fa-at"></i> Username
                        </div>
                        <div class="info-value">@<?= htmlspecialchars($user['username']) ?></div>
                    </div>

                    <?php if ($is_own_profile): ?>
                        <div class="info-item">
                            <div class="info-label">
                                <i class="fas fa-envelope"></i> Email
                            </div>
                            <div class="info-value"><?= htmlspecialchars($user['email']) ?></div>
                        </div>
                    <?php elseif ($has_interacted): ?>
                        <div class="info-item">
                            <div class="info-label">
                                <i class="fas fa-phone"></i> Contact
                            </div>
                            <div class="info-value"><?= htmlspecialchars($user['phone']) ?></div>
                        </div>
                    <?php else: ?>
                        <div class="info-item">
                            <div class="info-label">
                                <i class="fas fa-lock"></i> Contact
                            </div>
                            <div class="info-value info-private">
                                <i class="fas fa-lock"></i> Hidden (Visible after interaction)
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="info-item">
                        <div class="info-label">
                            <i class="fas fa-birthday-cake"></i> Age
                        </div>
                        <div class="info-value"><?= htmlspecialchars($user['age']) ?> years old</div>
                    </div>
                </div>

                <?php if (!empty($user['bio'])): ?>
                    <div class="bio-section">
                        <h3><i class="fas fa-info-circle"></i> About</h3>
                        <p><?= nl2br(htmlspecialchars($user['bio'])) ?></p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Ratings & Reviews Section -->
            <?php if ($tables_exist): ?>
            <div class="ratings-section" id="ratings-section">
                <h2 class="section-title">
                    <i class="fas fa-star"></i> Ratings & Reviews
                </h2>

                <!-- Rating Statistics -->
                <div class="rating-stats-card" id="ratingStatsCard">
                    <div class="rating-overview">
                        <div class="rating-score">
                            <div class="score-number" id="scoreNumber"><?= $avg_rating ?></div>
                            <div class="stars-large" id="starsLarge">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="<?= $i <= round($avg_rating) ? 'fas' : 'far' ?> fa-star"></i>
                                <?php endfor; ?>
                            </div>
                            <div class="total-reviews"><span id="totalReviewsCount"><?= $total_ratings ?></span> reviews</div>
                        </div>

                        <div class="rating-breakdown" id="ratingBreakdown">
                            <?php
                            $stars_data = [
                                5 => $rating_stats['five_star'] ?? 0,
                                4 => $rating_stats['four_star'] ?? 0,
                                3 => $rating_stats['three_star'] ?? 0,
                                2 => $rating_stats['two_star'] ?? 0,
                                1 => $rating_stats['one_star'] ?? 0
                            ];
                            
                            foreach ($stars_data as $star => $count):
                                $percentage = $total_ratings > 0 ? ($count / $total_ratings) * 100 : 0;
                            ?>
                                <div class="rating-bar-row">
                                    <span class="star-label"><?= $star ?> <i class="fas fa-star"></i></span>
                                    <div class="rating-bar">
                                        <div class="rating-bar-fill" style="width: <?= $percentage ?>%"></div>
                                    </div>
                                    <span class="rating-count"><?= $count ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <!-- Rate This User Form -->
                <?php if (!$is_own_profile && $is_logged_in): ?>
                    <div class="rate-user-card">
                        <h3>
                            <span id="rateUserTitle">
                                <?= $user_has_rated ? '<i class="fas fa-edit"></i> Update Your Review' : '<i class="fas fa-star"></i> Rate This User' ?>
                            </span>
                        </h3>
                        
                        <form id="ratingForm" class="rating-form">
                            <input type="hidden" name="rated_user_id" value="<?= $viewing_user_id ?>">
                            
                            <div class="star-rating-input">
                                <input type="radio" name="rating" value="5" id="star5" <?= ($user_rating && $user_rating['rating'] == 5) ? 'checked' : '' ?> required>
                                <label for="star5"><i class="fas fa-star"></i></label>
                                
                                <input type="radio" name="rating" value="4" id="star4" <?= ($user_rating && $user_rating['rating'] == 4) ? 'checked' : '' ?>>
                                <label for="star4"><i class="fas fa-star"></i></label>
                                
                                <input type="radio" name="rating" value="3" id="star3" <?= ($user_rating && $user_rating['rating'] == 3) ? 'checked' : '' ?>>
                                <label for="star3"><i class="fas fa-star"></i></label>
                                
                                <input type="radio" name="rating" value="2" id="star2" <?= ($user_rating && $user_rating['rating'] == 2) ? 'checked' : '' ?>>
                                <label for="star2"><i class="fas fa-star"></i></label>
                                
                                <input type="radio" name="rating" value="1" id="star1" <?= ($user_rating && $user_rating['rating'] == 1) ? 'checked' : '' ?>>
                                <label for="star1"><i class="fas fa-star"></i></label>
                            </div>

                            <div class="form-group">
                                <label for="comment">
                                    <i class="fas fa-comment-dots"></i> Your Review (Optional)
                                </label>
                                <textarea 
                                    name="comment" 
                                    id="comment" 
                                    rows="4" 
                                    placeholder="Share your experience with this user..."
                                    maxlength="500"
                                ><?= $user_rating ? htmlspecialchars($user_rating['comment']) : '' ?></textarea>
                                <small class="char-count">
                                    <span id="charCount"><?= $user_rating ? strlen($user_rating['comment']) : 0 ?></span>/500
                                </small>
                            </div>

                            <button type="submit" class="btn-submit-rating" id="submitRatingBtn">
                                <i class="fas fa-paper-plane"></i> 
                                <span id="submitBtnText"><?= $user_has_rated ? 'Update Review' : 'Submit Review' ?></span>
                            </button>
                        </form>
                    </div>
                <?php elseif (!$is_logged_in): ?>
                    <div class="login-prompt">
                        <i class="fas fa-sign-in-alt"></i>
                        <p>Please <a href="./NewestLogIn.html">log in</a> to rate this user</p>
                    </div>
                <?php endif; ?>

                <!-- Reviews List -->
                <div id="reviewsListContainer">
                    <?php if ($reviews && $reviews->num_rows > 0): ?>
                        <div class="reviews-list">
                            <h3><i class="fas fa-comments"></i> User Reviews</h3>
                            
                            <div id="reviewsList">
                            <?php while ($review = $reviews->fetch_assoc()): 
                                $reviewer_name = !empty($review['fullname']) ? $review['fullname'] : trim($review['first_name'] . ' ' . $review['last_name']);
                                $reviewer_image = !empty($review['profile_image']) ? $review['profile_image'] : 'uploads/avatars/default.png';
                                $reviewer_has_image = !empty($review['profile_image']) && $review['profile_image'] !== 'uploads/avatars/default.png' && file_exists(__DIR__ . '/../' . $review['profile_image']);
                                $reviewer_initials = getInitials($reviewer_name);
                            ?>
                                <div class="review-card">
                                    <div class="review-header">
                                        <div class="reviewer-info">
                                            <?php if ($reviewer_has_image): ?>
                                                <img src="../<?= htmlspecialchars($reviewer_image) ?>" 
                                                     alt="<?= htmlspecialchars($reviewer_name) ?>" 
                                                     class="reviewer-avatar">
                                            <?php else: ?>
                                                <div class="reviewer-avatar-initials">
                                                    <?= htmlspecialchars($reviewer_initials) ?>
                                                </div>
                                            <?php endif; ?>
                                            <div>
                                                <h4><?= htmlspecialchars($reviewer_name) ?></h4>
                                                <p class="review-username">@<?= htmlspecialchars($review['username']) ?></p>
                                            </div>
                                        </div>
                                        <div class="review-rating">
                                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                                <i class="<?= $i <= $review['rating'] ? 'fas' : 'far' ?> fa-star"></i>
                                            <?php endfor; ?>
                                            <span class="review-date"><?= date('M d, Y', strtotime($review['created_at'])) ?></span>
                                        </div>
                                    </div>
                                    
                                    <div class="review-content">
                                        <p><?= nl2br(htmlspecialchars($review['comment'])) ?></p>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="no-reviews" id="noReviews">
                            <i class="far fa-comment-slash"></i>
                            <p>No reviews yet. Be the first to review this user!</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php else: ?>
                <div class="alert alert-info" style="background: var(--accent-yellow); padding: 1.5rem; border-radius: var(--radius); margin-top: 2rem; text-align: center;">
                    <i class="fas fa-info-circle"></i>
                    <p style="margin: 0.5rem 0 0 0;">Rating system is being set up. Please refresh the page.</p>
                </div>
            <?php endif; ?>

        </div>
    </div>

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
        // Show session messages
        <?php if ($success_message): ?>
            showNotification('<?= addslashes($success_message) ?>', 'success');
        <?php endif; ?>
        
        <?php if ($error_message): ?>
            showNotification('<?= addslashes($error_message) ?>', 'error');
        <?php endif; ?>

        // Character counter
        const commentTextarea = document.getElementById('comment');
        const charCount = document.getElementById('charCount');
        
        if (commentTextarea && charCount) {
            commentTextarea.addEventListener('input', function() {
                charCount.textContent = this.value.length;
            });
        }

        // Star rating hover effect
        const starLabels = document.querySelectorAll('.star-rating-input label');
        
        starLabels.forEach((label, index) => {
            label.addEventListener('mouseenter', function() {
                starLabels.forEach((l, i) => {
                    if (i >= index) {
                        l.style.color = '#ffd700';
                    }
                });
            });
            
            label.addEventListener('mouseleave', function() {
                starLabels.forEach(l => {
                    l.style.color = '';
                });
            });
        });

        // AJAX Form submission
        const ratingForm = document.getElementById('ratingForm');
        if (ratingForm) {
            ratingForm.addEventListener('submit', async function(e) {
                e.preventDefault();
                
                const selectedRating = document.querySelector('.star-rating-input input:checked');
                if (!selectedRating) {
                    showNotification('Please select a rating', 'error');
                    return;
                }
                
                const submitBtn = document.getElementById('submitRatingBtn');
                const submitBtnText = document.getElementById('submitBtnText');
                const originalText = submitBtnText.textContent;
                
                // Show loading state
                submitBtn.disabled = true;
                submitBtnText.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Submitting...';
                
                const formData = new FormData(ratingForm);
                
                try {
                    const response = await fetch('../php/submit_rating.php', {
                        method: 'POST',
                        body: formData,
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    });
                    
                    const data = await response.json();
                    
                    if (data.success) {
                        showNotification(data.message, 'success');
                        
                        // Update rating display in real-time
                        if (data.new_average && data.total_ratings) {
                            updateRatingDisplay(data.new_average, data.total_ratings);
                        }
                        
                        // Change button text to "Update Review"
                        submitBtnText.textContent = 'Update Review';
                        document.getElementById('rateUserTitle').innerHTML = '<i class="fas fa-edit"></i> Update Your Review';
                        
                        // Reload page after 2 seconds to show new review
                        setTimeout(() => {
                            window.location.reload();
                        }, 2000);
                    } else {
                        showNotification(data.message || 'Failed to submit review', 'error');
                        submitBtn.disabled = false;
                        submitBtnText.textContent = originalText;
                    }
                } catch (error) {
                    console.error('Error:', error);
                    showNotification('An error occurred. Please try again.', 'error');
                    submitBtn.disabled = false;
                    submitBtnText.textContent = originalText;
                }
            });
        }

        // Update rating display function
        function updateRatingDisplay(newAverage, totalRatings) {
            // Update average rating
            const avgDisplay = document.getElementById('avgRatingDisplay');
            const scoreNumber = document.getElementById('scoreNumber');
            const totalDisplay = document.getElementById('totalRatingsDisplay');
            const totalReviewsCount = document.getElementById('totalReviewsCount');
            
            if (avgDisplay) avgDisplay.textContent = newAverage;
            if (scoreNumber) scoreNumber.textContent = newAverage;
            if (totalDisplay) totalDisplay.textContent = totalRatings;
            if (totalReviewsCount) totalReviewsCount.textContent = totalRatings;
            
            // Update stars
            const roundedRating = Math.round(newAverage);
            const starsContainers = document.querySelectorAll('.stars-display, .stars-large');
            starsContainers.forEach(container => {
                const stars = container.querySelectorAll('i');
                stars.forEach((star, index) => {
                    if (index < roundedRating) {
                        star.classList.remove('far');
                        star.classList.add('fas');
                    } else {
                        star.classList.remove('fas');
                        star.classList.add('far');
                    }
                });
            });
        }

        // Notification function
        function showNotification(message, type) {
            const notification = document.createElement('div');
            notification.className = `notification notification-${type}`;
            
            const icon = type === 'success' ? 'check-circle' : 'exclamation-circle';
            const bgColor = type === 'success' ? 'var(--primary)' : '#ef4444';
            
            notification.innerHTML = `
                <i class="fas fa-${icon}"></i>
                <span>${message}</span>
            `;
            
            notification.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                background: ${bgColor};
                color: white;
                padding: 1rem 1.5rem;
                border-radius: 8px;
                box-shadow: 0 4px 12px rgba(0,0,0,0.15);
                z-index: 10000;
                display: flex;
                align-items: center;
                gap: 0.5rem;
                animation: slideIn 0.3s ease;
                max-width: 400px;
            `;
            
            document.body.appendChild(notification);

            setTimeout(() => {
                notification.style.animation = 'slideOut 0.3s ease';
                setTimeout(() => notification.remove(), 300);
            }, 4000);
        }

        // Profile photo upload
        const cameraOverlay = document.getElementById('cameraOverlay');
        const profilePhotoInput = document.getElementById('profilePhotoInput');
        const photoConfirmModal = document.getElementById('photoConfirmModal');
        const photoPreview = document.getElementById('photoPreview');
        const confirmUpload = document.getElementById('confirmUpload');
        const cancelUpload = document.getElementById('cancelUpload');
        const closeModal = document.getElementById('closeModal');
        
        let selectedFile = null;

        if (cameraOverlay && profilePhotoInput) {
            cameraOverlay.addEventListener('click', function() {
                profilePhotoInput.click();
            });

            profilePhotoInput.addEventListener('change', function(e) {
                const file = e.target.files[0];
                if (file) {
                    if (!file.type.startsWith('image/')) {
                        showNotification('Please select an image file', 'error');
                        profilePhotoInput.value = '';
                        return;
                    }

                    if (file.size > 5 * 1024 * 1024) {
                        showNotification('Image size should not exceed 5MB', 'error');
                        profilePhotoInput.value = '';
                        return;
                    }

                    selectedFile = file;

                    const reader = new FileReader();
                    reader.onload = function(e) {
                        photoPreview.src = e.target.result;
                        photoConfirmModal.style.display = 'flex';
                    };
                    reader.readAsDataURL(file);
                }
            });

            function cancelPhotoUpload() {
                photoConfirmModal.style.display = 'none';
                profilePhotoInput.value = '';
                selectedFile = null;
            }

            cancelUpload.addEventListener('click', cancelPhotoUpload);
            closeModal.addEventListener('click', cancelPhotoUpload);

            photoConfirmModal.addEventListener('click', function(e) {
                if (e.target === photoConfirmModal) {
                    cancelPhotoUpload();
                }
            });

            confirmUpload.addEventListener('click', async function() {
                if (!selectedFile) {
                    showNotification('No file selected', 'error');
                    return;
                }

                confirmUpload.disabled = true;
                confirmUpload.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Uploading...';

                const formData = new FormData();
                formData.append('profile_photo', selectedFile);

                try {
                    const response = await fetch('../php/update_profile_photo.php', {
                        method: 'POST',
                        body: formData
                    });
                    
                    const data = await response.json();
                    
                    if (data.success) {
                        const avatarDisplay = document.getElementById('avatarDisplay');
                        const previewSrc = photoPreview.src;
                        
                        if (avatarDisplay.classList.contains('profile-initials')) {
                            avatarDisplay.outerHTML = `<img src="${previewSrc}" alt="Profile" id="avatarDisplay" class="profile-image">`;
                        } else {
                            avatarDisplay.src = previewSrc;
                        }

                        photoConfirmModal.style.display = 'none';
                        profilePhotoInput.value = '';
                        selectedFile = null;

                        showNotification('Profile photo updated successfully!', 'success');
                    } else {
                        showNotification('Error uploading image: ' + data.message, 'error');
                    }
                } catch (error) {
                    console.error('Error:', error);
                    showNotification('Error uploading image. Please try again.', 'error');
                } finally {
                    confirmUpload.disabled = false;
                    confirmUpload.innerHTML = '<i class="fas fa-check"></i> Save Photo';
                }
            });
        }
    </script>
    
    <style>
        @keyframes slideIn {
            from {
                transform: translateX(400px);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }

        @keyframes slideOut {
            from {
                transform: translateX(0);
                opacity: 1;
            }
            to {
                transform: translateX(400px);
                opacity: 0;
            }
        }

        /* Modal Styles */
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.7);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 9999;
            padding: 1rem;
        }

        .modal-content {
            background: var(--card);
            border-radius: var(--radius);
            max-width: 500px;
            width: 100%;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            border: 2px solid var(--border);
        }

        .modal-header {
            padding: 1.5rem 2rem;
            border-bottom: 2px solid var(--accent-yellow);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-header h3 {
            margin: 0;
            color: var(--main-green);
            font-size: 1.25rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .modal-close {
            background: none;
            border: none;
            font-size: 2rem;
            color: var(--muted-foreground);
            cursor: pointer;
            line-height: 1;
            padding: 0;
            width: 30px;
            height: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: var(--transition);
        }

        .modal-close:hover {
            color: var(--main-green);
        }

        .modal-body {
            padding: 2rem;
        }

        .photo-preview-container {
            width: 100%;
            max-height: 300px;
            overflow: hidden;
            border-radius: var(--radius);
            border: 2px solid var(--border);
            margin-bottom: 1.5rem;
            background: var(--secondary-background);
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .photo-preview-container img {
            width: 100%;
            height: auto;
            max-height: 300px;
            object-fit: contain;
        }

        .modal-text {
            text-align: center;
            color: var(--text-black);
            font-size: 1.1rem;
            margin: 0;
        }

        .modal-footer {
            padding: 1.5rem 2rem;
            border-top: 1px solid var(--border);
            display: flex;
            gap: 1rem;
            justify-content: flex-end;
        }

        .btn-modal-cancel,
        .btn-modal-confirm {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: var(--radius);
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            transition: var(--transition);
        }

        .btn-modal-cancel {
            background: var(--muted);
            color: var(--main-green);
        }

        .btn-modal-cancel:hover {
            background: var(--secondary);
        }

        .btn-modal-confirm {
            background: var(--primary);
            color: var(--text-white);
            box-shadow: var(--shadow-md);
        }

        .btn-modal-confirm:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-hover);
        }

        .btn-modal-confirm:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }

        .camera-overlay {
            position: absolute;
            bottom: 5px;
            right: 5px;
            background: var(--primary);
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: var(--transition);
            box-shadow: 0 2px 8px rgba(0, 85, 45, 0.3);
            z-index: 2;
        }

        .camera-overlay:hover {
            background: var(--accent-text);
            transform: scale(1.1);
            box-shadow: var(--shadow-md);
        }

        .camera-overlay i {
            color: white;
            font-size: 18px;
        }

        .profile-initials {
            width: 100%;
            height: 100%;
            background: var(--main-green);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3.5rem;
            font-weight: 700;
            color: var(--text-white);
            font-family: 'Montserrat', sans-serif;
            user-select: none;
        }

        .reviewer-avatar-initials {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            background: var(--main-green);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.1rem;
            font-weight: 700;
            color: var(--text-white);
            font-family: 'Montserrat', sans-serif;
            border: 2px solid var(--border);
            flex-shrink: 0;
        }

        @media (max-width: 480px) {
            .profile-initials {
                font-size: 2.5rem;
            }
            
            .reviewer-avatar-initials {
                font-size: 0.95rem;
            }

            .modal-content {
                margin: 1rem;
            }

            .modal-footer {
                flex-direction: column;
            }

            .btn-modal-cancel,
            .btn-modal-confirm {
                width: 100%;
                justify-content: center;
            }
        }
    </style>
</body>
</html>