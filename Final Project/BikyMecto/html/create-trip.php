<?php
session_start();
// create-trip.php: Page for users to create a new trip. Only accessible if logged in and has an active bike rental. Validates all input and saves to database.
// Check if user is logged in
$is_logged_in = isset($_SESSION['user_id']) && isset($_SESSION['username']);

if (!$is_logged_in) {
    $_SESSION['redirect_after_login'] = 'create-trip.php';
    $_SESSION['login_message'] = 'Please log in to create a trip';
}

$logged_in_user_id = $is_logged_in ? $_SESSION['user_id'] : null;
$logged_in_username = $is_logged_in ? $_SESSION['username'] : null;

include "../php/db.php";
include "../php/check_bike_rental.php";

// Check if user has an active bike rental (only check if logged in)
$has_rental = false;
if ($is_logged_in) {
    $has_rental = hasActiveBikeRental($conn, $logged_in_user_id);
}

// Validation Functions
function validateName($name) {
    return preg_match('/^[A-Za-z\s]+$/', $name);
}

function validateAge($age) {
    return is_numeric($age) && $age >= 16 && $age <= 100;
}

function validatePhone($phone) {
    $cleaned = str_replace(' ', '', $phone);
    return preg_match('/^(05|06|07)\d{8}$/', $cleaned);
}

function validateDate($date) {
    if (!preg_match('/^\d{2}\/\d{2}\/\d{4}$/', $date)) {
        return ['valid' => false, 'message' => 'Invalid date format. Use MM/DD/YYYY'];
    }
    
    list($month, $day, $year) = explode('/', $date);
    $month = (int)$month;
    $day = (int)$day;
    $year = (int)$year;
    
    if ($month < 1 || $month > 12) {
        return ['valid' => false, 'message' => 'Invalid month (must be 01-12)'];
    }
    
    $daysInMonth = [31, 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31];
    
    $isLeapYear = ($year % 4 === 0 && $year % 100 !== 0) || ($year % 400 === 0);
    if ($isLeapYear) {
        $daysInMonth[1] = 29;
    }
    
    if ($day < 1 || $day > $daysInMonth[$month - 1]) {
        return ['valid' => false, 'message' => 'Invalid day for the selected month'];
    }
    
    if ($year < 2026 || $year > 2030) {
        return ['valid' => false, 'message' => 'Year must be between 2026 and 2030'];
    }
    
    $inputDate = mktime(0, 0, 0, $month, $day, $year);
    $today = mktime(0, 0, 0, date('m'), date('d'), date('Y'));
    
    if ($inputDate < $today) {
        return ['valid' => false, 'message' => 'Date must be in the future'];
    }
    
    return ['valid' => true];
}

function validateTime($time) {
    if (!preg_match('/^\d{2}:\d{2}\s(AM|PM)$/i', $time)) {
        return ['valid' => false, 'message' => 'Time must be in format HH:MM AM/PM'];
    }
    
    list($timePart, $period) = explode(' ', $time);
    list($hours, $minutes) = explode(':', $timePart);
    $hours = (int)$hours;
    $minutes = (int)$minutes;
    
    if ($hours < 1 || $hours > 12) {
        return ['valid' => false, 'message' => 'Hours must be between 01 and 12'];
    }
    
    if ($minutes < 0 || $minutes > 59) {
        return ['valid' => false, 'message' => 'Minutes must be between 00 and 59'];
    }
    
    return ['valid' => true];
}

function validateDuration($duration) {
    if (!preg_match('/^\d{2}:\d{2}$/', $duration)) {
        return ['valid' => false, 'message' => 'Duration must be in format HH:MM'];
    }
    
    list($hours, $minutes) = explode(':', $duration);
    $hours = (int)$hours;
    $minutes = (int)$minutes;
    
    if ($hours < 0 || $hours > 23) {
        return ['valid' => false, 'message' => 'Hours must be between 00 and 23'];
    }
    
    if ($minutes < 0 || $minutes > 59) {
        return ['valid' => false, 'message' => 'Minutes must be between 00 and 59'];
    }
    
    if ($hours == 0 && $minutes == 0) {
        return ['valid' => false, 'message' => 'Duration must be greater than 0'];
    }
    
    return ['valid' => true, 'minutes' => ($hours * 60) + $minutes];
}

function validateSpots($spots) {
    return is_numeric($spots) && $spots >= 1 && $spots <= 10;
}

// Initialize
$errors = [];
$formData = [];
$formSubmitted = false; // Track if form was submitted

