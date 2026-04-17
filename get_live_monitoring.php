<?php
date_default_timezone_set('Asia/Jakarta');
require 'config.php';

header('Content-Type: application/json');

// Cek login
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit();
}

// Query staff yang sedang keluar (status Approved, end_time kosong)
$query = "SELECT p.id, p.staff_name, p.role, p.start_time, p.end_time, p.status, u.username 
          FROM permissions p 
          LEFT JOIN users u ON p.staff_name = u.nama_staff OR p.staff_name = u.username 
          WHERE p.status = 'Approved' AND (p.end_time IS NULL OR p.end_time = '0000-00-00 00:00:00' OR p.end_time = '') 
          ORDER BY p.start_time DESC";
$result = $conn->query($query);

if (!$result) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $conn->error]);
    exit();
}

$data = [];
while ($row = $result->fetch_assoc()) {
    $data[] = [
        'staff_name' => $row['staff_name'],
        'role'       => $row['role'],
        'start_time' => date('H:i:s', strtotime($row['start_time'])),
        'username'   => $row['username'] ?? '',
        'start_timestamp' => strtotime($row['start_time']) * 1000
    ];
}

echo json_encode(['success' => true, 'data' => $data]);
?>