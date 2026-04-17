<?php
date_default_timezone_set('Asia/Jakarta');

error_reporting(0);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

require 'config.php';

if (!isset($_SESSION['user_id'])) { 
    header("Location: login.php"); 
    exit(); 
}

$user_id = $_SESSION['user_id'];

$stmt = $conn->prepare("SELECT id, username, role, nama_staff FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id); 
$stmt->execute(); 
$current_user = $stmt->get_result()->fetch_assoc();

if (!$current_user) {
    session_destroy();
    header("Location: login.php");
    exit();
}

// Tentukan filter berdasarkan parameter 'filter' atau 'date'
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'today';
$selected_date = isset($_GET['date']) ? $_GET['date'] : '';

$today = date('Y-m-d');
$yesterday = date('Y-m-d', strtotime('-1 day'));
$three_days_ago = date('Y-m-d', strtotime('-3 days'));

$date_out_of_range = false;

if (!empty($selected_date)) {
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $selected_date)) {
        if ($selected_date >= $three_days_ago && $selected_date <= $today) {
            $start_date = $selected_date;
            $end_date = $selected_date;
            $display_text = 'Tanggal: ' . date('d M Y', strtotime($selected_date));
        } else {
            $date_out_of_range = true;
            $start_date = $selected_date;
            $end_date = $selected_date;
            $display_text = 'Tanggal: ' . date('d M Y', strtotime($selected_date)) . ' (data dihapus)';
        }
    } else {
        $start_date = $today;
        $end_date = $today;
        $display_text = 'Hari Ini (' . date('d M Y') . ')';
    }
} else {
    switch ($filter) {
        case 'yesterday':
            $start_date = $yesterday;
            $end_date = $yesterday;
            $display_text = 'Riwayat Kemarin (' . date('d M Y', strtotime($yesterday)) . ')';
            break;
        case 'today':
        default:
            $start_date = $today;
            $end_date = $today;
            $display_text = 'Hari Ini (' . date('d M Y') . ')';
            break;
    }
}

// Query untuk mengambil data izin (hanya untuk fallback saat pertama load)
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
    u.username
FROM permissions p 
LEFT JOIN users u ON p.staff_name = u.nama_staff OR p.staff_name = u.username 
WHERE p.status != 'Rejected' AND DATE(p.created_at) BETWEEN ? AND ?
ORDER BY p.staff_name, p.created_at DESC";
$stmt = $conn->prepare($query);
$stmt->bind_param("ss", $start_date, $end_date);
$stmt->execute();
$result = $stmt->get_result();

$permissions = [];
$staff_info = [];

while ($row = $result->fetch_assoc()) {
    $permissions[] = $row;
    $staff = $row['staff_name'];
    
    if (!isset($staff_info[$staff])) {
        $staff_info[$staff] = [
            'total' => 0,
            'telat' => 0,
            'sedang_keluar' => false
        ];
    }
    
    $staff_info[$staff]['total']++;
    
    // Cek sedang keluar (hanya untuk hari ini)
    if (empty($selected_date) && $filter == 'today' && $row['status'] == 'Approved' && 
        (empty($row['end_time']) || $row['end_time'] == '0000-00-00 00:00:00')) {
        $staff_info[$staff]['sedang_keluar'] = true;
    }
    
    // Hitung telat berdasarkan durasi (threshold 16 menit = 960 detik)
    if (!empty($row['end_time']) && $row['end_time'] != '0000-00-00 00:00:00') {
        $start = new DateTime($row['start_time'], new DateTimeZone('Asia/Jakarta'));
        $end   = new DateTime($row['end_time'], new DateTimeZone('Asia/Jakarta'));
        $diff = $start->diff($end);
        $total_seconds = ($diff->d * 86400) + ($diff->h * 3600) + ($diff->i * 60) + $diff->s;
        
        if ($total_seconds >= 960) {
            $staff_info[$staff]['telat']++;
        }
    }
}
$stmt->close();

// Susun staff_records untuk fallback
$staff_records = [];
foreach ($permissions as $row) {
    $staff = $row['staff_name'];
    $staff_records[$staff][] = $row;
}

// Hitung last activity untuk sorting fallback
$staff_last_activity = [];
foreach ($staff_records as $staff => $records) {
    $last = 0;
    foreach ($records as $r) {
        if (empty($selected_date) && $filter == 'today' && $r['status'] == 'Approved' && 
            (empty($r['end_time']) || $r['end_time'] == '0000-00-00 00:00:00')) {
            $ts = strtotime($r['start_time']);
        } else {
            $ts = strtotime($r['end_time'] ?: $r['start_time']);
        }
        if ($ts > $last) $last = $ts;
    }
    $staff_last_activity[$staff] = $last;
}