// Fetch user data to pre-fill form
if ($is_logged_in) {
    try {
        $get_user = "SELECT fullname, age, phone FROM users WHERE user_id = ?";
        $stmt = $conn->prepare($get_user);
        $stmt->bind_param("i", $logged_in_user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $user_data = $result->fetch_assoc();
            $formData = [
                'name' => $user_data['fullname'] ?? '',
                'age' => $user_data['age'] ?? '',
                'phone' => $user_data['phone'] ?? '',
                'position' => '',
                'destination' => '',
                'date' => '',
                'time' => '',
                'duration' => '',
                'spots' => '',
                'conditions' => ''
            ];
        }
        $stmt->close();
    } catch (Exception $e) {
        $formData = [
            'name' => '', 'age' => '', 'phone' => '', 'position' => '',
            'destination' => '', 'date' => '', 'time' => '',
            'duration' => '', 'spots' => '', 'conditions' => ''
        ];
    }
} else {
    $formData = [
        'name' => '', 'age' => '', 'phone' => '', 'position' => '',
        'destination' => '', 'date' => '', 'time' => '',
        'duration' => '', 'spots' => '', 'conditions' => ''
    ];
}

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formSubmitted = true; // Mark that form was submitted
    
    if (!$is_logged_in) {
        $_SESSION['redirect_after_login'] = 'create-trip.php';
        $_SESSION['login_message'] = 'Please log in to create a trip';
        header('Location: NewestLogIn.html');
        exit();
    }
    
    // CHECK: User must have an active bike rental to create a trip
    if (!$has_rental) {
        $_SESSION['error_message'] = '❌ You must rent a bike before creating a trip! Please rent a bike from our services first.';
        header('Location: create-trip.php');
        exit();
    }
    
    // Get form data
    $formData = [
        'name' => trim($_POST['name'] ?? ''),
        'age' => trim($_POST['age'] ?? ''),
        'phone' => trim($_POST['phone'] ?? ''),
        'position' => trim($_POST['position'] ?? ''),
        'destination' => trim($_POST['destination'] ?? ''),
        'date' => trim($_POST['date'] ?? ''),
        'time' => trim($_POST['time'] ?? ''),
        'duration' => trim($_POST['duration'] ?? ''),
        'spots' => trim($_POST['spots'] ?? ''),
        'conditions' => trim($_POST['conditions'] ?? '')
    ];
    
    // Validate all fields
    if (empty($formData['name'])) {
        $errors['name'] = 'Name is required';
    } elseif (!validateName($formData['name'])) {
        $errors['name'] = 'Name must contain only letters';
    }
    
    if (empty($formData['age'])) {
        $errors['age'] = 'Age is required';
    } elseif (!validateAge($formData['age'])) {
        $errors['age'] = 'Age must be between 16 and 100';
    }
    
    if (empty($formData['phone'])) {
        $errors['phone'] = 'Phone number is required';
    } elseif (!validatePhone($formData['phone'])) {
        $errors['phone'] = 'Phone must start with 05, 06 or 07 and be 10 digits';
    }
    
    if (empty($formData['position'])) {
        $errors['position'] = 'Starting point is required';
    }
    
    if (empty($formData['destination'])) {
        $errors['destination'] = 'Destination is required';
    }
    
    if (empty($formData['date'])) {
        $errors['date'] = 'Date is required';
    } else {
        $dateValidation = validateDate($formData['date']);
        if (!$dateValidation['valid']) {
            $errors['date'] = $dateValidation['message'];
        }
    }
    
    if (empty($formData['time'])) {
        $errors['time'] = 'Time is required';
    } else {
        $timeValidation = validateTime($formData['time']);
        if (!$timeValidation['valid']) {
            $errors['time'] = $timeValidation['message'];
        }
    }
    
    if (empty($formData['duration'])) {
        $errors['duration'] = 'Duration is required';
    } else {
        $durationValidation = validateDuration($formData['duration']);
        if (!$durationValidation['valid']) {
            $errors['duration'] = $durationValidation['message'];
        } else {
            $duration_minutes = $durationValidation['minutes'];
        }
    }
    
    if (empty($formData['spots'])) {
        $errors['spots'] = 'Available spots is required';
    } elseif (!validateSpots($formData['spots'])) {
        $errors['spots'] = 'Spots must be between 1 and 10';
    }
    
    if (empty($formData['conditions'])) {
        $errors['conditions'] = 'Please describe conditions';
    }
    
    // If no errors, save to database
    if (empty($errors)) {
        $clean_phone = str_replace(' ', '', $formData['phone']);
        
        list($month, $day, $year) = explode('/', $formData['date']);
        $formatted_date = sprintf('%04d-%02d-%02d', $year, $month, $day);
        
        $formatted_time = date("H:i:s", strtotime($formData['time']));
        $trip_date_time = $formatted_date . ' ' . $formatted_time;
        
        if (strtotime($trip_date_time) <= time()) {
            $errors['date'] = 'Trip date and time must be in the future';
        } else {
            $title = "Trip from " . substr($formData['position'], 0, 20) . " to " . substr($formData['destination'], 0, 20);
            
            try {
                $update_user = "UPDATE users SET fullname = ?, age = ?, phone = ? WHERE user_id = ?";
                $stmt = $conn->prepare($update_user);
                $stmt->bind_param("sisi", $formData['name'], $formData['age'], $clean_phone, $logged_in_user_id);
                $stmt->execute();
                $stmt->close();
                
                $sql = "INSERT INTO trips (creator_id, title, starting_point, destination, trip_date_time, 
                        duration_minutes, available_spots, `condition`, created_at) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())";
                
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("issssiss", 
                    $logged_in_user_id, 
                    $title, 
                    $formData['position'], 
                    $formData['destination'], 
                    $trip_date_time, 
                    $duration_minutes, 
                    $formData['spots'], 
                    $formData['conditions']
                );
                
                if ($stmt->execute()) {
                    $_SESSION['success_message'] = 'Trip created successfully! Your ride is now visible to others.';
                    $_SESSION['new_trip_id'] = $conn->insert_id;
                    $stmt->close();
                    $conn->close();
                    header('Location: find-ride.php?success=1');
                    exit();
                } else {
                    throw new Exception($conn->error);
                }
                
            } catch (Exception $e) {
                $_SESSION['error_message'] = 'Error creating trip: ' . $e->getMessage();
            } finally {
                if (isset($stmt)) $stmt->close();
                if (isset($conn)) $conn->close();
            }
        }
    }
}

