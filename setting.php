<?php
date_default_timezone_set('Asia/Jakarta');
require 'config.php';

// Check authentication
if (!isset($_SESSION['user_id'])) { 
    header("Location: login.php"); 
    exit(); 
}

// Check if user is admin
$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT role FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user_role = $stmt->get_result()->fetch_assoc()['role'] ?? '';

if ($user_role !== 'admin') {
    header("Location: dashboard.php");
    exit();
}

// Ambil data user untuk navbar
$stmt = $conn->prepare("SELECT username, role FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$current_user = $stmt->get_result()->fetch_assoc();
$display_role = strtoupper($current_user['role'] ?? '');

// Warna role untuk navbar
$role_color = '#64748b';
if ($display_role === 'ADMIN') $role_color = '#ef4444';
elseif ($display_role === 'CS') $role_color = '#3b82f6';
elseif ($display_role === 'CS LINE') $role_color = '#8b5cf6';
elseif ($display_role === 'KKS') $role_color = '#10b981';
elseif ($display_role === 'KS') $role_color = '#f59e0b';
elseif ($display_role === 'KHMER') $role_color = '#ec4899';

$error = "";
$success = "";

// --- Ambil batas harian global dari role_limits (role = 'GLOBAL') ---
$daily_limit = 4; // default
$stmt = $conn->prepare("SELECT max_out FROM role_limits WHERE role = 'GLOBAL'");
$stmt->execute();
$result = $stmt->get_result();
if ($row = $result->fetch_assoc()) {
    $daily_limit = $row['max_out'];
}
$stmt->close();

// ============================================
// HANDLE POST REQUESTS
// ============================================

// Handle Delete Bulk Izin Hari Ini
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == 'delete_bulk_izin') {
    if (function_exists('validateCSRFToken') && !validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = "Token keamanan tidak valid!";
    } else {
        $staff_ids = isset($_POST['staff_ids']) ? explode(',', $_POST['staff_ids']) : [];
        $staff_ids = array_map('intval', $staff_ids);
        if (empty($staff_ids)) {
            $error = "Tidak ada staff yang dipilih!";
        } else {
            $ids = implode(',', $staff_ids);
            $today = date('Y-m-d');
            // Hapus izin hari ini (Approved) berdasarkan staff_name yang cocok dengan nama_staff atau username
            $sql = "DELETE p FROM permissions p 
                    INNER JOIN users u ON (TRIM(p.staff_name) = TRIM(u.nama_staff) OR TRIM(p.staff_name) = TRIM(u.username))
                    WHERE u.id IN ($ids) AND DATE(p.created_at) = '$today' AND p.status = 'Approved'";
            if ($conn->query($sql)) {
                $deleted = $conn->affected_rows;
                $success = "Berhasil menghapus $deleted izin keluar hari ini.";
            } else {
                $error = "Gagal menghapus: " . $conn->error;
            }
        }
    }
}

// Handle Update Role Limits
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == 'update_limits') {
    if (function_exists('validateCSRFToken') && !validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = "Token keamanan tidak valid!";
    } else {
        $roles = ['CS', 'CS LINE', 'KKS', 'KS', 'KHMER', 'admin'];
        foreach ($roles as $role) {
            $max_out = isset($_POST['max_' . str_replace(' ', '_', $role)]) ? intval($_POST['max_' . str_replace(' ', '_', $role)]) : 0;
            $stmt = $conn->prepare("INSERT INTO role_limits (role, max_out) VALUES (?, ?) ON DUPLICATE KEY UPDATE max_out = VALUES(max_out)");
            $stmt->bind_param("si", $role, $max_out);
            $stmt->execute();
            $stmt->close();
        }
        $success = "Batas keluar per role berhasil diperbarui!";
    }
}

// Handle Update Daily Limit
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == 'update_daily_limit') {
    if (function_exists('validateCSRFToken') && !validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = "Token keamanan tidak valid!";
    } else {
        $new_daily_limit = intval($_POST['daily_limit'] ?? 4);
        if ($new_daily_limit < 1) $new_daily_limit = 1;
        $stmt = $conn->prepare("INSERT INTO role_limits (role, max_out) VALUES ('GLOBAL', ?) ON DUPLICATE KEY UPDATE max_out = VALUES(max_out)");
        $stmt->bind_param("i", $new_daily_limit);
        if ($stmt->execute()) {
            $success = "Batas harian berhasil diperbarui!";
            $daily_limit = $new_daily_limit;
        } else {
            $error = "Gagal: " . $conn->error;
        }
        $stmt->close();
    }
}

// Handle Add IP
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == 'add_ip') {
    if (function_exists('validateCSRFToken') && !validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = "Token keamanan tidak valid!";
    } else {
        $ip = trim($_POST['ip_address'] ?? '');
        $description = trim($_POST['description'] ?? '');
        
        if (!filter_var($ip, FILTER_VALIDATE_IP)) {
            $error = "Format IP Address tidak valid!";
        } else {
            $stmt = $conn->prepare("INSERT INTO allowed_ips (ip_address, description) VALUES (?, ?)");
            $stmt->bind_param("ss", $ip, $description);
            if ($stmt->execute()) {
                $success = "IP Address berhasil ditambahkan!";
            } else {
                if ($conn->errno == 1062) {
                    $error = "IP Address sudah ada dalam daftar!";
                } else {
                    $error = "Gagal menambahkan IP: " . $conn->error;
                }
            }
            $stmt->close();
        }
    }
}

// Handle Delete IP
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == 'delete_ip') {
    if (function_exists('validateCSRFToken') && !validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = "Token keamanan tidak valid!";
    } else {
        $ip_id = intval($_POST['ip_id'] ?? 0);
        $stmt = $conn->prepare("DELETE FROM allowed_ips WHERE id = ?");
        $stmt->bind_param("i", $ip_id);
        if ($stmt->execute()) {
            $success = "IP Address berhasil dihapus!";
        } else {
            $error = "Gagal menghapus IP: " . $conn->error;
        }
        $stmt->close();
    }
}