// Urutkan fallback: sedang keluar di atas, lalu last activity
$out_staff = [];
$other_staff = [];
foreach ($staff_records as $staff => $records) {
    if ($staff_info[$staff]['sedang_keluar']) {
        $out_staff[$staff] = $records;
    } else {
        $other_staff[$staff] = $records;
    }
}
uasort($other_staff, function($a, $b) use ($staff_last_activity) {
    $staff_a = $a[0]['staff_name'];
    $staff_b = $b[0]['staff_name'];
    return $staff_last_activity[$staff_b] <=> $staff_last_activity[$staff_a];
});
$staff_records = $out_staff + $other_staff;

$server_time = time() * 1000;

// Warna role untuk navbar
$role_color = '#64748b';
$display_role = strtoupper($current_user['role'] ?? '');
if ($display_role === 'ADMIN') $role_color = '#ef4444';
elseif ($display_role === 'CS') $role_color = '#3b82f6';
elseif ($display_role === 'CS LINE') $role_color = '#8b5cf6';
elseif ($display_role === 'KKS') $role_color = '#10b981';
elseif ($display_role === 'KS') $role_color = '#f59e0b';
elseif ($display_role === 'KHMER') $role_color = '#ec4899';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Data Izin Keluar - LINE TOGEL</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="icon" type="image/png" href="https://cdn.areabermain.club/assets/cdn/az4/2025/04/23/20250423/a82bdc6fb564d0dff3671aeb9a4d1da5/logo.png">
<style>
:root {
    --bg-gradient-start: #0f172a;
    --bg-gradient-end: #1e293b;
    --text-primary: #f1f5f9;
    --text-secondary: #94a3b8;
    --card-bg: rgba(30, 41, 59, 0.8);
    --card-border: rgba(51, 65, 85, 0.6);
    --nav-bg: rgba(15, 23, 42, 0.9);
    --nav-border: rgba(51, 65, 85, 0.6);
    --input-bg: #1e293b;
    --input-border: #334155;
    --shadow-color: rgba(0,0,0,0.5);
    --table-header-bg: linear-gradient(145deg, #1e293b, #0f172a);
    --group-row-bg: #334155;
    --group-row-hover: #475569;
    --detail-row-bg: #1e293b;
    --nested-header-bg: #475569;
    --nested-row-even: #1e293b;
    --nested-row-odd: #0f172a;
    --nested-row-hover: #334155;
    --page-title: #ffffff;
    --page-subtitle: #ffffff;
    --tab-color: #ffffff;
    --tab-hover-bg: #1e293b;
    --tab-hover-color: #ffffff;
    --tab-active-bg: #0ea5e9;
    --tab-active-color: white;
    --live-monitoring-bg: linear-gradient(145deg, #422006, #2d1a05);
    --live-monitoring-title: #fbbf24;
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Inter', sans-serif;
    background: linear-gradient(145deg, var(--bg-gradient-start), var(--bg-gradient-end));
    color: var(--text-primary);
    min-height: 100vh;
    display: flex;
    flex-direction: column;
}

/* Navigation */
.top-nav {
    background: var(--nav-bg);
    backdrop-filter: blur(10px);
    -webkit-backdrop-filter: blur(10px);
    border-bottom: 1px solid var(--nav-border);
    padding: 0.6rem 1.5rem;
    box-shadow: 0 4px 20px var(--shadow-color);
    position: sticky;
    top: 0;
    z-index: 50;
}

.nav-container {
    max-width: 1300px;
    margin: 0 auto;
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.nav-left {
    flex: 1;
    text-align: left;
}

.nav-left-text {
    font-size: 1.1rem;
    font-weight: 600;
    color: var(--text-primary);
    letter-spacing: -0.01em;
}

.nav-left-text span {
    color: #0ea5e9;
    font-weight: 700;
}

.nav-center {
    flex: 0 0 auto;
}

.nav-center img {
    width: 180px;
    height: 50px;
    object-fit: contain;
    filter: drop-shadow(0 2px 4px rgba(0, 0, 0, 0.05));
}

.nav-right {
    flex: 1;
    display: flex;
    align-items: center;
    justify-content: flex-end;
    gap: 1rem;
}

.nav-user {
    display: flex;
    align-items: center;
    gap: 0.8rem;
    background: rgba(255, 255, 255, 0.2);
    backdrop-filter: blur(8px);
    padding: 0.3rem 0.8rem 0.3rem 1rem;
    border-radius: 40px;
    border: 1px solid rgba(255, 255, 255, 0.4);
    box-shadow: 0 4px 10px var(--shadow-color);
    transition: all 0.2s ease;
}

.nav-user:hover {
    background: rgba(255, 255, 255, 0.3);
    border-color: rgba(255, 255, 255, 0.6);
}

.nav-user-info {
    text-align: right;
    line-height: 1.3;
}

.nav-user-name {
    font-weight: 600;
    color: var(--text-primary);
    font-size: 0.85rem;
}

.nav-user-role {
    font-size: 0.65rem;
    color: white;
    background: <?php echo $role_color; ?>;
    padding: 0.1rem 0.5rem;
    border-radius: 30px;
    display: inline-block;
    backdrop-filter: blur(4px);
    border: 1px solid rgba(255, 255, 255, 0.3);
}

.nav-user-avatar {
    width: 38px;
    height: 38px;
    background: linear-gradient(145deg, #0ea5e9, #0284c7);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 1rem;
    box-shadow: 0 6px 12px rgba(14, 165, 233, 0.25);
    border: 2px solid white;
    transition: transform 0.2s ease;
}

.nav-user:hover .nav-user-avatar {
    transform: scale(1.05);
}

.nav-logout {
    background: rgba(255, 255, 255, 0.1);
    backdrop-filter: blur(4px);
    border: 1px solid rgba(255, 255, 255, 0.2);
    color: var(--text-secondary);
    font-size: 1.2rem;
    cursor: pointer;
    transition: all 0.2s ease;
    display: flex;
    align-items: center;
    justify-content: center;
    text-decoration: none;
    padding: 0.5rem;
    border-radius: 50%;
    width: 38px;
    height: 38px;
}

.nav-logout:hover {
    color: #ef4444;
    background: rgba(255, 255, 255, 0.3);
    transform: scale(1.1);
    border-color: rgba(255, 255, 255, 0.4);
}

/* Main Content */
.main-content {
    max-width: 1300px;
    margin: 1.5rem auto;
    padding: 0 1rem;
    flex: 1;
    width: 100%;
}

.back-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
    padding: 0.6rem 1.2rem;
    background: var(--card-bg);
    backdrop-filter: blur(8px);
    border: 1px solid var(--card-border);
    border-radius: 40px;
    color: var(--text-primary);
    font-weight: 600;
    font-size: 0.85rem;
    text-decoration: none;
    margin-bottom: 1.5rem;
    transition: all 0.2s ease;
    box-shadow: 0 4px 10px -6px var(--shadow-color);
}

.back-btn:hover {
    background: var(--card-bg);
    transform: translateY(-2px);
    box-shadow: 0 8px 20px -8px var(--shadow-color);
}

.page-header {
    margin-bottom: 1.5rem;
    text-align: center;
}

.page-title {
    font-size: 1.8rem;
    font-weight: 700;
    color: var(--page-title);
    margin-bottom: 0.3rem;
}

.page-subtitle {
    color: var(--page-subtitle);
    font-size: 0.9rem;
}

.tab-nav {
    display: flex;
    justify-content: center;
    gap: 1rem;
    margin-bottom: 1.5rem;
    border-bottom: 1px solid var(--card-border);
    padding-bottom: 0.5rem;
    flex-wrap: wrap;
}

.tab-link {
    padding: 0.6rem 1.5rem;
    border-radius: 40px;
    background: rgba(255, 255, 255, 0.2);
    backdrop-filter: blur(4px);
    color: var(--tab-color);
    font-weight: 600;
    font-size: 0.9rem;
    text-decoration: none;
    transition: all 0.2s ease;
    border: 1px solid transparent;
}

.tab-link:hover {
    background: var(--tab-hover-bg);
    color: var(--tab-hover-color);
    border-color: var(--card-border);
}

.tab-link.active {
    background: var(--tab-active-bg);
    color: var(--tab-active-color);
    border-color: var(--tab-active-bg);
    box-shadow: 0 4px 10px rgba(14, 165, 233, 0.3);
}

.filter-date {
    display: flex;
    justify-content: center;
    margin-bottom: 2rem;
    gap: 0.5rem;
    flex-wrap: wrap;
}

.filter-date form {
    display: flex;
    gap: 0.5rem;
    align-items: center;
    flex-wrap: wrap;
    justify-content: center;
}

.filter-date input[type="date"] {
    padding: 0.5rem 1rem;
    border-radius: 40px;
    border: 1px solid var(--input-border);
    background: var(--input-bg);
    color: var(--text-primary);
    font-size: 0.85rem;
    font-family: 'Inter', sans-serif;
}

.filter-date input[type="date"]:focus {
    outline: none;
    border-color: #0ea5e9;
    box-shadow: 0 0 0 3px rgba(14, 165, 233, 0.2);
}

.btn-filter {
    padding: 0.5rem 1.5rem;
    background: linear-gradient(145deg, #0ea5e9, #0284c7);
    color: white;
    border: none;
    border-radius: 40px;
    font-size: 0.85rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s ease;
    box-shadow: 0 4px 10px -4px #0ea5e9;
}

.btn-filter:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 16px -6px #0ea5e9;
}

.btn-clear {
    padding: 0.5rem 1.5rem;
    background: #475569;
    color: white;
    border-radius: 40px;
    font-size: 0.85rem;
    font-weight: 600;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    transition: all 0.2s ease;
}

.btn-clear:hover {
    background: #334155;
    transform: translateY(-2px);
}

.live-monitoring-section {
    background: var(--live-monitoring-bg);
    border: 2px solid #f59e0b;
    border-radius: 24px;
    padding: 1.2rem;
    margin-bottom: 2rem;
    box-shadow: 0 16px 30px -12px rgba(245, 158, 11, 0.3);
    animation: pulse-glow 2s infinite;
    display: none; /* disembunyikan jika tidak ada data */
}
.live-monitoring-section.has-data {
    display: block;
}

@keyframes pulse-glow {
    0%, 100% { box-shadow: 0 16px 30px -12px rgba(245, 158, 11, 0.2); }
    50% { box-shadow: 0 16px 40px -8px rgba(245, 158, 11, 0.4); }
}

.live-monitoring-title {
    font-size: 1.1rem;
    font-weight: 700;
    color: var(--live-monitoring-title);
    text-align: center;
    text-transform: uppercase;
    letter-spacing: 1px;
    margin-bottom: 1rem;
}

.table-container {
    background: var(--card-bg);
    backdrop-filter: blur(8px);
    border-radius: 24px;
    border: 1px solid var(--card-border);
    overflow: hidden;
    margin-bottom: 2rem;
    box-shadow: 0 12px 30px -10px var(--shadow-color);
}

.table-header {
    background: var(--card-bg);
    padding: 1rem 1.5rem;
    border-bottom: 1px solid var(--card-border);
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 1rem;
}

.table-title {
    font-size: 1rem;
    font-weight: 600;
    color: var(--text-primary);
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.table-title i {
    color: #0ea5e9;
}

.search-box {
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.search-box input {
    width: 250px;
    padding: 0.5rem 1rem;
    border-radius: 40px;
    border: 1px solid var(--input-border);
    background: var(--input-bg);
    color: var(--text-primary);
    font-size: 0.85rem;
    transition: all 0.2s;
}

.search-box input:focus {
    outline: none;
    border-color: #0ea5e9;
    box-shadow: 0 0 0 3px rgba(14, 165, 233, 0.2);
}

.search-box i {
    color: var(--text-secondary);
}

.table-responsive {
    overflow-x: auto;
}

.data-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 0.85rem;
}

.data-table thead tr th {
    background: var(--table-header-bg);
    padding: 1rem;
    text-align: center;
    font-weight: 600;
    color: var(--text-primary);
    text-transform: uppercase;
    letter-spacing: 0.5px;
    border-bottom: 2px solid var(--card-border);
    white-space: nowrap;
}

.data-table td {
    padding: 1rem;
    text-align: center;
    vertical-align: middle;
    border-bottom: 1px solid var(--card-border);
    color: var(--text-primary);
}

.data-table tbody tr.group-row {
    background: var(--group-row-bg);
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s ease;
    border-bottom: 1px solid var(--card-border);
}

.data-table tbody tr.group-row:hover {
    background: var(--group-row-hover);
    transform: scale(1.005);
    box-shadow: 0 4px 12px var(--shadow-color);
}

.data-table tbody tr.group-row td i {
    margin-right: 0.3rem;
    color: var(--text-secondary);
}

.data-table tbody tr.detail-row {
    background: var(--detail-row-bg);
}

.data-table tbody tr.detail-row.hidden {
    display: none;
}

.data-table tbody tr.detail-row td {
    padding: 1rem;
    background: var(--detail-row-bg);
}

.nested-table {
    width: 100%;
    border-collapse: collapse;
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 4px 12px var(--shadow-color);
}

.nested-table thead th {
    background: var(--nested-header-bg);
    padding: 0.75rem;
    text-align: center;
    font-weight: 600;
    color: var(--text-primary);
    font-size: 0.75rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    border-bottom: 1px solid var(--card-border);
}

.nested-table tbody tr {
    transition: background 0.2s;
}

.nested-table tbody tr:nth-child(even) {
    background: var(--nested-row-even);
}

.nested-table tbody tr:nth-child(odd) {
    background: var(--nested-row-odd);
}

.nested-table tbody tr:hover {
    background: var(--nested-row-hover);
}

.nested-table tbody td {
    padding: 0.75rem;
    text-align: center;
    border-bottom: 1px solid var(--card-border);
    color: var(--text-primary);
    font-size: 0.8rem;
}

.status-badge {
    display: inline-block;
    padding: 0.25rem 0.8rem;
    border-radius: 40px;
    font-size: 0.7rem;
    font-weight: 600;
    white-space: nowrap;
    text-align: center;
    box-shadow: 0 2px 4px rgba(0,0,0,0.2);
}
.status-badge.live { 
    background: #ef4444; 
    color: white; 
    animation: pulse 2s infinite;
}
.status-badge.on-time { 
    background: #0c4a6e; 
    color: #a5f3fc; 
    border: 1px solid #38bdf8;
}
.status-badge.late { 
    background: #7f1d1d; 
    color: #fecaca; 
    border: 1px solid #f87171;
}
.status-badge.pending { 
    background: #854d0e; 
    color: #fef3c7; 
    border: 1px solid #fbbf24;
}

@keyframes pulse {
    0%, 100% { opacity: 1; }
    50% { opacity: 0.8; }
}

.live-duration {
    font-family: 'Inter', monospace;
    font-size: 0.85rem;
    font-weight: 700;
    color: #fca5a5;
    background: rgba(185, 28, 28, 0.3);
    backdrop-filter: blur(4px);
    padding: 0.25rem 1rem;
    border-radius: 40px;
    display: inline-block;
    border: 1px solid #b91c1c;
}

.empty-state {
    text-align: center;
    padding: 3rem 1rem;
    color: var(--text-secondary);
}

.empty-state-icon {
    font-size: 3rem;
    color: var(--text-secondary);
    margin-bottom: 1rem;
}

.empty-state-title {
    font-size: 1.1rem;
    font-weight: 600;
    color: var(--text-primary);
    margin-bottom: 0.5rem;
}

.empty-state-text {
    font-size: 0.85rem;
}

.footer {
    text-align: center;
    padding: 1rem;
    border-top: 1px solid var(--card-border);
    background: var(--card-bg);
    backdrop-filter: blur(8px);
    margin-top: auto;
}

.footer-text {
    color: var(--text-secondary);
    font-size: 0.7rem;
}

.detail-loading {
    text-align: center;
    padding: 1rem;
    color: var(--text-secondary);
}

/* Responsive */
@media (max-width: 768px) {
    .nav-container {
        flex-wrap: wrap;
        gap: 0.5rem;
    }
    .nav-left, .nav-center, .nav-right {
        flex: 0 0 100%;
        text-align: center;
        justify-content: center;
    }
    .nav-left { order: 1; }
    .nav-center { order: 2; }
    .nav-right { order: 3; }
    .data-table th, .data-table td { padding: 0.6rem; font-size: 0.7rem; }
    .table-header {
        flex-direction: column;
        align-items: stretch;
    }
    .search-box {
        width: 100%;
    }
    .search-box input {
        width: 100%;
    }
    .nested-table th, .nested-table td {
        padding: 0.4rem;
        font-size: 0.65rem;
    }
    .page-title {
        font-size: 1.4rem;
    }
    .tab-nav {
        flex-direction: column;
        align-items: center;
    }
    .tab-link {
        width: 100%;
        text-align: center;
    }
    .filter-date form {
        flex-direction: column;
        width: 100%;
    }
    .filter-date input[type="date"] {
        width: 100%;
    }
    .btn-filter, .btn-clear {
        width: 100%;
        text-align: center;
    }
}
</style>
</head>
<body>

<!-- Navigation -->
<nav class="top-nav">
    <div class="nav-container">
        <div class="nav-left">
            <span class="nav-left-text">Data Izin Keluar <span>Line Togel</span></span>
        </div>
        <div class="nav-center">
            <img src="https://cdn.areabermain.club/assets/cdn/az4/2025/04/23/20250423/a82bdc6fb564d0dff3671aeb9a4d1da5/logo.png" alt="LINE TOGEL">
        </div>
        <div class="nav-right">
            <div class="nav-user">
                <div class="nav-user-info">
                    <div class="nav-user-name"><?php echo htmlspecialchars($current_user['username'] ?? ''); ?></div>
                    <div class="nav-user-role"><?php echo htmlspecialchars(strtoupper($current_user['role'] ?? '')); ?></div>
                </div>
                <div class="nav-user-avatar"><i class="fas fa-user"></i></div>
            </div>
            <a href="logout.php" class="nav-logout" title="Logout">
                <i class="fas fa-sign-out-alt"></i>
            </a>
        </div>
    </div>
</nav>

<!-- Main Content -->
<div class="main-content">
    <a href="dashboard.php" class="back-btn"><i class="fas fa-arrow-left"></i> Kembali</a>

    <div class="page-header">
        <h1 class="page-title">Data Izin Keluar</h1>
        <p class="page-subtitle">Monitoring izin keluar staff</p>
    </div>

    <div class="tab-nav">
        <a href="?filter=today" class="tab-link <?php echo (empty($selected_date) && $filter == 'today') ? 'active' : ''; ?>">Hari Ini</a>
        <a href="?filter=yesterday" class="tab-link <?php echo (empty($selected_date) && $filter == 'yesterday') ? 'active' : ''; ?>">Riwayat Kemarin</a>
    </div>

    <?php if ($filter != 'today' || !empty($selected_date)): ?>
    <div class="filter-date">
        <form method="get" action="">
            <input type="date" name="date" value="<?php echo isset($_GET['date']) ? $_GET['date'] : $today; ?>" max="<?php echo $today; ?>" min="<?php echo $three_days_ago; ?>">
            <button type="submit" class="btn-filter"><i class="fas fa-search"></i> Tampilkan</button>
            <?php if (!empty($_GET['date'])): ?>
                <a href="?filter=<?php echo $filter; ?>" class="btn-clear"><i class="fas fa-times"></i> Reset</a>
            <?php endif; ?>
        </form>
    </div>
    <?php endif; ?>

    <!-- Live Monitoring Section (diupdate via AJAX) -->
    <div class="live-monitoring-section" id="liveMonitoringSection">
        <div class="live-monitoring-title"><i class="fas fa-satellite-dish"></i> Live Monitoring - Sedang Keluar</div>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Nama Staff</th>
                        <th>Role</th>
                        <th>Jam Keluar</th>
                        <th>Durasi</th>
                    </tr>
                </thead>
                <tbody id="liveMonitoringBody">
                    <!-- Akan diisi oleh JavaScript -->
                </tbody>
            </table>
        </div>
    </div>

    <!-- Tabel Utama -->
    <div class="table-container">
        <div class="table-header">
            <div class="table-title">
                <i class="fas fa-list-ul"></i> Daftar Izin Keluar - <span id="displayText"><?php echo $display_text; ?></span>
            </div>
            <div class="search-box">
                <input type="text" id="searchStaff" class="form-control" placeholder="Cari nama staff...">
                <i class="fas fa-search"></i>
            </div>
        </div>
        <div class="table-responsive">
            <table class="data-table" id="izinTable">
                <thead>
                    <tr>
                        <th>Nama Staff</th>
                        <th>Role</th>
                        <th>Keterangan</th>
                        <th>Total Izin Keluar</th>
                    </tr>
                </thead>
                <tbody id="staffGroupBody">
                    <!-- Fallback data dari PHP (akan ditimpa JS jika filter today) -->
                    <?php if ($date_out_of_range): ?>
                        <tr><td colspan="4"><div class="empty-state"><div class="empty-state-icon"><i class="fas fa-trash-alt"></i></div><div class="empty-state-title">Data Telah Dihapus</div><div class="empty-state-text">Data untuk tanggal <?php echo date('d M Y', strtotime($selected_date)); ?> sudah dihapus oleh sistem karena lebih dari 3 hari.</div></div></td></tr>
                    <?php elseif (count($permissions) > 0): 
                        foreach ($staff_records as $staff => $records): 
                            $first = $records[0];
                            $total = $staff_info[$staff]['total'];
                            $telat = $staff_info[$staff]['telat'];
                            $sedang_keluar = $staff_info[$staff]['sedang_keluar'];
                            $role = $first['role'];
                            $username = $first['username'] ?? '';
                            
                            if ($sedang_keluar) {
                                $group_keterangan = 'Sedang Izin Keluar';
                                $badge_class = 'live';
                            } elseif ($telat > 0) {
                                $group_keterangan = 'Telat Masuk ' . $telat . 'x';
                                $badge_class = 'late';
                            } elseif ($total > 0) {
                                $group_keterangan = 'AMAN';
                                $badge_class = 'on-time';
                            } else {
                                $group_keterangan = 'Belum Izin';
                                $badge_class = 'on-time';
                            }
                            ?>
                            <tr class="group-row" data-staff="<?php echo htmlspecialchars($staff); ?>">
                                <td>
                                    <i class="fas fa-chevron-down"></i>
                                    <span>
                                        <?php echo htmlspecialchars($staff); ?>
                                        <?php if (!empty($username)): ?>
                                            <br><small style="color: var(--text-secondary);">(<?php echo htmlspecialchars($username); ?>)</small>
                                        <?php endif; ?>
                                    </span>
                                </td>
                                <td><?php echo htmlspecialchars($role); ?></td>
                                <td><span class="status-badge <?php echo $badge_class; ?>"><?php echo $group_keterangan; ?></span></td>
                                <td><strong>SUDAH <?php echo $total; ?>X KELUAR</strong></td>
                            </tr>
                            <tr class="detail-row hidden" data-staff="<?php echo htmlspecialchars($staff); ?>">
                                <td colspan="4" style="padding: 1rem;">
                                    <div class="detail-loading">Memuat detail...</div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="4"><div class="empty-state"><div class="empty-state-icon"><i class="fas fa-inbox"></i></div><div class="empty-state-title">Tidak Ada Data</div><div class="empty-state-text">Belum ada data izin keluar untuk periode ini</div></div></td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<footer class="footer">
    <p class="footer-text"><i class="fas fa-shield-alt"></i> &copy; 2026 LINE TOGEL - All Rights Reserved</p>
</footer>

<script>
const serverTimeOffset = <?php echo $server_time; ?>;
const browserTime = Date.now();
const timeDiff = serverTimeOffset - browserTime;
function getServerTime() { return Date.now() + timeDiff; }

function updateLiveDurations() {
    document.querySelectorAll('.live-duration').forEach(el => {
        const start = parseInt(el.dataset.start);
        if (start && !isNaN(start)) {
            const diff = getServerTime() - start;
            if (diff < 0) return;
            const h = Math.floor(diff / 3600000), m = Math.floor((diff % 3600000) / 60000), s = Math.floor((diff % 60000) / 1000);
            el.textContent = `${h.toString().padStart(2,'0')}:${m.toString().padStart(2,'0')}:${s.toString().padStart(2,'0')}`;
        }
    });
}

// ----- LIVE MONITORING -----
function loadLiveMonitoring() {
    fetch('get_live_monitoring.php')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                updateLiveMonitoringTable(data.data);
            }
        })
        .catch(error => console.error('Gagal memuat live monitoring:', error));
}

function updateLiveMonitoringTable(staffList) {
    const tbody = document.getElementById('liveMonitoringBody');
    const section = document.getElementById('liveMonitoringSection');
    if (!tbody || !section) return;

    if (staffList.length === 0) {
        section.classList.remove('has-data');
        tbody.innerHTML = '';
        return;
    }

    section.classList.add('has-data');
    let html = '';
    staffList.forEach(staff => {
        const staffName = escapeHtml(staff.staff_name);
        const role = escapeHtml(staff.role);
        const username = staff.username ? escapeHtml(staff.username) : '';
        html += `<tr>
            <td>${staffName}${username ? '<br><small style="color: var(--text-secondary);">(' + username + ')</small>' : ''}</td>
            <td>${role}</td>
            <td>${staff.start_time}</td>
            <td><span class="live-duration" data-start="${staff.start_timestamp}">00:00:00</span></td>
        </tr>`;
    });
    tbody.innerHTML = html;
    updateLiveDurations();
}

// ----- GRUP STAFF (Hanya untuk filter hari ini) -----
<?php if (empty($selected_date) && $filter == 'today'): ?>
function loadStaffGroups() {
    fetch('get_staff_status.php')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                updateStaffGroups(data.data);
            }
        })
        .catch(error => console.error('Gagal memuat data staff:', error));
}