$general_error = '';
if (isset($_SESSION['error_message'])) {
    $general_error = $_SESSION['error_message'];
    unset($_SESSION['error_message']);
}

// Format phone for display
if (!empty($formData['phone']) && strlen($formData['phone']) == 10) {
    $formData['phone'] = substr($formData['phone'], 0, 2) . ' ' . 
                         substr($formData['phone'], 2, 2) . ' ' . 
                         substr($formData['phone'], 4, 2) . ' ' . 
                         substr($formData['phone'], 6, 2) . ' ' . 
                         substr($formData['phone'], 8, 2);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Create Trip - BikyMecto</title>

  <link rel="icon" href="../assets/icons/Abstract_Green.png" type="image/png">
  
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined" />
  <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,400,0,0&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Alata&family=Montserrat:ital,wght@0,700;0,800;1,700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />

  <link rel="stylesheet" href="../css/NavBar.css"> 
  <link rel="stylesheet" href="../css/Footer.css">
  <link rel="stylesheet" href="../css/style.css">
  <link rel="stylesheet" href="../css/create-trip.css">
  <link rel="stylesheet" href="../css/loading.css">
  
  <style>
    .error-banner {
        background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
        color: white;
        padding: 20px;
        margin: 20px auto;
        max-width: 1200px;
        border-radius: 10px;
        text-align: center;
        box-shadow: 0 4px 15px rgba(231, 76, 60, 0.3);
        animation: slideInDown 0.5s ease-out;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
    }

    @keyframes slideInDown {
        from { opacity: 0; transform: translateY(-30px); }
        to { opacity: 1; transform: translateY(0); }
    }
    
    /* Only show error styling when form is submitted */
    .input-group.error input {
      border-color: #e74c3c !important;
      background-color: #fff5f5 !important;
    }
    
    .input-group small {
      display: block;
      margin-top: 5px;
      font-size: 12px;
      color: #666;
    }
    
    .input-group.error small {
      color: #e74c3c !important;
      font-weight: 500;
    }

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
        from { opacity: 0; }
        to { opacity: 1; }
    }

    @keyframes slideUp {
        from { opacity: 0; transform: translateY(30px); }
        to { opacity: 1; transform: translateY(0); }
    }

    body.login-required .Create {
        filter: blur(5px);
        pointer-events: none;
    }
  </style>
