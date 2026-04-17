<?php
date_default_timezone_set('Asia/Jakarta');
session_start();
require 'config.php';

// Set JSON response header
header('Content-Type: application/json');

// Check authentication
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit();
}

// Validate CSRF token
if (function_exists('validateCSRFToken') && !validateCSRFToken($_POST['csrf_token'] ?? '')) {
    echo json_encode(['success' => false, 'message' => 'Token keamanan tidak valid']);
    exit();
}

// Only POST method allowed
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

$type = isset($_POST['type']) ? trim($_POST['type']) : '';
$user_id = $_SESSION['user_id'];

// Get user data
$stmt = $conn->prepare("SELECT username, nama_staff, role FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if (!$user) {
    echo json_encode(['success' => false, 'message' => 'User not found']);
    exit();
}

// Clean staff name
$staff_name = trim(!empty($user['nama_staff']) ? $user['nama_staff'] : strtoupper($user['username']));
$role = $user['role'];
$today = date('Y-m-d');

// --- Get global daily limit from role_limits (role = 'GLOBAL') ---
$daily_limit = 4; // default
$stmt = $conn->prepare("SELECT max_out FROM role_limits WHERE role = 'GLOBAL'");
$stmt->execute();
$result = $stmt->get_result();
if ($row = $result->fetch_assoc()) {
    $daily_limit = $row['max_out'];
}
$stmt->close();

// Handle "Izin Keluar"
if ($type === 'keluar') {
    // 1. Check per-user daily quota
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM permissions WHERE TRIM(staff_name) = ? AND status = 'Approved' AND DATE(created_at) = ?");
    $stmt->bind_param("ss", $staff_name, $today);
    $stmt->execute();
    $used = $stmt->get_result()->fetch_assoc()['total'];
    if ($used >= $daily_limit) {
        echo json_encode(['success' => false, 'message' => "Kuota izin harian Anda sudah habis ($daily_limit x)"]);
        exit();
    }

    // 2. Check if already out (no active permit)
    $stmt = $conn->prepare("SELECT id FROM permissions WHERE TRIM(staff_name) = ? AND role = ? AND (end_time IS NULL OR end_time = '0000-00-00 00:00:00' OR end_time = '') AND status = 'Approved'");
    $stmt->bind_param("ss", $staff_name, $role);
    $stmt->execute();
    if ($stmt->get_result()->fetch_assoc()) {
        echo json_encode(['success' => false, 'message' => 'Anda sudah sedang izin keluar']);
        exit();
    }

    // 3. Check role concurrent limit
    $stmt = $conn->prepare("SELECT max_out FROM role_limits WHERE role = ?");
    $stmt->bind_param("s", $role);
    $stmt->execute();
    $limit_row = $stmt->get_result()->fetch_assoc();
    $max_out = $limit_row ? intval($limit_row['max_out']) : 0;
    if ($max_out > 0) {
        $stmt = $conn->prepare("SELECT COUNT(*) as total FROM permissions WHERE role = ? AND status = 'Approved' AND (end_time IS NULL OR end_time = '0000-00-00 00:00:00' OR end_time = '')");
        $stmt->bind_param("s", $role);
        $stmt->execute();
        $count_out = $stmt->get_result()->fetch_assoc()['total'];
        if ($count_out >= $max_out) {
            echo json_encode(['success' => false, 'message' => "Batas maksimal izin keluar untuk role $role sudah tercapai ($max_out orang)"]);
            exit();
        }
    }

    // Insert new permission
    $now = date('Y-m-d H:i:s');
    $stmt = $conn->prepare("INSERT INTO permissions (staff_name, role, start_time, end_time, status, created_at) VALUES (?, ?, ?, NULL, 'Approved', ?)");
    $stmt->bind_param("ssss", $staff_name, $role, $now, $now);
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Izin keluar berhasil dicatat']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Gagal: ' . $conn->error]);
    }
    $stmt->close();
}

// Handle "Kembali Masuk"
elseif ($type === 'masuk') {
    // Find active permission
    $stmt = $conn->prepare("SELECT id, start_time FROM permissions WHERE TRIM(staff_name) = ? AND role = ? AND (end_time IS NULL OR end_time = '0000-00-00 00:00:00' OR end_time = '') ORDER BY start_time DESC LIMIT 1");
    $stmt->bind_param("ss", $staff_name, $role);
    $stmt->execute();
    $permission = $stmt->get_result()->fetch_assoc();

    if (!$permission) {
        echo json_encode(['success' => false, 'message' => 'Tidak ada izin keluar yang aktif']);
        exit();
    }

    $perm_id = $permission['id'];
    $start_time = $permission['start_time'];

    // Calculate duration
    $start = new DateTime($start_time, new DateTimeZone('Asia/Jakarta'));
    $end = new DateTime('now', new DateTimeZone('Asia/Jakarta'));
    $diff = $start->diff($end);
    $total_seconds = ($diff->d * 86400) + ($diff->h * 3600) + ($diff->i * 60) + $diff->s;
    $durasi = sprintf('%02d:%02d:%02d', floor($total_seconds / 3600), floor(($total_seconds % 3600) / 60), $total_seconds % 60);

    // Determine status (960 seconds = 16 minutes threshold)
    $keterangan = ($total_seconds >= 960) ? '🚨 Telat Masuk' : '✅ Tepat Waktu';

    // Update permission with end time
    $end_time = date('Y-m-d H:i:s');
    $stmt = $conn->prepare("UPDATE permissions SET end_time = ?, durasi = ?, keterangan = ? WHERE id = ?");
    $stmt->bind_param("sssi", $end_time, $durasi, $keterangan, $perm_id);
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Kembali masuk berhasil dicatat']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Gagal: ' . $conn->error]);
    }
    $stmt->close();
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid type']);
}
?>