<?php
date_default_timezone_set('Asia/Jakarta');
require 'config.php';

// Check authentication
if (!isset($_SESSION['user_id'])) { 
    header("Location: login.php"); 
    exit(); 
}

$error = ""; 
$success = "";

// Handle POST request
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (function_exists('validateCSRFToken')) {
        if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
            $error = "Token keamanan tidak valid!";
        } else {
            $current_password = isset($_POST['current_password']) ? trim($_POST['current_password']) : '';
            $new_password = isset($_POST['new_password']) ? trim($_POST['new_password']) : '';
            $confirm_password = isset($_POST['confirm_password']) ? trim($_POST['confirm_password']) : '';
            $user_id = $_SESSION['user_id'];
            
            if (empty($current_password)) { 
                $error = "Password saat ini harus diisi!"; 
            } elseif (empty($new_password)) { 
                $error = "Password baru harus diisi!"; 
            } elseif (strlen($new_password) < 1) {
                $error = "Password baru minimal 1 karakter!";
            } elseif ($new_password !== $confirm_password) { 
                $error = "Konfirmasi password tidak cocok!"; 
            } elseif ($new_password === $current_password) {
                $error = "Password baru tidak boleh sama dengan password lama!";
            } else {
                $stmt = $conn->prepare("SELECT id, username, password FROM users WHERE id = ?");
                $stmt->bind_param("i", $user_id); 
                $stmt->execute();
                $user = $stmt->get_result()->fetch_assoc();
                
                if ($user) {
                    if ($user['password'] === $current_password) {
                        $stmt = $conn->prepare("UPDATE users SET password = ?, updated_at = NOW() WHERE id = ?");
                        $stmt->bind_param("si", $new_password, $user_id);
                        
                        if ($stmt->execute()) {
                            $success = "Password berhasil diubah!";
                            
                            $stmt = $conn->prepare("UPDATE users SET remember_token = NULL, remember_expiry = NULL WHERE id = ?");
                            $stmt->bind_param("i", $user_id); 
                            $stmt->execute();
                            
                            if (isset($_COOKIE['remember_token'])) { 
                                setcookie('remember_token', '', time() - 3600, '/'); 
                            }
                            
                            header("Refresh: 3; URL=logout.php");
                        } else { 
                            $error = "Gagal mengubah password!"; 
                        }
                    } else { 
                        $error = "Password saat ini salah!"; 
                    }
                } else {
                    $error = "User tidak ditemukan!";
                }
                $stmt->close();
            }
        }
    } else {
        // Fallback tanpa CSRF
        $current_password = isset($_POST['current_password']) ? trim($_POST['current_password']) : '';
        $new_password = isset($_POST['new_password']) ? trim($_POST['new_password']) : '';
        $confirm_password = isset($_POST['confirm_password']) ? trim($_POST['confirm_password']) : '';
        $user_id = $_SESSION['user_id'];
        
        if (empty($current_password)) { 
            $error = "Password saat ini harus diisi!"; 
        } elseif (empty($new_password)) { 
            $error = "Password baru harus diisi!"; 
        } elseif (strlen($new_password) < 1) {
            $error = "Password baru minimal 1 karakter!";
        } elseif ($new_password !== $confirm_password) { 
            $error = "Konfirmasi password tidak cocok!"; 
        } elseif ($new_password === $current_password) {
            $error = "Password baru tidak boleh sama dengan password lama!";
        } else {
            $stmt = $conn->prepare("SELECT id, username, password FROM users WHERE id = ?");
            $stmt->bind_param("i", $user_id); 
            $stmt->execute();
            $user = $stmt->get_result()->fetch_assoc();
            
            if ($user) {
                if ($user['password'] === $current_password) {
                    $stmt = $conn->prepare("UPDATE users SET password = ?, updated_at = NOW() WHERE id = ?");
                    $stmt->bind_param("si", $new_password, $user_id);
                    
                    if ($stmt->execute()) {
                        $success = "Password berhasil diubah!";
                        
                        $stmt = $conn->prepare("UPDATE users SET remember_token = NULL, remember_expiry = NULL WHERE id = ?");
                        $stmt->bind_param("i", $user_id); 
                        $stmt->execute();
                        
                        if (isset($_COOKIE['remember_token'])) { 
                            setcookie('remember_token', '', time() - 3600, '/'); 
                        }
                        
                        header("Refresh: 3; URL=logout.php");
                    } else { 
                        $error = "Gagal mengubah password!"; 
                    }
                } else { 
                    $error = "Password saat ini salah!"; 
                }
            }
            $stmt->close();
        }
    }
}