function updateStaffGroups(staffList) {
    const tbody = document.getElementById('staffGroupBody');
    if (!tbody) return;

    if (staffList.length === 0) {
        tbody.innerHTML = `<tr><td colspan="4"><div class="empty-state"><div class="empty-state-icon"><i class="fas fa-inbox"></i></div><div class="empty-state-title">Tidak Ada Data</div><div class="empty-state-text">Belum ada data izin keluar untuk hari ini</div></div></td></tr>`;
        return;
    }

    let html = '';
    staffList.forEach(staff => {
        const sedangKeluar = staff.sedang_keluar;
        const telat = staff.total_telat;
        let keterangan = '';
        let badgeClass = '';

        if (sedangKeluar) {
            keterangan = 'Sedang Izin Keluar';
            badgeClass = 'live';
        } else if (telat > 0) {
            keterangan = 'Telat Masuk ' + telat + 'x';
            badgeClass = 'late';
        } else if (staff.total_izin > 0) {
            keterangan = 'AMAN';
            badgeClass = 'on-time';
        } else {
            keterangan = 'Belum Izin';
            badgeClass = 'on-time';
        }

        const staffName = escapeHtml(staff.staff_name);
        const username = staff.username ? escapeHtml(staff.username) : '';
        const role = escapeHtml(staff.role);

        html += `<tr class="group-row" data-staff="${staffName}">
            <td>
                <i class="fas fa-chevron-down"></i>
                <span>${staffName}${username ? '<br><small style="color: var(--text-secondary);">(' + username + ')</small>' : ''}</span>
            </td>
            <td>${role}</td>
            <td><span class="status-badge ${badgeClass}">${keterangan}</span></td>
            <td><strong>SUDAH ${staff.total_izin}X KELUAR</strong></td>
        </tr>`;
        html += `<tr class="detail-row hidden" data-staff="${staffName}">
            <td colspan="4" style="padding: 1rem;">
                <div class="detail-loading">Memuat detail...</div>
            </td>
        </tr>`;
    });
    tbody.innerHTML = html;
    attachGroupEvents();
}
<?php endif; ?>

