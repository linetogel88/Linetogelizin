<?php
date_default_timezone_set('Asia/Jakarta');
require 'config.php';

// Check authentication
if (!isset($_SESSION['user_id'])) { 
    header("Location: login.php"); 
    exit(); 
}

$user_id = $_SESSION['user_id'];

// Get user data
$stmt = $conn->prepare("SELECT id, username, nama_staff, role FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if (!$user) { 
    session_destroy(); 
    header("Location: login.php"); 
    exit(); 
}

// Ambil batas harian global dari role_limits (role = 'GLOBAL')
$daily_limit = 4; // default jika belum ada
$stmt = $conn->prepare("SELECT max_out FROM role_limits WHERE role = 'GLOBAL'");
$stmt->execute();
$result = $stmt->get_result();
if ($row = $result->fetch_assoc()) {
    $daily_limit = $row['max_out'];
}
$stmt->close();

// Gunakan trim untuk menghilangkan spasi di awal/akhir
$staff_name_for_query = trim(!empty($user['nama_staff']) ? $user['nama_staff'] : strtoupper($user['username']));

// Tanggal hari ini dari PHP (Asia/Jakarta)
$today = date('Y-m-d');

// Hitung izin terpakai hari ini (dengan TRIM di SQL)
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM permissions WHERE TRIM(staff_name) = ? AND status = 'Approved' AND DATE(created_at) = ?");
$stmt->bind_param("ss", $staff_name_for_query, $today);
$stmt->execute();
$stats = $stmt->get_result()->fetch_assoc();
$used_permits = isset($stats['total']) ? intval($stats['total']) : 0;
$remaining_permits = max(0, $daily_limit - $used_permits);
$max_permits = $daily_limit;

// Ambil izin terbaru
$stmt = $conn->prepare("SELECT id, status, start_time, end_time, created_at FROM permissions WHERE TRIM(staff_name) = ? ORDER BY created_at DESC LIMIT 1");
$stmt->bind_param("s", $staff_name_for_query);
$stmt->execute();
$latest = $stmt->get_result()->fetch_assoc();

// Cek apakah sedang keluar
$is_currently_out = false;
$latest_start_timestamp = null;
$latest_start_time_display = '--:--:--';

if ($latest && $latest['status'] == 'Approved') {
    if (empty($latest['end_time']) || $latest['end_time'] == '0000-00-00 00:00:00' || $latest['end_time'] == '') { 
        $is_currently_out = true;
        $latest_start_timestamp = strtotime($latest['start_time']) * 1000;
        $latest_start_time_display = date('H:i:s', strtotime($latest['start_time']));
    }
}

$display_name = !empty($user['nama_staff']) ? $user['nama_staff'] : strtoupper($user['username']);
$display_role = strtoupper($user['role']);

// Warna role untuk navbar
$role_color = '#64748b';
if ($display_role === 'ADMIN') $role_color = '#ef4444';
elseif ($display_role === 'CS') $role_color = '#3b82f6';
elseif ($display_role === 'CS LINE') $role_color = '#8b5cf6';
elseif ($display_role === 'KKS') $role_color = '#10b981';
elseif ($display_role === 'KS') $role_color = '#f59e0b';
elseif ($display_role === 'KHMER') $role_color = '#ec4899';

// Status configuration
$status_config = [
    'Pending'  => ['color' => '#f59e0b', 'bg' => '#422006', 'border' => '#f59e0b', 'icon' => 'fa-hourglass-half', 'text' => 'Izin Sedang Diproses'],
    'CurrentlyOut' => ['color' => '#f59e0b', 'bg' => '#422006', 'border' => '#f59e0b', 'icon' => 'fa-clock', 'text' => 'Sedang Izin Keluar'],
];

