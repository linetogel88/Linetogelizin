<?php
date_default_timezone_set('Asia/Jakarta');
require 'config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit();
}

$staff_name = isset($_GET['staff']) ? trim($_GET['staff']) : '';
$date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');

if (empty($staff_name)) {
    echo json_encode(['success' => false, 'message' => 'Staff name required']);
    exit();
}

// Validasi format tanggal
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    echo json_encode(['success' => false, 'message' => 'Invalid date format']);
    exit();
}

// Ambil semua izin staff untuk tanggal tertentu
$query = "SELECT 
    p.id, 
    p.staff_name, 
    p.role, 
    p.start_time, 
    p.end_time, 
    p.status, 
    p.created_at, 
    p.durasi, 
    p.keterangan, 
    u.username,
    (SELECT COUNT(*) FROM permissions p2 
     WHERE (TRIM(p2.staff_name) = TRIM(p.staff_name) OR TRIM(p2.staff_name) = TRIM(u.username))
     AND p2.status = 'Approved' 
     AND DATE(p2.created_at) = DATE(p.created_at)) as total_staff
FROM permissions p 
LEFT JOIN users u ON p.staff_name = u.nama_staff OR p.staff_name = u.username 
WHERE (TRIM(p.staff_name) = ? OR TRIM(p.staff_name) = ?) 
AND p.status != 'Rejected' 
AND DATE(p.created_at) = ?
ORDER BY p.created_at DESC";

$stmt = $conn->prepare($query);
if (!$stmt) {
    echo json_encode(['success' => false, 'message' => 'Prepare error: ' . $conn->error]);
    exit();
}

$stmt->bind_param("sss", $staff_name, $staff_name, $date);
$stmt->execute();
$result = $stmt->get_result();

$data = [];
while ($row = $result->fetch_assoc()) {
    $start = new DateTime($row['start_time'], new DateTimeZone('Asia/Jakarta'));
    $is_live = ($row['status'] == 'Approved' && (empty($row['end_time']) || $row['end_time'] == '0000-00-00 00:00:00'));
    
    $tanggal = date('d M Y', strtotime($row['created_at']));
    $jam_keluar = date('H:i:s', strtotime($row['start_time']));
    
    if ($is_live) {
        $jam_masuk = '<span style="color:#f87171;">SEDANG KELUAR</span>';
        $durasi = '<span class="live-duration" data-start="'.(strtotime($row['start_time'])*1000).'">00:00:00</span>';
        $keterangan = '<span class="status-badge live">🔴 SEDANG KELUAR</span>';
    } else {
        $jam_masuk = !empty($row['end_time']) && $row['end_time'] != '0000-00-00 00:00:00' ? date('H:i:s', strtotime($row['end_time'])) : '-';
        $durasi = $row['durasi'] ?? '-';
        if ($row['status'] == 'Pending') {
            $keterangan = '<span class="status-badge pending">⏳ Pending</span>';
        } else {
            // Hitung durasi dalam detik
            $total_seconds = 0;
            if (!empty($row['durasi'])) {
                $parts = explode(':', $row['durasi']);
                if (count($parts) == 3) {
                    $total_seconds = $parts[0]*3600 + $parts[1]*60 + $parts[2];
                }
            }
            $status_class = ($total_seconds >= 960) ? 'late' : 'on-time';
            $status_icon = ($total_seconds >= 960) ? '🚨' : '✅';
            $status_label = ($total_seconds >= 960) ? 'Telat' : 'Tepat Waktu';
            $keterangan = '<span class="status-badge '.$status_class.'">'.$status_icon.' '.$status_label.'</span>';
        }
    }
    
    $data[] = [
        'staff_name'   => $row['staff_name'],
        'username'     => $row['username'] ?? '',
        'role'         => $row['role'],
        'tanggal'      => $tanggal,
        'jam_keluar'   => $jam_keluar,
        'jam_masuk'    => $jam_masuk,
        'durasi'       => $durasi,
        'keterangan'   => $keterangan,
        'total_staff'  => $row['total_staff']
    ];
}
$stmt->close();

echo json_encode(['success' => true, 'data' => $data]);
?>