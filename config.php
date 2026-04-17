<?php
// ============================================
// 🔒 SECURITY & ERROR REPORTING
// ============================================

// Hide errors in production (prevent information leakage)
error_reporting(0);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

// Set timezone to Asia/Jakarta (GMT+07:00)
date_default_timezone_set('Asia/Jakarta');

// ============================================
// 🗄️ DATABASE CONFIGURATION
// ============================================

$host = "sql311.infinityfree.com";
$db_name = "if0_41217609_dbstafflinetogel";
$db_user = "if0_41217609";
$db_pass = "9PHoHKj3xXFpKOK";

// Create database connection
$conn = new mysqli($host, $db_user, $db_pass, $db_name);

// Check connection
if ($conn->connect_error) {
    // Log error (don't show details to user)
    error_log("Database connection failed: " . $conn->connect_error);
    die("Koneksi database gagal. Hubungi administrator.");
}

// Set charset to UTF-8
$conn->set_charset("utf8mb4");

// ============================================
// ⏰ SYNC TIMEZONE WITH MYSQL
// ============================================
// Set MySQL timezone to +07:00 (Asia/Jakarta) to match PHP
$conn->query("SET time_zone = '+07:00'");

// ============================================
// 🔐 SESSION CONFIGURATION
// ============================================

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Session security settings
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_secure', 0); // Set to 1 if using HTTPS

// ============================================
// 🛡️ SECURITY HEADERS
// ============================================

// Prevent clickjacking
header("X-Frame-Options: DENY");

// Prevent MIME type sniffing
header("X-Content-Type-Options: nosniff");

// XSS Protection
header("X-XSS-Protection: 1; mode=block");

// Referrer Policy
header("Referrer-Policy: strict-origin-when-cross-origin");

// ============================================
// 🔑 CSRF TOKEN FUNCTIONS
// ============================================

/**
 * Generate CSRF Token
 * @return string CSRF Token
 */
function generateCSRFToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Validate CSRF Token
 * @param string|null $token Token to validate
 * @return bool True if valid, false otherwise
 */
function validateCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && 
           hash_equals($_SESSION['csrf_token'], $token ?? '');
}

/**
 * Regenerate CSRF Token
 * @return string New CSRF Token
 */
function regenerateCSRFToken() {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf_token'];
}

// ============================================
// 📝 HELPER FUNCTIONS
// ============================================

/**
 * Sanitize Input
 * @param string $data Input data
 * @return string Sanitized data
 */
function sanitizeInput($data) {
    global $conn;
    return htmlspecialchars(strip_tags(trim($data)));
}

/**
 * Check if User is Logged In
 * @return bool True if logged in, false otherwise
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

/**
 * Require Login - Redirect if not logged in
 */
function requireLogin() {
    if (!isLoggedIn()) {
        header("Location: login.php");
        exit();
    }
}

/**
 * Update Session Login Time (for extend_session.php)
 */
function updateSessionTime() {
    if (isset($_SESSION['user_id'])) {
        $_SESSION['login_time'] = time();
    }
}

// ============================================
// 🔒 IP ACCESS CONTROL (hanya untuk halaman selain login & setting)
// ============================================

// Daftar halaman yang dikecualikan dari pengecekan IP
$excluded_pages = ['login.php', 'setting.php', 'block.php'];
$current_page = basename($_SERVER['PHP_SELF']);

if (!in_array($current_page, $excluded_pages)) {
    // Jika user sudah login dan role admin, lewati pengecekan IP
    if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
        $user_ip = $_SERVER['REMOTE_ADDR'];
        $stmt = $conn->prepare("SELECT id FROM allowed_ips WHERE ip_address = ?");
        $stmt->bind_param("s", $user_ip);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows === 0) {
            // IP tidak diizinkan, redirect ke halaman block
            header("Location: block.php");
            exit();
        }
        $stmt->close();
    }
}
?>