// ----- DETAIL IZIN STAFF (lazy loading) -----
function attachGroupEvents() {
    document.querySelectorAll('.group-row').forEach(row => {
        row.removeEventListener('click', groupClickHandler);
        row.addEventListener('click', groupClickHandler);
    });
}

function groupClickHandler() {
    const staff = this.dataset.staff;
    const detailRow = this.nextElementSibling;
    if (!detailRow || !detailRow.classList.contains('detail-row') || detailRow.dataset.staff !== staff) return;

    const icon = this.querySelector('i');
    if (detailRow.classList.contains('hidden')) {
        if (!detailRow.dataset.loaded) {
            loadStaffDetail(staff, detailRow);
        }
        detailRow.classList.remove('hidden');
        if (icon) {
            icon.classList.remove('fa-chevron-down');
            icon.classList.add('fa-chevron-up');
        }
    } else {
        detailRow.classList.add('hidden');
        if (icon) {
            icon.classList.remove('fa-chevron-up');
            icon.classList.add('fa-chevron-down');
        }
    }
}

function loadStaffDetail(staffName, detailRow) {
    const td = detailRow.querySelector('td');
    td.innerHTML = '<div class="detail-loading">Memuat detail...</div>';
    const dateParam = '<?php echo $start_date; ?>';

    fetch('get_staff_detail.php?staff=' + encodeURIComponent(staffName) + '&date=' + encodeURIComponent(dateParam))
        .then(response => response.json())
        .then(data => {
            if (data.success && data.data.length > 0) {
                let html = '<table class="nested-table"><thead><tr><th>Nama Staff</th><th>Role</th><th>Tanggal</th><th>Jam Keluar</th><th>Jam Masuk</th><th>Durasi</th><th>Keterangan</th><th>Total Izin Keluar</th></tr></thead><tbody>';
                data.data.forEach(row => {
                    html += `<tr>
                        <td>${escapeHtml(row.staff_name)}${row.username ? '<br><small>(' + escapeHtml(row.username) + ')</small>' : ''}</td>
                        <td>${escapeHtml(row.role)}</td>
                        <td>${row.tanggal}</td>
                        <td>${row.jam_keluar}</td>
                        <td>${row.jam_masuk}</td>
                        <td>${row.durasi}</td>
                        <td>${row.keterangan}</td>
                        <td>SUDAH ${row.total_staff}X KELUAR</td>
                    </tr>`;
                });
                html += '</tbody></table>';
                td.innerHTML = html;
                detailRow.dataset.loaded = '1';
                updateLiveDurations(); // perbarui durasi untuk elemen live di detail
            } else {
                td.innerHTML = '<div class="empty-state" style="padding:1rem;">Tidak ada data izin.</div>';
            }
        })
        .catch(() => {
            td.innerHTML = '<div class="empty-state" style="padding:1rem;">Gagal memuat detail.</div>';
        });
}

