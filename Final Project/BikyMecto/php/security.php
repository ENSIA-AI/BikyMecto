<?php


// Force safer session behavior 
ini_set('session.use_only_cookies', '1');  
ini_set('session.use_strict_mode', '1');    
ini_set('session.cookie_httponly', '1');    


$IS_HTTPS = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
ini_set('session.cookie_secure', $IS_HTTPS ? '1' : '0');


ini_set('session.cookie_samesite', 'Lax');

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}


if (!isset($_SESSION['initiated'])) {
    session_regenerate_id(true);
    $_SESSION['initiated'] = true;
}


function secure_output(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}