if ($is_currently_out) { 
    $status_info = $status_config['CurrentlyOut']; 
} else {
    if ($latest && $latest['status'] == 'Pending') {
        $status_info = $status_config['Pending'];
    } else {
        $status_info = ['color' => '#0ea5e9', 'bg' => '#0c4a6e', 'border' => '#0ea5e9', 'icon' => 'fa-check-circle', 'text' => 'Aktif Bekerja'];
    }
}

// CSRF token
$csrf_token = generateCSRFToken();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard Izin Keluar - LINE TOGEL</title>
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
    --welcome-text: #ffffff;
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
    max-width: 1200px;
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
    max-width: 800px;
    margin: 2rem auto;
    padding: 0 1.5rem;
    flex: 1;
    width: 100%;
}

/* Welcome Section */
.welcome-section {
    background: var(--card-bg);
    backdrop-filter: blur(8px);
    border-radius: 32px;
    padding: 1.5rem 2rem;
    margin-bottom: 2rem;
    border: 1px solid var(--card-border);
    box-shadow: 0 12px 30px -10px var(--shadow-color);
    text-align: center;
    position: relative;
    overflow: hidden;
}

.welcome-section::before {
    content: '';
    position: absolute;
    top: -50%;
    right: -20%;
    width: 300px;
    height: 300px;
    background: radial-gradient(circle, rgba(14,165,233,0.1) 0%, transparent 70%);
    border-radius: 50%;
    pointer-events: none;
}

.welcome-message {
    font-size: 1.8rem;
    font-weight: 700;
    color: var(--welcome-text);
    margin-bottom: 0.3rem;
    letter-spacing: -0.02em;
    position: relative;
}

.welcome-role {
    font-size: 0.9rem;
    color: #0ea5e9;
    font-weight: 600;
    background: rgba(14, 165, 233, 0.1);
    display: inline-block;
    padding: 0.2rem 1.5rem;
    border-radius: 30px;
    border: 1px solid rgba(14, 165, 233, 0.2);
    backdrop-filter: blur(4px);
}