// Get user data for display
$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT username, nama_staff, role FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id); 
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$display_name = !empty($user['nama_staff']) ? $user['nama_staff'] : strtoupper($user['username']);
$display_role = strtoupper($user['role'] ?? '');

// Tentukan warna role untuk navbar
$role_color = '#64748b';
if ($display_role === 'ADMIN') $role_color = '#ef4444';
elseif ($display_role === 'CS') $role_color = '#3b82f6';
elseif ($display_role === 'CS LINE') $role_color = '#8b5cf6';
elseif ($display_role === 'KKS') $role_color = '#10b981';
elseif ($display_role === 'KS') $role_color = '#f59e0b';
elseif ($display_role === 'KHMER') $role_color = '#ec4899';

// CSRF token
$csrf_token = generateCSRFToken();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Ganti Password - LINE TOGEL</title>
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
    --page-title: #ffffff;
    --page-subtitle: #ffffff;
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

.form-card {
    background: var(--card-bg);
    backdrop-filter: blur(8px);
    border-radius: 24px;
    padding: 2rem;
    border: 1px solid var(--card-border);
    box-shadow: 0 12px 30px -10px var(--shadow-color);
}

.header-icon {
    width: 70px;
    height: 70px;
    background: linear-gradient(135deg, #2563eb, #1d4ed8);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 1.5rem;
    color: white;
    font-size: 1.8rem;
}

.user-info-box {
    background: #1e3a8a;
    border: 1px solid #2563eb;
    border-radius: 12px;
    padding: 15px 20px;
    margin-bottom: 25px;
    text-align: center;
}

.user-info-name {
    font-size: 0.95rem;
    font-weight: 600;
    color: #dbeafe;
}

.user-info-username {
    font-size: 0.8rem;
    color: #93c5fd;
}

.form-group {
    margin-bottom: 20px;
    text-align: left;
    position: relative;
}

.form-label {
    display: block;
    font-weight: 600;
    color: var(--text-primary);
    font-size: 0.9rem;
    margin-bottom: 8px;
}

.form-input-wrapper {
    position: relative;
}

.form-input-icon {
    position: absolute;
    left: 15px;
    top: 50%;
    transform: translateY(-50%);
    color: #94a3b8;
    font-size: 1rem;
    pointer-events: none;
    z-index: 1;
}

.form-control {
    width: 100%;
    padding: 14px 15px 14px 45px;
    font-size: 0.95rem;
    border: 2px solid var(--input-border);
    border-radius: 12px;
    background: var(--input-bg);
    color: var(--text-primary);
    transition: all 0.3s ease;
}

.form-control:focus {
    outline: none;
    border-color: #2563eb;
    box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.1);
}

.password-toggle-btn {
    position: absolute;
    right: 12px;
    top: 50%;
    transform: translateY(-50%);
    background: none;
    border: none;
    color: var(--text-secondary);
    cursor: pointer;
    padding: 5px;
    font-size: 1rem;
    transition: all 0.3s ease;
    z-index: 1;
}

.password-toggle-btn:hover {
    color: #2563eb;
}

