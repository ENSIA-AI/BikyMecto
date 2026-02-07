<?php
// Disable error display to prevent breaking JSON responses
ini_set('display_errors', 0);
error_reporting(E_ALL);

$host = "localhost";
$db   = "bikemectodb"; 
$user = "root";                
$pass = "";                    

// Suppress connection warnings
$conn = @new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    // Log error instead of displaying it
    error_log("Database connection failed: " . $conn->connect_error);
    
    // If this is an AJAX request, return JSON error
    if (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false) {
        header('Content-Type: application/json');
        http_response_code(503);
        echo json_encode([
            'success' => false,
            'message' => 'Database service is currently unavailable. Please ensure MySQL is running.'
        ]);
        exit();
    }
    
    // Otherwise die silently
    die("Database connection error. Please contact support.");
}

$conn->set_charset("utf8");
?>