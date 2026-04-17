<?php
date_default_timezone_set('Asia/Jakarta');

// Start session
session_start();

// Set JSON response header
header('Content-Type: application/json');

// Check if user is logged in
if (isset($_SESSION['user_id'])) {
    // Update session login time to extend session
    $_SESSION['login_time'] = time();
    
    // Optional: Regenerate session ID periodically for security
    if (!isset($_SESSION['last_regeneration']) || 
        time() - $_SESSION['last_regeneration'] > 1800) {
        session_regenerate_id(true);
        $_SESSION['last_regeneration'] = time();
    }
    
    // Return success with server time for client sync
    echo json_encode([
        'success' => true, 
        'message' => 'Session extended',
        'server_time' => time() * 1000,
        'session_id' => session_id()
    ]);
} else {
    // Session expired or not logged in
    echo json_encode([
        'success' => false, 
        'message' => 'Not logged in',
        'redirect' => 'login.php'
    ]);
}
?>