/* Time Card */
.time-card {
    background: linear-gradient(135deg, #1e293b, #0f172a);
    border-radius: 32px;
    padding: 1.5rem 2rem;
    margin-bottom: 2rem;
    box-shadow: 0 20px 35px -12px var(--shadow-color);
    position: relative;
    overflow: hidden;
    text-align: center;
    color: white;
}

.time-card::before {
    content: '';
    position: absolute;
    top: -30%;
    right: -10%;
    width: 300px;
    height: 300px;
    background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
    border-radius: 50%;
    pointer-events: none;
}

.time-display {
    font-family: 'Inter', monospace;
    font-size: 3rem;
    font-weight: 600;
    color: white;
    letter-spacing: 4px;
    text-shadow: 0 2px 10px rgba(0,0,0,0.3);
    line-height: 1.2;
}

.date-display {
    color: #94a3b8;
    font-size: 0.9rem;
    margin-top: 0.5rem;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.4rem;
}

.date-display i {
    color: #0ea5e9;
}

/* Current Out Card */
.current-out-card {
    background: linear-gradient(145deg, #422006, #2d1a05);
    border: 2px solid #f59e0b;
    border-radius: 32px;
    padding: 1.5rem;
    margin-bottom: 2rem;
    display: none;
    box-shadow: 0 20px 30px -12px rgba(245, 158, 11, 0.25);
    position: relative;
    overflow: hidden;
    text-align: center;
}

.current-out-card.active {
    display: block;
    animation: pulse-glow 2s infinite;
}

@keyframes pulse-glow {
    0%, 100% { box-shadow: 0 20px 30px -12px rgba(245, 158, 11, 0.2); }
    50% { box-shadow: 0 20px 40px -8px rgba(245, 158, 11, 0.4); }
}

.current-out-card .time-label {
    font-size: 0.8rem;
    color: #fbbf24;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 1px;
    margin-bottom: 0.3rem;
}

.current-out-card .time-value {
    font-size: 2.2rem;
    font-weight: 700;
    color: #f59e0b;
    font-family: 'Inter', monospace;
    line-height: 1.2;
    margin-bottom: 0.8rem;
}

.current-out-card .duration-label {
    font-size: 0.75rem;
    color: #fbbf24;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 1px;
    margin-bottom: 0.2rem;
}

.current-out-card .duration-value {
    font-size: 2rem;
    font-weight: 700;
    color: #fca5a5;
    font-family: 'Inter', monospace;
    background: rgba(185, 28, 28, 0.3);
    backdrop-filter: blur(4px);
    padding: 0.4rem 1.5rem;
    border-radius: 60px;
    display: inline-block;
    margin-bottom: 0.4rem;
}

.current-out-card .warning {
    font-size: 0.75rem;
    color: #fca5a5;
    font-weight: 600;
    background: rgba(185, 28, 28, 0.3);
    padding: 0.2rem 1rem;
    border-radius: 30px;
    display: inline-block;
}

/* Status Card */
.status-card {
    background: <?php echo $status_info['bg']; ?>;
    border: 2px solid <?php echo $status_info['border']; ?>;
    border-radius: 32px;
    padding: 1.8rem;
    margin-bottom: 2rem;
    text-align: center;
    box-shadow: 0 20px 30px -12px var(--shadow-color);
    transition: transform 0.3s ease, box-shadow 0.3s ease;
    position: relative;
    overflow: hidden;
}

.status-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 30px 40px -16px var(--shadow-color);
}

.status-card::before {
    content: '';
    position: absolute;
    top: -50%;
    right: -20%;
    width: 200px;
    height: 200px;
    background: radial-gradient(circle, rgba(255,255,255,0.4) 0%, transparent 70%);
    border-radius: 50%;
    pointer-events: none;
}

.status-icon {
    font-size: 3rem;
    color: <?php echo $status_info['color']; ?>;
    margin-bottom: 0.8rem;
}

.status-title {
    font-size: 0.8rem;
    color: var(--text-secondary);
    text-transform: uppercase;
    letter-spacing: 1px;
    font-weight: 600;
    margin-bottom: 0.3rem;
}

.status-text {
    font-size: 1.5rem;
    font-weight: 700;
    color: <?php echo $status_info['color']; ?>;
}

.status-time {
    font-size: 0.75rem;
    color: var(--text-secondary);
    margin-top: 0.8rem;
    font-weight: 500;
}

/* Info Grid */
.info-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 1.5rem;
    margin-bottom: 2rem;
}

.info-card {
    background: var(--card-bg);
    backdrop-filter: blur(8px);
    border-radius: 28px;
    padding: 1.2rem 0.8rem;
    border: 1px solid var(--card-border);
    box-shadow: 0 12px 20px -8px var(--shadow-color);
    transition: all 0.3s ease;
    text-align: center;
}

.info-card:hover {
    transform: translateY(-5px);
    background: var(--card-bg);
    box-shadow: 0 20px 30px -10px var(--shadow-color);
}

.info-icon {
    font-size: 2rem;
    margin-bottom: 0.6rem;
}