</head>
<body <?= !$is_logged_in ? 'class="login-required"' : '' ?>>
  
  <!-- RENTAL CHECK MODAL -->
  <style>
  .rental-required-overlay {
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: rgba(0, 0, 0, 0.85);
      z-index: 9999;
      display: flex;
      align-items: center;
      justify-content: center;
      animation: fadeIn 0.3s ease;
  }

  .rental-required-card {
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

  .rental-required-card .bike-icon {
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

  .rental-required-card .bike-icon i {
      font-size: 45px;
      color: white;
  }

  .rental-required-card h2 {
      color: #e74c3c;
      margin-bottom: 15px;
      font-size: 28px;
      font-weight: 800;
      font-family: 'Montserrat', sans-serif;
  }

  .rental-required-card .message {
      color: #333;
      margin-bottom: 30px;
      font-size: 16px;
      line-height: 1.6;
      font-family: 'Alata', sans-serif;
  }

  .rental-required-card .message strong {
      color: #e74c3c;
      font-weight: 600;
  }

  .info-box {
      background: #fff5f5;
      border: 2px solid #ffcdd2;
      border-radius: 12px;
      padding: 20px;
      margin-bottom: 25px;
      text-align: left;
  }

  .info-box .info-item {
      display: flex;
      align-items: center;
      gap: 12px;
      margin-bottom: 12px;
      font-size: 14px;
      color: #555;
  }

  .info-box .info-item:last-child {
      margin-bottom: 0;
  }

  .info-box .info-item i {
      color: #e74c3c;
      font-size: 20px;
      flex-shrink: 0;
  }

  .button-group {
      display: flex;
      gap: 12px;
      justify-content: center;
      margin-top: 25px;
  }

  .btn-rent-now {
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

  .btn-rent-now:hover {
      transform: translateY(-2px);
      box-shadow: 0 6px 20px rgba(0, 85, 45, 0.4);
  }

  .btn-go-back {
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

  .btn-go-back:hover {
      background: var(--accent-yellow);
      transform: translateY(-2px);
  }

  @media (max-width: 600px) {
      .rental-required-card {
          padding: 30px 20px;
          width: 95%;
      }
      
      .rental-required-card h2 {
          font-size: 24px;
      }
      
      .button-group {
          flex-direction: column;
      }
      
      .btn-rent-now, .btn-go-back {
          width: 100%;
      }
  }
  </style>

  <?php if (!$has_rental && $is_logged_in): ?>
  <div class="rental-required-overlay" id="rentalModal">
      <div class="rental-required-card">
          <div class="bike-icon">
              <i class="fa-solid fa-bicycle"></i>
          </div>
          
          <h2>🚫 Bike Rental Required</h2>
          
          <p class="message">
              You must have an <strong>active bike rental</strong> to create a trip.
          </p>
          
          <div class="info-box">
              <div class="info-item">
                  <i class="fa-solid fa-circle-exclamation"></i>
                  <span>No active bike rental found in your account</span>
              </div>
              <div class="info-item">
                  <i class="fa-solid fa-bicycle"></i>
                  <span>Rent a bike to start creating trips</span>
              </div>
              <div class="info-item">
                  <i class="fa-solid fa-clock"></i>
                  <span>Takes less than 2 minutes to rent a bike</span>
              </div>
          </div>
          
          <div class="button-group">
              <button class="btn-rent-now" onclick="window.location.href='services.html'">
                  <i class="fa-solid fa-bicycle"></i> Rent a Bike Now
              </button>
              <button class="btn-go-back" onclick="window.location.href='find-ride.php'">
                  Go Back
              </button>
          </div>
      </div>
  </div>

  <script>
  // Prevent form submission when rental modal is shown
  document.addEventListener('DOMContentLoaded', function() {
      const modal = document.getElementById('rentalModal');
      if (modal) {
          // Disable all form inputs
          const forms = document.querySelectorAll('form');
          forms.forEach(form => {
              const inputs = form.querySelectorAll('input, textarea, select, button[type="submit"]');
              inputs.forEach(input => {
                  input.disabled = true;
                  input.style.opacity = '0.5';
                  input.style.cursor = 'not-allowed';
              });
          });
          
          // Prevent any clicks outside modal
          modal.addEventListener('click', function(e) {
              if (e.target === modal) {
                  e.preventDefault();
                  e.stopPropagation();
              }
          });
      }
  });
  </script>
  <?php endif; ?>
  <!-- END RENTAL CHECK MODAL -->
  
  <?php if (!$is_logged_in): ?>
  <div class="login-required-overlay">
    <div class="login-required-card">
      <div class="lock-icon">
        <i class="fas fa-lock"></i>
      </div>
      
      <h2>Access Restricted</h2>
      <p class="subtitle">To create a trip, you need to complete two simple steps</p>
      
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
          <div class="loading-text">Creating your trip...</div>
      </div>
  </div>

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

  <section class="Create">
    <h1>Create a New Trip</h1>
    <p>Share your journey details and find co-riders for your adventure!</p>
    
    <?php if (!empty($general_error)): ?>
    <div class="error-banner">
        <i class="fas fa-exclamation-circle"></i>
        <strong><?= htmlspecialchars($general_error) ?></strong>
    </div>
    <?php endif; ?>
    
    <div class="Create-Information-Card">
      <form action="create-trip.php" method="POST" id="tripForm">
        <h2>Your Information</h2>
        <div class="row">
          <div class="input-group <?= ($formSubmitted && isset($errors['name'])) ? 'error' : '' ?>">
            <label for="name" class="icon-label"><span class="material-symbols-outlined">person</span> Your Name</label>
            <input type="text" id="name" name="name" placeholder="John Doe" value="<?= htmlspecialchars($formData['name'] ?? '') ?>" <?= $is_logged_in ? 'readonly style="background-color: #f5f5f5; cursor: not-allowed;"' : 'disabled' ?>>
            <small><?= ($formSubmitted && isset($errors['name'])) ? $errors['name'] : ($is_logged_in ? 'Your name is automatically filled from your account' : '') ?></small>
          </div>
          
          <div class="input-group <?= ($formSubmitted && isset($errors['age'])) ? 'error' : '' ?>">
            <label for="age" class="icon-label"><span class="material-symbols-outlined">calendar_today</span> Age</label>
            <input type="number" id="age" name="age" placeholder="25" min="16" max="100" value="<?= htmlspecialchars($formData['age'] ?? '') ?>" <?= !$is_logged_in ? 'disabled' : '' ?>>
            <small><?= ($formSubmitted && isset($errors['age'])) ? $errors['age'] : '' ?></small>
          </div>
        </div>
        
        <div class="input-group phone <?= ($formSubmitted && isset($errors['phone'])) ? 'error' : '' ?>">
          <label for="phone" class="icon-label"><span class="material-symbols-outlined">phone</span> Phone Number (Hidden until request accepted)</label>
          <input type="tel" id="phone" name="phone" placeholder="05 12 34 56 78" value="<?= htmlspecialchars($formData['phone'] ?? '') ?>" <?= !$is_logged_in ? 'disabled' : '' ?>>
          <small><?= ($formSubmitted && isset($errors['phone'])) ? $errors['phone'] : 'Your phone number will only be visible to riders you accept' ?></small>
        </div>
        
        <h2>Trip Details</h2>
        <div class="input-group <?= ($formSubmitted && isset($errors['position'])) ? 'error' : '' ?>">
          <label for="position" class="icon-label"><span class="material-symbols-outlined">location_on</span> Starting Point</label>
          <input type="text" id="position" name="position" placeholder="Bab Ezzouar" value="<?= htmlspecialchars($formData['position'] ?? '') ?>" <?= !$is_logged_in ? 'disabled' : '' ?>>
          <small><?= ($formSubmitted && isset($errors['position'])) ? $errors['position'] : '' ?></small>
        </div>
        
        <div class="input-group <?= ($formSubmitted && isset($errors['destination'])) ? 'error' : '' ?>">
          <label for="destination" class="icon-label"><span class="material-symbols-outlined">flag</span> Destination</label>
          <input type="text" id="destination" name="destination" placeholder="Algiers Center" value="<?= htmlspecialchars($formData['destination'] ?? '') ?>" <?= !$is_logged_in ? 'disabled' : '' ?>>
          <small><?= ($formSubmitted && isset($errors['destination'])) ? $errors['destination'] : '' ?></small>
        </div>

        <div class="row">
          <div class="input-group <?= ($formSubmitted && isset($errors['date'])) ? 'error' : '' ?>">
            <label for="date" class="icon-label"><span class="material-symbols-outlined">calendar_month</span> Date</label>
            <input type="text" id="date" name="date" placeholder="MM/DD/YYYY" value="<?= htmlspecialchars($formData['date'] ?? '') ?>" <?= !$is_logged_in ? 'disabled' : '' ?>>
            <small><?= ($formSubmitted && isset($errors['date'])) ? $errors['date'] : '' ?></small>
          </div>

          <div class="input-group <?= ($formSubmitted && isset($errors['time'])) ? 'error' : '' ?>">
            <label for="time" class="icon-label"><span class="material-symbols-outlined">schedule</span> Time</label>
            <input type="text" id="time" name="time" placeholder="08:00 AM" value="<?= htmlspecialchars($formData['time'] ?? '') ?>" <?= !$is_logged_in ? 'disabled' : '' ?>>
            <small><?= ($formSubmitted && isset($errors['time'])) ? $errors['time'] : '' ?></small>
          </div>
        </div>

        <div class="row">
          <div class="input-group <?= ($formSubmitted && isset($errors['duration'])) ? 'error' : '' ?>">
            <label for="duration" class="icon-label"><span class="material-symbols-outlined">schedule</span> Estimated Duration</label>
            <input type="text" id="duration" name="duration" placeholder="01:30" value="<?= htmlspecialchars($formData['duration'] ?? '') ?>" <?= !$is_logged_in ? 'disabled' : '' ?>>
            <small><?= ($formSubmitted && isset($errors['duration'])) ? $errors['duration'] : 'Format: HH:MM (e.g., 01:30 for 1h 30min)' ?></small>
          </div>

          <div class="input-group <?= ($formSubmitted && isset($errors['spots'])) ? 'error' : '' ?>">
            <label for="spots" class="icon-label"><span class="material-symbols-outlined">group</span> Available Spots</label>
            <input type="number" id="spots" name="spots" placeholder="3" min="1" max="10" value="<?= htmlspecialchars($formData['spots'] ?? '') ?>" <?= !$is_logged_in ? 'disabled' : '' ?>>
            <small><?= ($formSubmitted && isset($errors['spots'])) ? $errors['spots'] : '' ?></small>
          </div>
        </div>

        <div class="input-group <?= ($formSubmitted && isset($errors['conditions'])) ? 'error' : '' ?>">
          <label for="conditions" class="icon-label"><span class="material-symbols-outlined">info</span> Conditions & Requirements</label>
          <input type="text" id="conditions" name="conditions" placeholder="E.g., No smoking • Helmet required • Moderate pace" value="<?= htmlspecialchars($formData['conditions'] ?? '') ?>" <?= !$is_logged_in ? 'disabled' : '' ?>>
          <small><?= ($formSubmitted && isset($errors['conditions'])) ? $errors['conditions'] : 'Describe your riding pace, skill level requirements, and any special conditions' ?></small>
        </div>

        <div class="privacyInformation">
          <h4>Privacy Information</h4>
          <ul class="pInfos">
            <li>Your phone number remains private until you accept a rider's request</li>
            <li>You can review each rider's profile before accepting</li>
            <li>All riders are verified through our platform</li>
            <li>You can cancel the trip at any time before departure</li>
          </ul>
        </div>
        
        <div class="buttons">
          <?php if ($is_logged_in): ?>
          <button type="submit" class="create">
            <span class="material-symbols-outlined" style="font-size: 20px; vertical-align: middle;">add_circle</span>
            Create Trip
          </button>
          
          <button type="button" class="cancel" onclick="if(confirm('Are you sure you want to cancel? All entered data will be lost.')) window.location.href='find-ride.php';">Cancel</button>
          <?php else: ?>
          <a href="NewestLogIn.html" class="create" style="text-decoration: none; display: inline-block; text-align: center;">
            <span class="material-symbols-outlined" style="font-size: 20px; vertical-align: middle;">login</span>
            Login to Create Trip
          </a>
          
          <a href="find-ride.php" class="cancel" style="text-decoration: none; display: inline-block; text-align: center;">Browse Rides</a>
          <?php endif; ?>
        </div>
      </form>
    </div>
  </section>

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
                    <li><a href="./find-ride.php">Co-Op Rides</a></li>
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
<script src="../js/script-create.js"></script>

<script>
setTimeout(function() {
    const errorBanner = document.querySelector('.error-banner');
    if (errorBanner) {
        errorBanner.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
        errorBanner.style.opacity = '0';
        errorBanner.style.transform = 'translateY(-30px)';
        setTimeout(() => errorBanner.remove(), 500);
    }
}, 5000);

<?php if ($is_logged_in): ?>
document.querySelector('form').addEventListener('submit', function() {
    const loadingOverlay = document.getElementById('loading-overlay');
    if (loadingOverlay) {
        loadingOverlay.classList.add('active');
    }
});
<?php endif; ?>
</script>
</body>
</html>