// Helper
function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// ----- PENCARIAN -----
document.getElementById('searchStaff').addEventListener('keyup', function() {
    const searchText = this.value.toLowerCase().trim();
    const groups = document.querySelectorAll('.group-row');
    groups.forEach(group => {
        const staff = group.dataset.staff.toLowerCase();
        const detail = group.nextElementSibling;
        if (staff.includes(searchText)) {
            group.style.display = '';
        } else {
            group.style.display = 'none';
            if (detail && detail.classList.contains('detail-row')) {
                detail.style.display = 'none';
            }
        }
    });
});

// ----- INISIALISASI -----
document.addEventListener('DOMContentLoaded', () => {
    // Live monitoring (semua halaman)
    loadLiveMonitoring();
    setInterval(loadLiveMonitoring, 5000);

    // Grup staff (hanya untuk filter hari ini)
    <?php if (empty($selected_date) && $filter == 'today'): ?>
    loadStaffGroups();
    setInterval(loadStaffGroups, 5000);
    <?php else: ?>
    // Untuk filter lain, event klik grup tetap perlu di-attach ke baris yang sudah ada
    attachGroupEvents();
    <?php endif; ?>

    // Update durasi setiap detik
    setInterval(updateLiveDurations, 1000);
});
</script>
</body>
</html>