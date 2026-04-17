<?php
date_default_timezone_set('Asia/Jakarta');
require 'config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit();
}

$today = date('Y-m-d');

// Query untuk mengambil data staff beserta statistik hari ini
$query = "
    SELECT 
        u.id,
        u.nama_staff,
        u.username,
        u.role,
        (SELECT COUNT(*) FROM permissions p 
         WHERE (TRIM(p.staff_name) = TRIM(u.nama_staff) OR TRIM(p.staff_name) = TRIM(u.username)) 
         AND p.status = 'Approved' 
         AND DATE(p.created_at) = ?) as total_izin,
        (SELECT COUNT(*) FROM permissions p 
         WHERE (TRIM(p.staff_name) = TRIM(u.nama_staff) OR TRIM(p.staff_name) = TRIM(u.username)) 
         AND p.status = 'Approved' 
         AND DATE(p.created_at) = ?
         AND p.end_time IS NOT NULL 
         AND p.end_time != '0000-00-00 00:00:00'
         AND TIME_TO_SEC(TIMEDIFF(p.end_time, p.start_time)) >= 960) as total_telat,
        (SELECT MAX(IF(p.end_time IS NULL OR p.end_time = '0000-00-00 00:00:00', 
                      UNIX_TIMESTAMP(p.start_time), 
                      UNIX_TIMESTAMP(IFNULL(p.end_time, p.start_time)))) 
         FROM permissions p 
         WHERE (TRIM(p.staff_name) = TRIM(u.nama_staff) OR TRIM(p.staff_name) = TRIM(u.username))
         AND DATE(p.created_at) = ?) as last_activity,
        EXISTS (SELECT 1 FROM permissions p 
                WHERE (TRIM(p.staff_name) = TRIM(u.nama_staff) OR TRIM(p.staff_name) = TRIM(u.username))
                AND p.status = 'Approved' 
                AND (p.end_time IS NULL OR p.end_time = '0000-00-00 00:00:00')
                AND DATE(p.created_at) = ?) as sedang_keluar
    FROM users u
    ORDER BY u.nama_staff
";

$stmt = $conn->prepare($query);
if (!$stmt) {
    echo json_encode(['success' => false, 'message' => 'Prepare error: ' . $conn->error]);
    exit();
}

$stmt->bind_param("ssss", $today, $today, $today, $today);
$stmt->execute();
$result = $stmt->get_result();

$staff_data = [];
while ($row = $result->fetch_assoc()) {
    $staff_data[] = [
        'staff_name'    => $row['nama_staff'],
        'username'      => $row['username'],
        'role'          => $row['role'],
        'total_izin'    => (int)$row['total_izin'],
        'total_telat'   => (int)$row['total_telat'],
        'sedang_keluar' => (bool)$row['sedang_keluar'],
        'last_activity' => (int)$row['last_activity'] * 1000 // milidetik
    ];
}
$stmt->close();

// Urutkan: sedang keluar di atas, lalu berdasarkan last_activity descending
usort($staff_data, function($a, $b) {
    if ($a['sedang_keluar'] && !$b['sedang_keluar']) return -1;
    if (!$a['sedang_keluar'] && $b['sedang_keluar']) return 1;
    return $b['last_activity'] - $a['last_activity'];
});

echo json_encode(['success' => true, 'data' => $staff_data]);
?>