// Handle Delete Staff
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == 'delete') {
    if (function_exists('validateCSRFToken') && !validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = "Token keamanan tidak valid!";
    } else {
        $staff_id = intval($_POST['staff_id'] ?? 0);
        if ($staff_id == $user_id) {
            $error = "Anda tidak dapat menghapus akun Anda sendiri!";
        } else {
            $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
            $stmt->bind_param("i", $staff_id);
            if ($stmt->execute()) {
                $success = "Staff berhasil dihapus!";
                echo "<meta http-equiv='refresh' content='1;url=setting.php?tab=staff'>";
            } else {
                $error = "Gagal menghapus staff: " . $conn->error;
            }
            $stmt->close();
        }
    }
}

// Handle Add Staff
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == 'add') {
    if (function_exists('validateCSRFToken') && !validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = "Token keamanan tidak valid!";
    } else {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $nama_staff = trim($_POST['nama_staff'] ?? '');
        $role = $_POST['role'] ?? '';

        if (empty($username) || empty($password) || empty($nama_staff) || empty($role)) {
            $error = "Semua field harus diisi!";
        } elseif (strlen($username) < 3) {
            $error = "Username minimal 3 karakter!";
        } elseif (strlen($password) < 1) {
            $error = "Password minimal 1 karakter!";
        } else {
            $stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
            $stmt->bind_param("s", $username);
            $stmt->execute();
            if ($stmt->get_result()->fetch_assoc()) {
                $error = "Username sudah digunakan!";
            } else {
                $stmt = $conn->prepare("INSERT INTO users (username, password, nama_staff, role) VALUES (?, ?, ?, ?)");
                $stmt->bind_param("ssss", $username, $password, $nama_staff, $role);
                if ($stmt->execute()) {
                    $success = "Staff berhasil ditambahkan!";
                    echo "<meta http-equiv='refresh' content='1;url=setting.php?tab=staff'>";
                } else {
                    $error = "Gagal menambahkan staff: " . $conn->error;
                }
                $stmt->close();
            }
        }
    }
}

// Ambil staff dengan urutan dan hitung izin hari ini
$staff_list = $conn->query("
    SELECT u.*, 
        (SELECT COUNT(*) FROM permissions p 
         WHERE (TRIM(p.staff_name) = TRIM(u.nama_staff) OR TRIM(p.staff_name) = TRIM(u.username)) 
         AND p.status = 'Approved' 
         AND DATE(p.created_at) = CURDATE()) as izin_hari_ini
    FROM users u 
    ORDER BY FIELD(u.role, 'admin', 'CS LINE', 'CS', 'KKS', 'KS', 'KHMER'), u.id ASC
");

// Ambil role limits
$role_limits = [];
$result = $conn->query("SELECT role, max_out FROM role_limits");
while ($row = $result->fetch_assoc()) {
    $role_limits[$row['role']] = $row['max_out'];
}

// Ambil daftar IP
$ip_list = $conn->query("SELECT * FROM allowed_ips ORDER BY created_at DESC");

$csrf_token = generateCSRFToken();

// Determine active tab
$active_tab = isset($_GET['tab']) ? $_GET['tab'] : 'staff';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Pengaturan Staff - LINE TOGEL</title>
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
    --table-header-bg: #1e293b;
    --table-row-hover: #334155;
    --role-bg: #1e40af;
    --role-color: #dbeafe;
    --admin-bg: #7f1d1d;
    --admin-color: #fecaca;
    --group-row-bg: #334155;
    --group-row-hover: #475569;
    --page-title: #ffffff;
    --page-subtitle: #ffffff;
    --tab-color: #ffffff;
    --tab-hover-bg: #1e293b;
    --tab-hover-color: #ffffff;
    --tab-active-bg: #0ea5e9;
    --tab-active-color: white;
    --izin-count-bg: #334155;
    --izin-count-color: #f1f5f9;
    --izin-count-used-bg: #854d0e;
    --izin-count-used-color: #fef3c7;
}