.info-icon.blue { color: #38bdf8; }
.info-icon.green { color: #34d399; }
.info-icon.yellow { color: #fbbf24; }

.info-title {
    font-size: 0.7rem;
    color: var(--text-secondary);
    text-transform: uppercase;
    letter-spacing: 0.5px;
    font-weight: 600;
    margin-bottom: 0.3rem;
}

.info-value {
    font-size: 2rem;
    font-weight: 700;
    color: var(--text-primary);
    line-height: 1.2;
    margin-bottom: 0.2rem;
}

.info-subtitle {
    font-size: 0.65rem;
    color: var(--text-secondary);
    font-weight: 500;
}

/* Actions Section */
.actions-section {
    background: var(--card-bg);
    backdrop-filter: blur(8px);
    border-radius: 32px;
    padding: 1.8rem;
    margin-bottom: 2rem;
    border: 1px solid var(--card-border);
    box-shadow: 0 12px 30px -10px var(--shadow-color);
}

.actions-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1.2rem;
}

.action-btn {
    padding: 1rem 0.8rem;
    border-radius: 50px;
    border: none;
    font-weight: 600;
    font-size: 1rem;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.6rem;
    cursor: pointer;
    transition: all 0.3s ease;
    box-shadow: 0 8px 16px -6px var(--shadow-color);
}

.action-btn.keluar {
    background: linear-gradient(145deg, #422006, #2d1a05);
    color: #fbbf24;
    border: 1px solid #f59e0b;
}

.action-btn.keluar:hover:not(:disabled) {
    background: linear-gradient(145deg, #2d1a05, #1a0f02);
    transform: translateY(-3px);
    box-shadow: 0 16px 24px -8px #f59e0b;
}

.action-btn.masuk {
    background: linear-gradient(145deg, #0c4a6e, #075985);
    color: #a5f3fc;
    border: 1px solid #0ea5e9;
}

.action-btn.masuk:hover:not(:disabled) {
    background: linear-gradient(145deg, #075985, #0c4a6e);
    transform: translateY(-3px);
    box-shadow: 0 16px 24px -8px #0ea5e9;
}

.action-btn:disabled {
    opacity: 0.5;
    cursor: not-allowed;
    filter: grayscale(0.3);
    transform: none !important;
    box-shadow: none !important;
}

/* Quick Links */
.quick-links {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
    gap: 1rem;
    margin-top: 1.5rem;
}

.quick-link {
    padding: 0.8rem 0.5rem;
    border-radius: 40px;
    text-decoration: none;
    font-weight: 600;
    font-size: 0.8rem;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
    transition: all 0.3s ease;
    background: var(--card-bg);
    color: var(--text-primary);
    border: 1px solid var(--card-border);
    box-shadow: 0 4px 8px -2px var(--shadow-color);
}

.quick-link.primary {
    background: linear-gradient(145deg, #0ea5e9, #0284c7);
    color: white;
    border: none;
    box-shadow: 0 8px 16px -6px #0ea5e9;
}

.quick-link.info {
    background: linear-gradient(145deg, #8b5cf6, #7c3aed);
    color: white;
    border: none;
    box-shadow: 0 8px 16px -6px #8b5cf6;
}

.quick-link:hover {
    transform: translateY(-3px);
    box-shadow: 0 16px 24px -8px var(--shadow-color);
}

/* Footer */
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

/* Modal */
.modal-overlay {
    position: fixed;
    top: 0; left: 0;
    width: 100%; height: 100%;
    background: rgba(0, 0, 0, 0.6);
    backdrop-filter: blur(6px);
    display: none;
    align-items: center;
    justify-content: center;
    z-index: 9999;
}

.modal-overlay.active { display: flex; animation: fadeIn 0.3s ease; }

@keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }

.modal-content {
    background: var(--card-bg);
    border-radius: 40px;
    padding: 2.5rem;
    max-width: 340px;
    width: 90%;
    text-align: center;
    box-shadow: 0 30px 60px var(--shadow-color);
    animation: slideUp 0.4s cubic-bezier(0.16, 1, 0.3, 1);
    border: 1px solid var(--card-border);
}

@keyframes slideUp { from { opacity: 0; transform: translateY(30px); } to { opacity: 1; transform: translateY(0); } }

.modal-icon {
    width: 70px; height: 70px;
    background: linear-gradient(145deg, #422006, #2d1a05);
    border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    margin: 0 auto 1.5rem;
    font-size: 2.2rem; color: #f59e0b;
}

.modal-icon.success {
    background: #0c4a6e;
    color: #16a34a;
}

.modal-icon.error {
    background: #7f1d1d;
    color: #fecaca;
}

.modal-title { font-size: 1.5rem; font-weight: 700; color: var(--text-primary); margin-bottom: 0.6rem; }
.modal-message { color: var(--text-secondary); font-size: 0.9rem; margin-bottom: 1.5rem; line-height: 1.4; }

.modal-timer button {
    background: #0ea5e9;
    color: white;
    border: none;
    border-radius: 40px;
    padding: 0.7rem 1.8rem;
    font-weight: 600;
    cursor: pointer;
    font-size: 0.9rem;
    transition: all 0.2s;
}

.modal-timer button:hover {
    background: #0284c7;
    transform: scale(1.02);
}

/* Loading */
.loading {
    display: inline-block;
    width: 20px; height: 20px;
    border: 3px solid rgba(255,255,255,0.3);
    border-top-color: white;
    border-radius: 50%;
    animation: spin 0.8s linear infinite;
}

@keyframes spin { to { transform: rotate(360deg); } }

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
    .welcome-message { font-size: 1.4rem; }
    .time-display { font-size: 2.2rem; }
    .info-grid { grid-template-columns: 1fr; }
    .actions-grid { grid-template-columns: 1fr; }
    .quick-links { grid-template-columns: 1fr; }
}

@media (max-width: 480px) {
    .main-content { padding: 0 1rem; }
    .time-card { padding: 1.2rem; }
    .time-display { font-size: 1.8rem; letter-spacing: 2px; }
}
</style>
</head>
<body>

<!-- Modals -->
<div class="modal-overlay" id="popupModal">
    <div class="modal-content">
        <div class="modal-icon"><i class="fas fa-door-open"></i></div>
        <h2 class="modal-title">Izin Keluar</h2>
        <p class="modal-message">✅ Data izin keluar telah dicatat.</p>
    </div>
</div>

<div class="modal-overlay" id="errorModal">
    <div class="modal-content">
        <div class="modal-icon error"><i class="fas fa-exclamation-triangle"></i></div>
        <h2 class="modal-title">Kuota Habis</h2>
        <p class="modal-message" id="errorMessage">⚠️ Maaf, kuota izin Anda sudah habis untuk hari ini.</p>
        <div class="modal-timer"><button onclick="closeErrorModal()">Tutup</button></div>
    </div>
</div>

<div class="modal-overlay" id="successModal">
    <div class="modal-content">
        <div class="modal-icon success"><i class="fas fa-check-circle"></i></div>
        <h2 class="modal-title">Berhasil</h2>
        <p class="modal-message" id="successMessage">✅ Kembali masuk berhasil dicatat</p>
    </div>
</div>

<!-- Navigation -->
<nav class="top-nav">
    <div class="nav-container">
        <div class="nav-left">
            <span class="nav-left-text">Dashboard Izin <span>Line Togel</span></span>
        </div>
        <div class="nav-center">
            <img src="https://cdn.areabermain.club/assets/cdn/az4/2025/04/23/20250423/a82bdc6fb564d0dff3671aeb9a4d1da5/logo.png" alt="LINE TOGEL">
        </div>
        <div class="nav-right">
            <div class="nav-user">
                <div class="nav-user-info">
                    <div class="nav-user-name"><?php echo htmlspecialchars($user['username'] ?? ''); ?></div>
                    <div class="nav-user-role"><?php echo htmlspecialchars($display_role); ?></div>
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
    <!-- Welcome -->
    <div class="welcome-section">
        <div class="welcome-message">Selamat Datang, <?php echo htmlspecialchars($display_name); ?></div>
        <div class="welcome-role"><?php echo htmlspecialchars($display_role); ?></div>
    </div>

    <!-- Time Card -->
    <div class="time-card">
        <div class="time-display" id="clock">00:00:00</div>
        <div class="date-display"><i class="fas fa-calendar-alt"></i> <span id="date"></span></div>
    </div>

    <!-- Current Out Card -->
    <div class="current-out-card" id="currentTimeDisplay">
        <div class="time-label">🕐 Jam Izin Keluar</div>
        <div class="time-value" id="currentTimeValue"><?php echo $latest_start_time_display; ?></div>
        <div class="duration-label">⏱️ Durasi</div>
        <div class="duration-value" id="durationValue">00:00:00</div>
        <div class="warning" id="durationWarning" style="display: none;">🚨 Segera Kembali, Batas 15 menit!</div>
    </div>

    <!-- Status Card -->
    <div class="status-card" id="statusCard">
        <div class="status-icon"><i class="fas <?php echo $status_info['icon'] ?? 'fa-check-circle'; ?>"></i></div>
        <div class="status-title">Status Saat Ini</div>
        <div class="status-text" id="statusText"><?php echo $status_info['text']; ?></div>
        <?php if($latest && !$is_currently_out && $latest['status'] == 'Pending'): ?>
        <div class="status-time"><i class="fas fa-clock"></i> <?php echo date('d M Y H:i', strtotime($latest['created_at'])); ?></div>
        <?php endif; ?>
    </div>

    <!-- Info Grid -->
    <div class="info-grid">
        <div class="info-card">
            <div class="info-icon yellow"><i class="fas fa-ticket-alt"></i></div>
            <div class="info-title">Sisa Izin</div>
            <div class="info-value" id="remainingPermits"><?php echo $remaining_permits; ?></div>
            <div class="info-subtitle"><?php echo $daily_limit; ?> izin/hari</div>
        </div>
        <div class="info-card">
            <div class="info-icon green"><i class="fas fa-check-circle"></i></div>
            <div class="info-title">Terpakai</div>
            <div class="info-value" id="usedPermits"><?php echo $used_permits; ?></div>
            <div class="info-subtitle">Hari ini</div>
        </div>
        <div class="info-card">
            <div class="info-icon blue"><i class="fas fa-calendar-check"></i></div>
            <div class="info-title">Total</div>
            <div class="info-value" id="totalPermits"><?php echo $daily_limit; ?></div>
            <div class="info-subtitle">Per hari</div>
        </div>
    </div>

    <!-- Actions -->
    <div class="actions-section">
        <div class="actions-grid">
            <button class="action-btn keluar" onclick="ajukanIzin('keluar')" id="btnKeluar" <?php echo $remaining_permits <= 0 || $is_currently_out ? 'disabled' : ''; ?>>
                <i class="fas fa-door-open"></i> Izin Keluar
            </button>
            <button class="action-btn masuk" onclick="ajukanIzin('masuk')" id="btnMasuk" <?php echo !$is_currently_out ? 'disabled' : ''; ?>>
                <i class="fas fa-door-closed"></i> Kembali Masuk
            </button>
        </div>
    </div>

    <!-- Quick Links -->
    <div class="quick-links">
        <a href="history.php" class="quick-link primary"><i class="fas fa-chart-bar"></i> Data Izin</a>
        <a href="ganti_password.php" class="quick-link info"><i class="fas fa-key"></i> Ganti Password</a>
        <?php if ($display_role === 'ADMIN'): ?>
        <a href="setting.php" class="quick-link info"><i class="fas fa-cog"></i> Pengaturan</a>
        <?php endif; ?>
    </div>
</div>

<!-- Footer -->
<footer class="footer">
    <p class="footer-text"><i class="fas fa-shield-alt"></i> &copy; 2026 LINE TOGEL - All Rights Reserved</p>
</footer>

<script>
let izinkeluarStartTime = null;
let durationInterval = null;

const isCurrentlyOut = <?php echo $is_currently_out ? 'true' : 'false'; ?>;
const latestStartTime = <?php echo $latest_start_timestamp ? $latest_start_timestamp : 'null'; ?>;
const csrfToken = '<?php echo $csrf_token; ?>';

function showErrorModal(message) {
    document.getElementById('errorMessage').textContent = message;
    document.getElementById('errorModal').classList.add('active');
}
function closeErrorModal() {
    document.getElementById('errorModal').classList.remove('active');
}

function showPopup() {
    const modal = document.getElementById('popupModal');
    modal.classList.add('active');
    setTimeout(() => {
        modal.classList.remove('active');
        location.reload();
    }, 1500);
}

function showSuccessModal(message) {
    document.getElementById('successMessage').textContent = message;
    const modal = document.getElementById('successModal');
    modal.classList.add('active');
    setTimeout(() => {
        modal.classList.remove('active');
        location.reload();
    }, 1500);
}

function initializeDashboard() {
    document.getElementById('currentTimeDisplay').classList.remove('active');
    if (durationInterval) clearInterval(durationInterval);
    if (isCurrentlyOut && latestStartTime) {
        izinkeluarStartTime = latestStartTime;
        document.getElementById('currentTimeDisplay').classList.add('active');
        document.getElementById('currentTimeValue').textContent = formatTime(latestStartTime);
        updateDuration();
        durationInterval = setInterval(updateDuration, 1000);
    } else {
        izinkeluarStartTime = null;
    }
}

function formatTime(timestamp) {
    const date = new Date(timestamp);
    return String(date.getHours()).padStart(2, '0') + ':' +
           String(date.getMinutes()).padStart(2, '0') + ':' +
           String(date.getSeconds()).padStart(2, '0');
}

function updateClock() { 
    const now = new Date(); 
    document.getElementById('clock').textContent = String(now.getHours()).padStart(2,'0')+':'+String(now.getMinutes()).padStart(2,'0')+':'+String(now.getSeconds()).padStart(2,'0'); 
    document.getElementById('date').textContent = now.toLocaleDateString('id-ID', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' }); 
}

function updateDuration() { 
    if (izinkeluarStartTime) { 
        const now = Date.now(), diff = now - izinkeluarStartTime; 
        if (diff < 0) return; 
        const totalSeconds = Math.floor(diff / 1000), 
              hours = Math.floor(totalSeconds / 3600), 
              minutes = Math.floor((totalSeconds % 3600) / 60), 
              seconds = totalSeconds % 60; 
        document.getElementById('durationValue').textContent = String(hours).padStart(2,'0')+':'+String(minutes).padStart(2,'0')+':'+String(seconds).padStart(2,'0'); 
        const warningEl = document.getElementById('durationWarning'); 
        if (totalSeconds >= 900) { 
            warningEl.style.display = 'inline-block'; 
        } else {
            warningEl.style.display = 'none';
        }
    } 
}

function ajukanIzin(type) { 
    const btn = document.getElementById(type === 'keluar' ? 'btnKeluar' : 'btnMasuk'); 
    if (type === 'masuk' && !isCurrentlyOut) { 
        alert('⚠️ Silahkan klik Izin keluar terlebih dahulu'); 
        return; 
    } 
    if (type === 'keluar') { 
        const remaining = parseInt(document.getElementById('remainingPermits').textContent); 
        if (remaining <= 0) { 
            showErrorModal('⚠️ Maaf, kuota izin Anda sudah habis untuk hari ini.'); 
            return; 
        } 
    } 
    btn.innerHTML = '<span class="loading"></span> Memproses...'; 
    btn.disabled = true; 
    const formData = new FormData(); 
    formData.append('type', type);
    formData.append('csrf_token', csrfToken);
    fetch('proses_izin.php', { method: 'POST', body: formData })
    .then(response => response.json())
    .then(data => { 
        if (data.success) {
            if (type === 'keluar') {
                showPopup();
            } else {
                showSuccessModal(data.message);
            }
        } else {
            alert('❌ ' + data.message);
            location.reload();
        }
    })
    .catch(error => { 
        console.error('Error:', error); 
        location.reload(); 
    }); 
}

document.addEventListener('DOMContentLoaded', function() {
    initializeDashboard();
    setInterval(updateClock, 1000); 
    updateClock();
});

setInterval(function() {
    fetch('extend_session.php')
    .then(response => response.json())
    .then(data => {
        if (!data.success) {
            window.location.href = 'login.php';
        }
    })
    .catch(() => {});
}, 60000);
</script>
</body>
</html>