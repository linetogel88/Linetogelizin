<?php
date_default_timezone_set('Asia/Jakarta');
require 'config.php';

// Check authentication and admin
if (!isset($_SESSION['user_id'])) { 
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT role FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user_role = $stmt->get_result()->fetch_assoc()['role'] ?? '';

if ($user_role !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Forbidden']);
    exit();
}

$staff_id = intval($_GET['staff_id'] ?? 0);
if (!$staff_id) {
    echo json_encode(['success' => false, 'message' => 'Staff ID required']);
    exit();
}

// Dapatkan nama_staff dan username
$stmt = $conn->prepare("SELECT nama_staff, username FROM users WHERE id = ?");
$stmt->bind_param("i", $staff_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user) {
    echo json_encode(['success' => false, 'message' => 'Staff not found']);
    exit();
}

$nama_staff = trim($user['nama_staff']);
$username = trim($user['username']);

// Ambil izin Approved hari ini
$stmt = $conn->prepare("
    SELECT id, start_time, durasi 
    FROM permissions 
    WHERE (TRIM(staff_name) = ? OR TRIM(staff_name) = ?) 
    AND status = 'Approved' 
    AND DATE(created_at) = CURDATE()
    ORDER BY start_time DESC
");
$stmt->bind_param("ss", $nama_staff, $username);
$stmt->execute();
$result = $stmt->get_result();

$izin = [];
while ($row = $result->fetch_assoc()) {
    $izin[] = [
        'id' => $row['id'],
        'start_time' => date('H:i:s', strtotime($row['start_time'])),
        'durasi' => $row['durasi'] ?? '-'
    ];
}
$stmt->close();

echo json_encode(['success' => true, 'data' => $izin]);
?>