.role-card-admin { background: linear-gradient(145deg, #1e293b, #0f172a); }
.role-card-csline { background: linear-gradient(145deg, #0c4a6e, #075985); }
.role-card-cs { background: linear-gradient(145deg, #365314, #3f6212); }
.role-card-kks { background: linear-gradient(145deg, #7c2d12, #9a3412); }
.role-card-ks { background: linear-gradient(145deg, #1e293b, #334155); }
.role-card-khmer { background: linear-gradient(145deg, #831843, #9d174d); }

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
    max-width: 1000px;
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
    font-size: 1.6rem;
    font-weight: 700;
    color: var(--page-title);
    margin-bottom: 0.3rem;
}

.page-subtitle {
    color: var(--page-subtitle);
    font-size: 0.85rem;
}

.tab-nav {
    display: flex;
    justify-content: center;
    gap: 1rem;
    margin-bottom: 2rem;
    border-bottom: 1px solid var(--card-border);
    padding-bottom: 0.5rem;
    flex-wrap: wrap;
}

.tab-link {
    padding: 0.6rem 1.5rem;
    border-radius: 40px;
    background: rgba(255, 255, 255, 0.5);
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

.form-card {
    background: var(--card-bg);
    backdrop-filter: blur(8px);
    border-radius: 24px;
    padding: 1.5rem;
    border: 1px solid var(--card-border);
    margin-bottom: 1.5rem;
    box-shadow: 0 8px 24px -10px var(--shadow-color);
}

.form-title {
    font-size: 1.2rem;
    font-weight: 700;
    color: var(--text-primary);
    margin-bottom: 1.2rem;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
}

.form-title i { color: #0ea5e9; }

.form-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1rem;
    margin-bottom: 1.2rem;
}

.form-group {
    margin-bottom: 0.5rem;
}

.form-label {
    display: block;
    font-weight: 600;
    color: var(--text-primary);
    font-size: 0.8rem;
    margin-bottom: 0.3rem;
}

.form-control {
    width: 100%;
    padding: 0.6rem 0.8rem;
    font-size: 0.85rem;
    border: 1px solid var(--input-border);
    border-radius: 16px;
    background: var(--input-bg);
    color: var(--text-primary);
    transition: all 0.2s ease;
}

.form-control:focus {
    outline: none;
    border-color: #0ea5e9;
    box-shadow: 0 0 0 3px rgba(14, 165, 233, 0.1);
}

.btn-submit {
    padding: 0.7rem 2rem;
    background: linear-gradient(145deg, #0ea5e9, #0284c7);
    color: white;
    border: none;
    border-radius: 40px;
    font-size: 0.9rem;
    font-weight: 600;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
    transition: all 0.2s ease;
    box-shadow: 0 6px 12px -6px #0ea5e9;
}

.btn-submit:hover {
    transform: translateY(-2px);
    box-shadow: 0 10px 20px -8px #0ea5e9;
}

.form-actions {
    text-align: center;
    margin-top: 1rem;
}

.table-card {
    background: var(--card-bg);
    backdrop-filter: blur(8px);
    border-radius: 24px;
    padding: 1.5rem;
    border: 1px solid var(--card-border);
    box-shadow: 0 8px 24px -10px var(--shadow-color);
}

.table-title {
    font-size: 1.2rem;
    font-weight: 700;
    color: var(--text-primary);
    margin-bottom: 1.2rem;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
}

.table-title i { color: #0ea5e9; }

.table-responsive {
    overflow-x: auto;
}

.data-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 0.8rem;
}

.data-table thead {
    background: var(--table-header-bg);
}

.data-table th {
    padding: 0.8rem 1rem;
    text-align: center;
    font-weight: 600;
    color: var(--text-primary);
    text-transform: uppercase;
    letter-spacing: 0.5px;
    border-bottom: 1px solid var(--card-border);
}

.data-table td {
    padding: 0.8rem 1rem;
    border-bottom: 1px solid var(--card-border);
    text-align: center;
    vertical-align: middle;
    color: var(--text-primary);
}

.data-table tbody tr:hover {
    background: var(--table-row-hover);
}

.role-badge {
    display: inline-block;
    padding: 0.2rem 0.8rem;
    border-radius: 40px;
    font-size: 0.7rem;
    font-weight: 600;
    background: var(--role-bg);
    color: var(--role-color);
}
.role-badge.admin {
    background: var(--admin-bg);
    color: var(--admin-color);
}

.izin-count {
    display: inline-block;
    padding: 0.2rem 0.6rem;
    border-radius: 30px;
    font-weight: 600;
    margin-right: 0.3rem;
    background: var(--izin-count-bg);
    color: var(--izin-count-color);
}

.izin-count.used {
    background: var(--izin-count-used-bg);
    color: var(--izin-count-used-color);
}

.btn-delete, .btn-edit {
    padding: 0.4rem 0.8rem;
    border: none;
    border-radius: 30px;
    font-size: 0.7rem;
    font-weight: 600;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 0.3rem;
    transition: all 0.2s ease;
}
.btn-delete { background: #ef4444; color: white; }
.btn-delete:hover { background: #dc2626; transform: translateY(-2px); }
.btn-edit { background: #3b82f6; color: white; }
.btn-edit:hover { background: #2563eb; transform: translateY(-2px); }
.btn-hapus-izin {
    background: #ef4444; color: white; border: none; border-radius: 30px;
    padding: 0.2rem 0.6rem; font-size: 0.65rem; font-weight: 600;
    cursor: pointer; display: inline-flex; align-items: center; gap: 0.2rem;
}

.modal {
    display: none;
    position: fixed;
    z-index: 9999;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background: rgba(0,0,0,0.6);
    backdrop-filter: blur(6px);
    align-items: center;
    justify-content: center;
}
.modal.active {
    display: flex;
    animation: fadeIn 0.3s ease;
}
@keyframes fadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}
.modal-content {
    background: var(--card-bg);
    border-radius: 32px;
    padding: 1.8rem;
    max-width: 500px;
    width: 90%;
    max-height: 80vh;
    overflow-y: auto;
    box-shadow: 0 25px 50px var(--shadow-color);
    animation: slideUp 0.4s ease;
    border: 1px solid var(--card-border);
}
@keyframes slideUp {
    from { opacity: 0; transform: translateY(30px); }
    to { opacity: 1; transform: translateY(0); }
}
.modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1.2rem;
}
.modal-title {
    font-size: 1.2rem;
    font-weight: 700;
    color: var(--text-primary);
}
.modal-close {
    background: none;
    border: none;
    font-size: 1.5rem;
    cursor: pointer;
    color: var(--text-secondary);
}
.modal-close:hover {
    color: var(--text-primary);
}
.modal-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 0.8rem;
}
.modal-table th {
    background: var(--table-header-bg);
    padding: 0.6rem;
    text-align: center;
    font-weight: 600;
    color: var(--text-primary);
}
.modal-table td {
    padding: 0.6rem;
    border-bottom: 1px solid var(--card-border);
    text-align: center;
    color: var(--text-primary);
}
.modal-loading {
    text-align: center;
    padding: 2rem;
    color: var(--text-secondary);
}

.alert {
    padding: 0.8rem 1.2rem;
    border-radius: 40px;
    margin-bottom: 1.2rem;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
    font-size: 0.8rem;
    animation: slideIn 0.3s ease;
}
@keyframes slideIn {
    from { opacity: 0; transform: translateY(-10px); }
    to { opacity: 1; transform: translateY(0); }
}
.alert-error { background: #7f1d1d; color: #fecaca; }
.alert-success { background: #0c4a6e; color: #a5f3fc; }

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

.role-limit-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 1.5rem;
    margin: 1.5rem 0;
}

.role-limit-card {
    backdrop-filter: blur(10px);
    border-radius: 24px;
    padding: 1.5rem 1rem;
    text-align: center;
    box-shadow: 0 10px 20px -10px var(--shadow-color);
    transition: transform 0.2s ease, box-shadow 0.2s ease;
    border: 1px solid rgba(255,255,255,0.5);
}

.role-limit-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 20px 30px -12px var(--shadow-color);
}

.role-icon {
    font-size: 2.2rem;
    color: var(--text-primary);
    margin-bottom: 0.5rem;
}

.role-name {
    font-weight: 700;
    font-size: 1.1rem;
    color: var(--text-primary);
    margin-bottom: 1rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.role-input .form-control {
    width: 100%;
    max-width: 100px;
    margin: 0 auto;
    text-align: center;
    font-weight: 600;
    font-size: 1.2rem;
    border-radius: 40px;
    border: 2px solid rgba(255,255,255,0.8);
    background: rgba(255,255,255,0.6);
    backdrop-filter: blur(4px);
    box-shadow: 0 2px 5px rgba(0,0,0,0.05);
    -moz-appearance: textfield;
    appearance: textfield;
    color: var(--text-primary);
}

.role-input .form-control:focus {
    border-color: #0ea5e9;
    background: var(--input-bg);
}

/* IP Access */
.ip-list-container {
    background: var(--card-bg);
    backdrop-filter: blur(8px);
    border-radius: 24px;
    padding: 1.5rem;
    border: 1px solid var(--card-border);
    box-shadow: 0 8px 24px -10px var(--shadow-color);
    margin-top: 1.5rem;
}

.ip-list-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1.5rem;
    padding-bottom: 0.5rem;
    border-bottom: 1px solid var(--card-border);
}

.ip-list-header h3 {
    font-size: 1.2rem;
    font-weight: 700;
    color: var(--text-primary);
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.ip-list-header h3 i { color: #0ea5e9; }

.ip-stats {
    background: #0ea5e9;
    color: white;
    padding: 0.3rem 1rem;
    border-radius: 40px;
    font-size: 0.8rem;
    font-weight: 600;
}

.ip-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
    gap: 1.2rem;
}

.ip-card {
    background: var(--card-bg);
    border-radius: 20px;
    padding: 1.2rem;
    box-shadow: 0 8px 16px -8px var(--shadow-color);
    transition: all 0.2s ease;
    border: 1px solid var(--card-border);
}

.ip-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 16px 24px -12px var(--shadow-color);
}

.ip-card-inner {
    display: flex;
    flex-direction: column;
    gap: 0.8rem;
    text-align: center;
}

.ip-address {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
    background: var(--input-bg);
    padding: 0.5rem 1rem;
    border-radius: 40px;
    font-size: 0.9rem;
    font-weight: 600;
    color: var(--text-primary);
    border: 1px solid var(--input-border);
}

.ip-address i {
    color: #0ea5e9;
    font-size: 1rem;
}

.ip-address code {
    background: transparent;
    font-family: 'Inter', monospace;
    color: var(--text-primary);
}

.ip-description {
    padding: 0.3rem 0.5rem;
    color: var(--text-secondary);
    font-size: 0.9rem;
    min-height: 2.5rem;
}

.ip-meta {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.3rem;
    color: var(--text-secondary);
    font-size: 0.75rem;
    padding: 0.3rem 0.5rem;
    border-top: 1px dashed var(--card-border);
    margin-top: 0.3rem;
}

.ip-actions {
    display: flex;
    justify-content: center;
}

.btn-ip-delete {
    background: #ef4444;
    color: white;
    border: none;
    border-radius: 30px;
    padding: 0.4rem 1rem;
    font-size: 0.75rem;
    font-weight: 600;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 0.3rem;
    transition: all 0.2s ease;
}

.btn-ip-delete:hover {
    background: #dc2626;
    transform: scale(1.05);
}

.info-card {
    background: var(--card-bg);
    backdrop-filter: blur(8px);
    border-radius: 24px;
    padding: 1.5rem;
    border: 1px solid var(--card-border);
    margin-top: 1.5rem;
    box-shadow: 0 8px 24px -10px var(--shadow-color);
}

.info-card-title {
    font-size: 1.1rem;
    font-weight: 700;
    color: var(--text-primary);
    margin-bottom: 1rem;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.info-card-title i {
    color: #0ea5e9;
}

.info-card-content {
    color: var(--text-secondary);
    font-size: 0.9rem;
    line-height: 1.6;
}

.btn-cancel {
    padding: 0.6rem 2rem;
    background: #475569;
    color: white;
    border: none;
    border-radius: 40px;
    font-size: 0.9rem;
    font-weight: 600;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
    transition: all 0.2s ease;
    box-shadow: 0 6px 12px -6px #1e293b;
}

.btn-cancel:hover {
    background: #334155;
    transform: translateY(-2px);
    box-shadow: 0 10px 20px -8px #0f172a;
}

.btn-delete-confirm {
    padding: 0.6rem 2rem;
    background: #ef4444;
    color: white;
    border: none;
    border-radius: 40px;
    font-size: 0.9rem;
    font-weight: 600;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
    transition: all 0.2s ease;
    box-shadow: 0 6px 12px -6px #b91c1c;
}

.btn-delete-confirm:hover {
    background: #dc2626;
    transform: translateY(-2px);
    box-shadow: 0 10px 20px -8px #7f1d1d;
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
    .tab-nav { flex-direction: column; align-items: center; }
    .form-grid { grid-template-columns: 1fr; }
    .role-limit-grid { grid-template-columns: 1fr; }
}
</style>
</head>
<body>

<!-- Navigation -->
<nav class="top-nav">
    <div class="nav-container">
        <div class="nav-left">
            <span class="nav-left-text">Pengaturan Staff <span>Line Togel</span></span>
        </div>
        <div class="nav-center">
            <img src="https://cdn.areabermain.club/assets/cdn/az4/2025/04/23/20250423/a82bdc6fb564d0dff3671aeb9a4d1da5/logo.png" alt="LINE TOGEL">
        </div>
        <div class="nav-right">
            <div class="nav-user">
                <div class="nav-user-info">
                    <div class="nav-user-name"><?php echo htmlspecialchars($current_user['username'] ?? ''); ?></div>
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
    <a href="dashboard.php" class="back-btn"><i class="fas fa-arrow-left"></i> Kembali</a>

    <div class="page-header">
        <h1 class="page-title">Pengaturan Staff</h1>
        <p class="page-subtitle">Kelola data staff, batas izin, dan akses IP</p>
    </div>

    <!-- Tab Navigation -->
    <div class="tab-nav">
        <a href="?tab=staff" class="tab-link <?php echo $active_tab == 'staff' ? 'active' : ''; ?>"><i class="fas fa-users"></i> Data Staff</a>
        <a href="?tab=limits" class="tab-link <?php echo $active_tab == 'limits' ? 'active' : ''; ?>"><i class="fas fa-clock"></i> Batas Keluar</a>
        <a href="?tab=ip" class="tab-link <?php echo $active_tab == 'ip' ? 'active' : ''; ?>"><i class="fas fa-network-wired"></i> IP Access</a>
    </div>

    <?php if($error): ?>
    <div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>
    <?php if($success): ?>
    <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>

    <?php if ($active_tab == 'staff'): ?>
        <!-- ===== TAB DATA STAFF ===== -->
        <!-- Form Tambah Staff -->
        <div class="form-card">
            <div class="form-title"><i class="fas fa-user-plus"></i> Tambah Staff Baru</div>
            <form method="POST">
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label"><i class="fas fa-user"></i> Username</label>
                        <input type="text" name="username" class="form-control" placeholder="Username" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label"><i class="fas fa-lock"></i> Password</label>
                        <input type="password" name="password" class="form-control" placeholder="Password" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label"><i class="fas fa-id-card"></i> Nama Staff</label>
                        <input type="text" name="nama_staff" class="form-control" placeholder="Nama lengkap" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label"><i class="fas fa-tag"></i> Role</label>
                        <select name="role" class="form-control" required>
                            <option value="">Pilih Role</option>
                            <option value="CS">CS</option>
                            <option value="CS LINE">CS LINE</option>
                            <option value="KKS">KKS</option>
                            <option value="KS">KS</option>
                            <option value="KHMER">KHMER</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn-submit"><i class="fas fa-save"></i> Simpan</button>
                </div>
            </form>
        </div>

        <!-- Bulk Delete Izin Hari Ini -->
        <div style="margin-bottom: 1rem; display: flex; justify-content: flex-end;">
            <form method="POST" id="bulkDeleteForm" onsubmit="return confirm('Yakin ingin menghapus semua izin hari ini untuk staff yang dipilih?')">
                <input type="hidden" name="action" value="delete_bulk_izin">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                <input type="hidden" name="staff_ids" id="selectedStaffIds">
                <button type="submit" class="btn-delete" style="padding:0.6rem 1.2rem;"><i class="fas fa-trash"></i> Hapus Izin Hari Ini (Terpilih)</button>
            </form>
        </div>

        <!-- Daftar Staff -->
        <div class="table-card">
            <div class="table-title"><i class="fas fa-users"></i> Daftar Staff</div>
            <div class="table-responsive">
                <table class="data-table" id="staffTable">
                    <thead>
                        <tr>
                            <th style="width: 40px;"><input type="checkbox" id="selectAll" onclick="toggleAll(this)"></th>
                            <th>Avatar</th>
                            <th>Username</th>
                            <th>Nama Staff</th>
                            <th>Role</th>
                            <th>Izin Hari Ini</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if ($staff_list && $staff_list->num_rows > 0): 
                        while($row = $staff_list->fetch_assoc()):
                            // Buat inisial dari nama staff
                            $full_name = $row['nama_staff'];
                            $pos = strpos($full_name, '(');
                            if ($pos !== false) {
                                $name_part = trim(substr($full_name, 0, $pos));
                            } else {
                                $name_part = trim($full_name);
                            }
                            $kata = explode(' ', $name_part);
                            $kata = array_filter($kata);
                            $inisial = '';
                            if (count($kata) >= 2) {
                                $inisial = strtoupper(substr($kata[0], 0, 1)) . strtoupper(substr($kata[1], 0, 1));
                            } elseif (count($kata) == 1) {
                                $inisial = strtoupper(substr($kata[0], 0, 1));
                            } else {
                                $inisial = '?';
                            }
                            $warna = ['#0ea5e9', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6', '#ec4899'];
                            $warna_acak = $warna[crc32($row['id']) % count($warna)];
                        ?>
                        <tr>
                            <td><input type="checkbox" class="staff-checkbox" value="<?php echo $row['id']; ?>"></td>
                            <td>
                                <div style="width:40px; height:40px; border-radius:50%; background:<?php echo $warna_acak; ?>; display:flex; align-items:center; justify-content:center; margin:0 auto; color:white; font-weight:700; font-size:1rem; text-transform:uppercase; box-shadow:0 4px 8px rgba(0,0,0,0.1);">
                                    <?php echo $inisial; ?>
                                </div>
                            </td>
                            <td><?php echo htmlspecialchars($row['username']); ?></td>
                            <td><?php echo htmlspecialchars($row['nama_staff']); ?></td>
                            <td><span class="role-badge <?php echo $row['role']==='admin'?'admin':''; ?>"><?php echo htmlspecialchars($row['role']); ?></span></td>
                            <td>
                                <span class="izin-count <?php echo $row['izin_hari_ini'] > 0 ? 'used' : ''; ?>"><?php echo $row['izin_hari_ini']; ?></span>
                                <?php if ($row['izin_hari_ini'] > 0): ?>
                                    <button class="btn-edit" style="padding:0.2rem 0.6rem; font-size:0.65rem;" onclick="editIzin(<?php echo $row['id']; ?>, '<?php echo htmlspecialchars($row['nama_staff']); ?>')"><i class="fas fa-eye"></i></button>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($row['id'] != $user_id): ?>
                                    <button class="btn-edit" onclick="openEditRoleModal(<?php echo $row['id']; ?>, '<?php echo htmlspecialchars($row['username']); ?>', '<?php echo htmlspecialchars($row['role']); ?>')" title="Edit role"><i class="fas fa-pencil-alt"></i></button>
                                    <button class="btn-icon" style="background:#f59e0b; color:white; border:none; border-radius:30px; padding:0.4rem 0.8rem; font-size:0.7rem; cursor:pointer; margin:0 2px;" onclick="openResetModal(<?php echo $row['id']; ?>, '<?php echo htmlspecialchars($row['username']); ?>')" title="Reset password"><i class="fas fa-key"></i></button>
                                    <button class="btn-delete" onclick="openDeleteModal(<?php echo $row['id']; ?>, '<?php echo htmlspecialchars($row['username']); ?>')" title="Hapus"><i class="fas fa-trash"></i></button>
                                <?php else: ?>
                                    <span style="color:var(--text-secondary);">(Anda)</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; else: ?>
                        <tr><td colspan="7" style="padding:2rem; color:var(--text-secondary);"><i class="fas fa-inbox" style="font-size:2rem; margin-bottom:0.5rem; display:block;"></i>Belum ada data staff</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    <?php elseif ($active_tab == 'limits'): ?>
        <!-- ===== TAB BATAS KELUAR ===== -->
        <!-- Batas Harian Global -->
        <div class="form-card" style="margin-bottom:1.5rem;">
            <div class="form-title"><i class="fas fa-calendar-day"></i> Batas Izin Keluar Per Hari (Global)</div>
            <form method="POST">
                <input type="hidden" name="action" value="update_daily_limit">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                <div style="display: flex; gap: 1rem; align-items: center; justify-content: center; flex-wrap: wrap;">
                    <div style="width: 200px;">
                        <input type="number" name="daily_limit" class="form-control" value="<?php echo $daily_limit; ?>" min="1" required style="text-align:center; font-size:1.5rem;">
                    </div>
                    <button type="submit" class="btn-submit"><i class="fas fa-save"></i> Simpan</button>
                </div>
            </form>
        </div>

        <!-- Batas Maksimal Izin Keluar Bersamaan per Role -->
        <div class="form-card limits-form">
            <div class="form-title"><i class="fas fa-clock"></i> Atur Batas Maksimal Izin Keluar Bersamaan per Role</div>
            <form method="POST">
                <input type="hidden" name="action" value="update_limits">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">

                <div class="role-limit-grid">
                    <!-- ADMIN -->
                    <div class="role-limit-card role-card-admin">
                        <div class="role-icon"><i class="fas fa-crown"></i></div>
                        <div class="role-name">Admin</div>
                        <div class="role-input">
                            <input type="number" name="max_admin" class="form-control" value="<?php echo $role_limits['admin'] ?? 0; ?>" min="0" required>
                        </div>
                    </div>
                    <!-- CS LINE -->
                    <div class="role-limit-card role-card-csline">
                        <div class="role-icon"><i class="fas fa-headset"></i></div>
                        <div class="role-name">CS LINE</div>
                        <div class="role-input">
                            <input type="number" name="max_CS_LINE" class="form-control" value="<?php echo $role_limits['CS LINE'] ?? 1; ?>" min="0" required>
                        </div>
                    </div>
                    <!-- CS -->
                    <div class="role-limit-card role-card-cs">
                        <div class="role-icon"><i class="fas fa-users"></i></div>
                        <div class="role-name">CS</div>
                        <div class="role-input">
                            <input type="number" name="max_CS" class="form-control" value="<?php echo $role_limits['CS'] ?? 3; ?>" min="0" required>
                        </div>
                    </div>
                    <!-- KKS -->
                    <div class="role-limit-card role-card-kks">
                        <div class="role-icon"><i class="fas fa-user-tie"></i></div>
                        <div class="role-name">KKS</div>
                        <div class="role-input">
                            <input type="number" name="max_KKS" class="form-control" value="<?php echo $role_limits['KKS'] ?? 1; ?>" min="0" required>
                        </div>
                    </div>
                    <!-- KS -->
                    <div class="role-limit-card role-card-ks">
                        <div class="role-icon"><i class="fas fa-briefcase"></i></div>
                        <div class="role-name">KS</div>
                        <div class="role-input">
                            <input type="number" name="max_KS" class="form-control" value="<?php echo $role_limits['KS'] ?? 3; ?>" min="0" required>
                        </div>
                    </div>
                    <!-- KHMER -->
                    <div class="role-limit-card role-card-khmer">
                        <div class="role-icon"><i class="fas fa-language"></i></div>
                        <div class="role-name">KHMER</div>
                        <div class="role-input">
                            <input type="number" name="max_KHMER" class="form-control" value="<?php echo $role_limits['KHMER'] ?? 1; ?>" min="0" required>
                        </div>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn-submit"><i class="fas fa-save"></i> Simpan</button>
                </div>
            </form>
        </div>

    <?php elseif ($active_tab == 'ip'): ?>
        <!-- ===== TAB IP ACCESS ===== -->
        <div class="form-card ip-form">
            <div class="form-title"><i class="fas fa-shield-alt"></i> Tambah IP Address</div>
            <form method="POST">
                <input type="hidden" name="action" value="add_ip">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                <div style="display: flex; gap: 1rem; align-items: flex-end; flex-wrap: wrap;">
                    <div style="flex: 2; min-width: 200px;">
                        <label class="form-label">IP Address</label>
                        <input type="text" name="ip_address" class="form-control" placeholder="Contoh: 192.168.1.1" required>
                    </div>
                    <div style="flex: 2; min-width: 200px;">
                        <label class="form-label">Keterangan (opsional)</label>
                        <input type="text" name="description" class="form-control" placeholder="Misal: Kantor Pusat">
                    </div>
                    <div style="flex: 0 0 auto;">
                        <button type="submit" class="btn-submit" style="padding: 0.6rem 2rem;"><i class="fas fa-plus"></i> Tambah</button>
                    </div>
                </div>
                <small style="color:var(--text-secondary); display: block; margin-top: 0.8rem;">
                    <i class="fas fa-info-circle"></i> IP yang tidak terdaftar tidak akan bisa mengakses dashboard (kecuali admin).
                </small>
            </form>
        </div>

        <!-- Daftar IP -->
        <div class="ip-list-container">
            <div class="ip-list-header">
                <h3><i class="fas fa-network-wired"></i> Daftar IP yang Diizinkan</h3>
                <span class="ip-stats">Total: <?php echo $ip_list->num_rows; ?> IP</span>
            </div>

            <?php if ($ip_list && $ip_list->num_rows > 0): ?>
                <div class="ip-grid">
                    <?php while($row = $ip_list->fetch_assoc()): ?>
                        <div class="ip-card">
                            <div class="ip-card-inner">
                                <div class="ip-address">
                                    <i class="fas fa-ip"></i>
                                    <code><?php echo htmlspecialchars($row['ip_address']); ?></code>
                                </div>
                                <div class="ip-description">
                                    <?php echo htmlspecialchars($row['description'] ?: '-'); ?>
                                </div>
                                <div class="ip-meta">
                                    <i class="far fa-calendar-alt"></i> <?php echo date('d M Y H:i', strtotime($row['created_at'])); ?>
                                </div>
                                <div class="ip-actions">
                                    <form method="POST" onsubmit="return confirm('Hapus IP <?php echo htmlspecialchars($row['ip_address']); ?>?')">
                                        <input type="hidden" name="action" value="delete_ip">
                                        <input type="hidden" name="ip_id" value="<?php echo $row['id']; ?>">
                                        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                                        <button type="submit" class="btn-ip-delete"><i class="fas fa-trash-alt"></i> Hapus</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div style="text-align:center; padding:2rem; color:var(--text-secondary);">
                    <i class="fas fa-inbox" style="font-size:3rem; margin-bottom:1rem;"></i>
                    <p>Belum ada IP yang ditambahkan.</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Info tambahan -->
        <div class="info-card">
            <div class="info-card-title"><i class="fas fa-info-circle"></i> Informasi</div>
            <div class="info-card-content">
                <p>✔️ IP yang tidak terdaftar tidak akan dapat mengakses halaman dashboard, history, dan lainnya (kecuali halaman login dan pengaturan ini).</p>
                <p>✔️ Jika Anda menambahkan IP sendiri, pastikan IP Anda saat ini tercantum agar tidak terkunci.</p>
                <p>IP Anda saat ini: <strong><?php echo $_SERVER['REMOTE_ADDR']; ?></strong></p>
            </div>
        </div>

    <?php endif; ?>
</div>

<!-- Modal Edit Izin -->
<div class="modal" id="editIzinModal">
    <div class="modal-content">
        <div class="modal-header">
            <h2 class="modal-title" id="modalStaffName"></h2>
            <button class="modal-close" onclick="closeModal()">&times;</button>
        </div>
        <div id="modalContent">
            <div class="modal-loading" id="modalLoading">Memuat data izin...</div>
            <div id="modalTableContainer" style="display:none;">
                <table class="modal-table">
                    <thead><tr><th>Jam Keluar</th><th>Durasi</th><th>Aksi</th></tr></thead>
                    <tbody id="modalTableBody"></tbody>
                </table>
            </div>
            <div id="modalEmpty" style="display:none; color:var(--text-secondary); padding:1rem;">Tidak ada izin hari ini.</div>
        </div>
    </div>
</div>

<!-- Modal Edit Role -->
<div class="modal" id="editRoleModal">
    <div class="modal-content" style="max-width: 400px;">
        <div class="modal-header">
            <h2 class="modal-title">Edit Role Staff</h2>
            <button class="modal-close" onclick="closeRoleModal()">&times;</button>
        </div>
        <div class="modal-body" style="padding: 1rem 0;">
            <p id="roleStaffName" style="font-weight: 600; margin-bottom: 1rem;"></p>
            <form id="editRoleForm">
                <input type="hidden" name="staff_id" id="editRoleStaffId">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                <div class="form-group" style="text-align: center;">
                    <label class="form-label" for="newRole">Pilih Role Baru</label>
                    <select name="role" id="newRole" class="form-control" style="text-align: center;" required>
                        <option value="CS">CS</option>
                        <option value="CS LINE">CS LINE</option>
                        <option value="KKS">KKS</option>
                        <option value="KS">KS</option>
                        <option value="KHMER">KHMER</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>
                <div style="display: flex; gap: 1rem; justify-content: center; margin-top: 1.5rem;">
                    <button type="button" class="btn-cancel" onclick="closeRoleModal()">Batal</button>
                    <button type="submit" class="btn-submit" style="padding: 0.6rem 2rem;">Simpan</button>
                </div>
            </form>
            <div id="roleEditMessage" style="margin-top: 1rem; text-align: center;"></div>
        </div>
    </div>
</div>

<!-- Modal Reset Password -->
<div class="modal" id="resetPasswordModal">
    <div class="modal-content" style="max-width: 400px;">
        <div class="modal-header">
            <h2 class="modal-title">Reset Password Staff</h2>
            <button class="modal-close" onclick="closeResetModal()">&times;</button>
        </div>
        <div class="modal-body" style="padding: 1rem 0;">
            <p id="resetStaffName" style="font-weight: 600; margin-bottom: 1rem;"></p>
            <form id="resetPasswordForm">
                <input type="hidden" name="staff_id" id="resetStaffId">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                <div class="form-group">
                    <label class="form-label" for="new_password_reset">Password Baru</label>
                    <input type="password" name="new_password" id="new_password_reset" class="form-control" placeholder="Masukkan password baru" required minlength="1">
                </div>
                <div class="form-group">
                    <label class="form-label" for="confirm_password_reset">Konfirmasi Password Baru</label>
                    <input type="password" name="confirm_password" id="confirm_password_reset" class="form-control" placeholder="Ulangi password baru" required minlength="1">
                </div>
                <div style="display: flex; gap: 1rem; justify-content: center; margin-top: 1.5rem;">
                    <button type="button" class="btn-cancel" onclick="closeResetModal()">Batal</button>
                    <button type="submit" class="btn-submit" style="padding: 0.6rem 2rem;">Simpan</button>
                </div>
            </form>
            <div id="resetMessage" style="margin-top: 1rem; text-align: center;"></div>
        </div>
    </div>
</div>

<!-- Modal Konfirmasi Hapus Staff -->
<div class="modal" id="deleteModal">
    <div class="modal-content" style="max-width: 400px;">
        <div class="modal-header">
            <h2 class="modal-title">Hapus Staff</h2>
            <button class="modal-close" onclick="closeDeleteModal()">&times;</button>
        </div>
        <div class="modal-body" style="padding: 1rem 0;">
            <p id="deleteStaffName" style="font-weight: 600; margin-bottom: 1rem; text-align: center;"></p>
            <p style="text-align: center; color: #fca5a5; margin-bottom: 1.5rem;">Apakah Anda yakin ingin menghapus staff ini? Tindakan ini tidak dapat dibatalkan.</p>
            <form id="deleteForm" method="POST">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="staff_id" id="deleteStaffId">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                <div style="display: flex; gap: 1rem; justify-content: center;">
                    <button type="button" class="btn-cancel" onclick="closeDeleteModal()">Batal</button>
                    <button type="submit" class="btn-delete-confirm"><i class="fas fa-trash"></i> Hapus</button>
                </div>
            </form>
        </div>
    </div>
</div>

<footer class="footer">
    <p class="footer-text"><i class="fas fa-shield-alt"></i> &copy; 2026 LINE TOGEL - All Rights Reserved</p>
</footer>

<script>
const csrfToken = '<?php echo $csrf_token; ?>';

// Checkbox select all
function toggleAll(source) {
    let checkboxes = document.querySelectorAll('.staff-checkbox');
    for (let i = 0; i < checkboxes.length; i++) {
        checkboxes[i].checked = source.checked;
    }
}

// Bulk delete form
document.getElementById('bulkDeleteForm')?.addEventListener('submit', function(e) {
    let selected = [];
    document.querySelectorAll('.staff-checkbox:checked').forEach(cb => selected.push(cb.value));
    if (selected.length === 0) {
        e.preventDefault();
        alert('Pilih minimal satu staff.');
        return false;
    }
    document.getElementById('selectedStaffIds').value = selected.join(',');
});

// Modal Edit Izin
function closeModal() { document.getElementById('editIzinModal').classList.remove('active'); }
function editIzin(staffId, staffName) {
    document.getElementById('modalStaffName').textContent = 'Izin Keluar - ' + staffName;
    document.getElementById('editIzinModal').classList.add('active');
    document.getElementById('modalLoading').style.display = 'block';
    document.getElementById('modalTableContainer').style.display = 'none';
    document.getElementById('modalEmpty').style.display = 'none';

    fetch('get_izin_staff.php?staff_id=' + staffId)
        .then(r => r.json())
        .then(data => {
            document.getElementById('modalLoading').style.display = 'none';
            if (data.success && data.data.length > 0) {
                const tbody = document.getElementById('modalTableBody');
                tbody.innerHTML = '';
                data.data.forEach(izin => {
                    const row = document.createElement('tr');
                    row.innerHTML = `<td>${izin.start_time}</td><td>${izin.durasi || '-'}</td>
                        <td><button class="btn-hapus-izin" onclick="deleteIzin(${izin.id}, ${staffId})"><i class="fas fa-trash"></i> Hapus</button></td>`;
                    tbody.appendChild(row);
                });
                document.getElementById('modalTableContainer').style.display = 'block';
            } else {
                document.getElementById('modalEmpty').style.display = 'block';
            }
        })
        .catch(() => alert('Gagal memuat data.'));
}
function deleteIzin(izinId, staffId) {
    if (!confirm('Hapus izin ini?')) return;
    const fd = new FormData();
    fd.append('izin_id', izinId);
    fd.append('csrf_token', csrfToken);
    fetch('delete_izin.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                editIzin(staffId, document.getElementById('modalStaffName').textContent.replace('Izin Keluar - ', ''));
                location.reload();
            } else alert('Gagal: ' + data.message);
        })
        .catch(() => alert('Terjadi kesalahan.'));
}

// Modal Edit Role
function openEditRoleModal(staffId, username, currentRole) {
    document.getElementById('editRoleStaffId').value = staffId;
    document.getElementById('roleStaffName').textContent = 'Mengubah role untuk: ' + username;
    const select = document.getElementById('newRole');
    for (let i = 0; i < select.options.length; i++) {
        if (select.options[i].value === currentRole) {
            select.options[i].selected = true;
            break;
        }
    }
    document.getElementById('roleEditMessage').innerHTML = '';
    document.getElementById('editRoleModal').classList.add('active');
}
function closeRoleModal() { document.getElementById('editRoleModal').classList.remove('active'); }
document.getElementById('editRoleForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    const msg = document.getElementById('roleEditMessage');
    msg.innerHTML = '<span class="loading"></span> Menyimpan...';
    fetch('edit_role.php', { method: 'POST', body: formData })
        .then(r => r.json())
        .then(data => {
            msg.innerHTML = data.success ? '<span style="color:#16a34a;">✅ ' + data.message + '</span>' : '<span style="color:#dc2626;">❌ ' + data.message + '</span>';
            if (data.success) setTimeout(() => { closeRoleModal(); location.reload(); }, 1500);
        })
        .catch(() => msg.innerHTML = '<span style="color:#dc2626;">❌ Terjadi kesalahan</span>');
});

// Modal Reset Password
function openResetModal(staffId, username) {
    document.getElementById('resetStaffId').value = staffId;
    document.getElementById('resetStaffName').textContent = 'Reset password untuk: ' + username;
    document.getElementById('resetMessage').innerHTML = '';
    document.getElementById('resetPasswordModal').classList.add('active');
}
function closeResetModal() { document.getElementById('resetPasswordModal').classList.remove('active'); document.getElementById('resetPasswordForm').reset(); }
document.getElementById('resetPasswordForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    if (formData.get('new_password') !== formData.get('confirm_password')) {
        document.getElementById('resetMessage').innerHTML = '<span style="color:#dc2626;">❌ Konfirmasi password tidak cocok</span>';
        return;
    }
    const msg = document.getElementById('resetMessage');
    msg.innerHTML = '<span class="loading"></span> Menyimpan...';
    fetch('reset_password.php', { method: 'POST', body: formData })
        .then(r => r.json())
        .then(data => {
            msg.innerHTML = data.success ? '<span style="color:#16a34a;">✅ ' + data.message + '</span>' : '<span style="color:#dc2626;">❌ ' + data.message + '</span>';
            if (data.success) setTimeout(closeResetModal, 1500);
        })
        .catch(() => msg.innerHTML = '<span style="color:#dc2626;">❌ Terjadi kesalahan</span>');
});

// Modal Delete Staff
function openDeleteModal(staffId, username) {
    document.getElementById('deleteStaffId').value = staffId;
    document.getElementById('deleteStaffName').textContent = 'Hapus staff: ' + username;
    document.getElementById('deleteModal').classList.add('active');
}
function closeDeleteModal() { document.getElementById('deleteModal').classList.remove('active'); }

// ESC key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeModal(); closeRoleModal(); closeResetModal(); closeDeleteModal();
    }
});

// Click outside modal
window.addEventListener('click', function(e) {
    if (e.target === document.getElementById('editIzinModal')) closeModal();
    if (e.target === document.getElementById('editRoleModal')) closeRoleModal();
    if (e.target === document.getElementById('resetPasswordModal')) closeResetModal();
    if (e.target === document.getElementById('deleteModal')) closeDeleteModal();
});

// Auto-hide alerts
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.alert').forEach(a => setTimeout(() => a.remove(), 5000));
});

if (window.history.replaceState) {
    window.history.replaceState(null, null, window.location.href);
}
</script>
</body>
</html>