.btn-submit {
    width: 100%;
    padding: 16px;
    background: linear-gradient(135deg, #2563eb, #1d4ed8);
    color: white;
    border: none;
    border-radius: 12px;
    font-size: 1rem;
    font-weight: 600;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    transition: all 0.3s ease;
}

.btn-submit:hover {
    transform: translateY(-2px);
    box-shadow: 0 10px 30px rgba(37, 99, 235, 0.3);
}

.btn-submit:disabled {
    background: #475569;
    cursor: not-allowed;
    transform: none;
    box-shadow: none;
}

.alert {
    padding: 14px 18px;
    border-radius: 12px;
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    font-size: 0.9rem;
    animation: slideIn 0.3s ease;
}

@keyframes slideIn {
    from { opacity: 0; transform: translateY(-10px); }
    to { opacity: 1; transform: translateY(0); }
}

.alert-error {
    background: #7f1d1d;
    border: 1px solid #b91c1c;
    color: #fecaca;
}

.alert-success {
    background: #0c4a6e;
    border: 1px solid #0284c7;
    color: #a5f3fc;
}

.back-link {
    display: block;
    text-align: center;
    margin-top: 20px;
    padding-top: 20px;
    border-top: 1px solid var(--card-border);
}

.back-link a {
    color: #2563eb;
    text-decoration: none;
    font-size: 0.9rem;
    font-weight: 600;
}

.back-link a:hover {
    text-decoration: underline;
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

.loading {
    display: inline-block;
    width: 20px;
    height: 20px;
    border: 2px solid rgba(255, 255, 255, 0.3);
    border-top-color: white;
    border-radius: 50%;
    animation: spin 0.8s linear infinite;
}

@keyframes spin {
    to { transform: rotate(360deg); }
}

.password-strength {
    font-size: 0.8rem;
    margin-top: 5px;
}

.password-strength.weak {
    color: #fca5a5;
}

.password-strength.medium {
    color: #fcd34d;
}

.password-strength.strong {
    color: #6ee7b7;
}

@media (max-width: 480px) {
    .form-card {
        padding: 1.5rem;
    }
    .page-title {
        font-size: 1.5rem;
    }
}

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
}
</style>
</head>
<body>

<!-- Navigation -->
<nav class="top-nav">
    <div class="nav-container">
        <div class="nav-left">
            <span class="nav-left-text">Ganti Password <span>Line Togel</span></span>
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
    <div class="page-header">
        <h1 class="page-title">Ganti Password</h1>
        <p class="page-subtitle">Ubah password akun Anda</p>
    </div>

    <div class="form-card">
        <div class="header-icon">
            <i class="fas fa-key"></i>
        </div>

        <div class="user-info-box">
            <div class="user-info-name"><?php echo htmlspecialchars(strtoupper($display_name)); ?></div>
            <div class="user-info-username"><?php echo htmlspecialchars($user['username']); ?></div>
        </div>

        <?php if($error): ?>
        <div class="alert alert-error">
            <i class="fas fa-exclamation-circle"></i>
            <span><?php echo htmlspecialchars($error); ?></span>
        </div>
        <?php endif; ?>

        <?php if($success): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i>
            <span><?php echo htmlspecialchars($success); ?></span>
            <br><small>Redirecting to logout in 3 seconds...</small>
        </div>
        <?php endif; ?>

        <form method="POST" action="" id="passwordForm" autocomplete="off">
            <?php if (function_exists('generateCSRFToken')): ?>
            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
            <?php endif; ?>

            <div class="form-group">
                <label class="form-label" for="current_password">
                    <i class="fas fa-lock"></i> Password Saat Ini
                </label>
                <div class="form-input-wrapper">
                    <i class="fas fa-lock form-input-icon"></i>
                    <input type="password" 
                           id="current_password" 
                           name="current_password" 
                           class="form-control" 
                           placeholder="Masukkan password saat ini" 
                           required 
                           autocomplete="new-password">
                    <button type="button" 
                            class="password-toggle-btn" 
                            onclick="togglePassword('current_password', 'toggleIcon1')" 
                            title="Lihat Password">
                        <i class="fas fa-eye" id="toggleIcon1"></i>
                    </button>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label" for="new_password">
                    <i class="fas fa-key"></i> Password Baru
                </label>
                <div class="form-input-wrapper">
                    <i class="fas fa-key form-input-icon"></i>
                    <input type="password" 
                           id="new_password" 
                           name="new_password" 
                           class="form-control" 
                           placeholder="Masukkan password baru" 
                           required 
                           autocomplete="new-password"
                           minlength="1"
                           oninput="checkPasswordStrength()">
                    <button type="button" 
                            class="password-toggle-btn" 
                            onclick="togglePassword('new_password', 'toggleIcon2')" 
                            title="Lihat Password">
                        <i class="fas fa-eye" id="toggleIcon2"></i>
                    </button>
                </div>
                <div class="password-strength" id="passwordStrength"></div>
            </div>

            <div class="form-group">
                <label class="form-label" for="confirm_password">
                    <i class="fas fa-lock"></i> Konfirmasi Password Baru
                </label>
                <div class="form-input-wrapper">
                    <i class="fas fa-lock form-input-icon"></i>
                    <input type="password" 
                           id="confirm_password" 
                           name="confirm_password" 
                           class="form-control" 
                           placeholder="Konfirmasi password baru" 
                           required 
                           autocomplete="new-password"
                           minlength="1">
                    <button type="button" 
                            class="password-toggle-btn" 
                            onclick="togglePassword('confirm_password', 'toggleIcon3')" 
                            title="Lihat Password">
                        <i class="fas fa-eye" id="toggleIcon3"></i>
                    </button>
                </div>
            </div>

            <button type="submit" class="btn-submit" id="submitBtn">
                <i class="fas fa-save"></i>
                <span>Ubah Password</span>
            </button>
        </form>

        <div class="back-link">
            <a href="dashboard.php">
                <i class="fas fa-arrow-left"></i> Kembali ke Dashboard
            </a>
        </div>
    </div>
</div>

<!-- Footer -->
<footer class="footer">
    <p class="footer-text"><i class="fas fa-shield-alt"></i> &copy; 2026 LINE TOGEL - All Rights Reserved</p>
</footer>

<script>
function togglePassword(inputId, iconId) {
    const passwordInput = document.getElementById(inputId);
    const toggleIcon = document.getElementById(iconId);
    if (passwordInput.type === 'password') { 
        passwordInput.type = 'text'; 
        toggleIcon.classList.remove('fa-eye'); 
        toggleIcon.classList.add('fa-eye-slash'); 
    } else { 
        passwordInput.type = 'password'; 
        toggleIcon.classList.remove('fa-eye-slash'); 
        toggleIcon.classList.add('fa-eye'); 
    }
}

function checkPasswordStrength() {
    const password = document.getElementById('new_password').value;
    const strengthEl = document.getElementById('passwordStrength');
    if (password.length === 0) {
        strengthEl.textContent = '';
        strengthEl.className = 'password-strength';
        return;
    }
    let strength = 0;
    if (password.length >= 1) strength++;
    if (password.length >= 3) strength++;
    if (/[A-Z]/.test(password)) strength++;
    if (/[0-9]/.test(password)) strength++;
    if (/[^A-Za-z0-9]/.test(password)) strength++;
    if (strength <= 2) {
        strengthEl.textContent = '⚠️ Password lemah';
        strengthEl.className = 'password-strength weak';
    } else if (strength <= 3) {
        strengthEl.textContent = '⚡ Password sedang';
        strengthEl.className = 'password-strength medium';
    } else {
        strengthEl.textContent = '✅ Password kuat';
        strengthEl.className = 'password-strength strong';
    }
}

document.addEventListener('DOMContentLoaded', function() {
    const passwordForm = document.getElementById('passwordForm');
    const submitBtn = document.getElementById('submitBtn');
    
    passwordForm.addEventListener('submit', function(e) {
        const currentPassword = document.getElementById('current_password').value;
        const newPassword = document.getElementById('new_password').value;
        const confirmPassword = document.getElementById('confirm_password').value;
        
        if (currentPassword.length < 1) { 
            e.preventDefault(); 
            alert('⚠️ Password saat ini harus diisi!'); 
            return; 
        }
        if (newPassword.length < 1) {
            e.preventDefault(); 
            alert('⚠️ Password baru minimal 1 karakter!'); 
            return; 
        }
        if (newPassword !== confirmPassword) { 
            e.preventDefault(); 
            alert('⚠️ Konfirmasi password tidak cocok!'); 
            return; 
        }
        if (newPassword === currentPassword) {
            e.preventDefault();
            alert('⚠️ Password baru tidak boleh sama dengan password lama!');
            return;
        }
        
        submitBtn.innerHTML = '<span class="loading"></span> Memproses...'; 
        submitBtn.disabled = true;
    });
    
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => { 
        if (!alert.querySelector('.alert-success')) {
            setTimeout(() => { 
                alert.style.opacity = '0'; 
                alert.style.transform = 'translateY(-10px)'; 
                setTimeout(() => alert.remove(), 400); 
            }, 5000); 
        }
    });
    
    document.getElementById('current_password').focus();
});

window.addEventListener('load', function() { 
    document.getElementById('current_password').setAttribute('autocomplete', 'off'); 
    document.getElementById('new_password').setAttribute('autocomplete', 'new-password'); 
    document.getElementById('confirm_password').setAttribute('autocomplete', 'new-password'); 
});

if (window.history.replaceState) {
    window.history.replaceState(null, null, window.location.href);
}
</script>
</body>
</html>