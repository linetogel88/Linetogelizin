<?php
date_default_timezone_set('Asia/Jakarta');
require 'config.php';

// Redirect jika sudah login
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

$error = "";
$success = "";

// Jika ada parameter 'ip_blocked' dari config (tidak mungkin, tapi jaga-jaga)
if (isset($_GET['ip_blocked'])) {
    $error = "Akses ditolak: IP Anda tidak terdaftar.";
}

// Handle Remember Me Login
if (isset($_COOKIE['remember_token']) && !isset($_SESSION['user_id'])) {
    $token = $_COOKIE['remember_token'];
    $stmt = $conn->prepare("SELECT id, username, role, nama_staff FROM users WHERE remember_token = ? AND remember_expiry > NOW()");
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $row['id'];
        $_SESSION['username'] = $row['username'];
        $_SESSION['role'] = $row['role'];
        $_SESSION['nama_staff'] = $row['nama_staff'];
        $_SESSION['login_time'] = time();
        header("Location: dashboard.php");
        exit();
    }
    $stmt->close();
}

// Handle Login POST
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (function_exists('validateCSRFToken')) {
        if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
            $error = "Token keamanan tidak valid!";
        } else {
            $username = trim($_POST['log_usr'] ?? '');
            $password = $_POST['log_pwd'] ?? '';
            $remember = isset($_POST['remember']) ? true : false;
            
            if (empty($username) || empty($password)) {
                $error = "Username dan password harus diisi!";
            } elseif (strlen($username) < 3) {
                $error = "Username minimal 3 karakter!";
            } elseif (strlen($password) < 1) {
                $error = "Password harus diisi!";
            } else {
                $stmt = $conn->prepare("SELECT id, username, password, role, nama_staff FROM users WHERE username = ? AND password = ?");
                $stmt->bind_param("ss", $username, $password);
                $stmt->execute();
                $result = $stmt->get_result();
                
                if ($row = $result->fetch_assoc()) {
                    session_regenerate_id(true);
                    
                    $_SESSION['user_id'] = $row['id'];
                    $_SESSION['username'] = $row['username'];
                    $_SESSION['role'] = $row['role'];
                    $_SESSION['nama_staff'] = $row['nama_staff'];
                    $_SESSION['login_time'] = time();
                    
                    if ($remember) {
                        $token = bin2hex(random_bytes(32));
                        $expiry = date('Y-m-d H:i:s', strtotime('+30 days'));
                        $stmt = $conn->prepare("UPDATE users SET remember_token = ?, remember_expiry = ? WHERE id = ?");
                        $stmt->bind_param("ssi", $token, $expiry, $row['id']);
                        $stmt->execute();
                        setcookie('remember_token', $token, time() + (30 * 24 * 60 * 60), '/', '', false, true);
                    }
                    
                    header("Location: dashboard.php");
                    exit();
                } else {
                    $error = "Username atau password salah!";
                }
                $stmt->close();
            }
        }
    } else {
        // Fallback tanpa CSRF
        $username = trim($_POST['log_usr'] ?? '');
        $password = $_POST['log_pwd'] ?? '';
        $remember = isset($_POST['remember']) ? true : false;
        
        if (empty($username) || empty($password)) {
            $error = "Username dan password harus diisi!";
        } elseif (strlen($username) < 3) {
            $error = "Username minimal 3 karakter!";
        } else {
            $stmt = $conn->prepare("SELECT id, username, password, role, nama_staff FROM users WHERE username = ? AND password = ?");
            $stmt->bind_param("ss", $username, $password);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($row = $result->fetch_assoc()) {
                session_regenerate_id(true);
                $_SESSION['user_id'] = $row['id'];
                $_SESSION['username'] = $row['username'];
                $_SESSION['role'] = $row['role'];
                $_SESSION['nama_staff'] = $row['nama_staff'];
                $_SESSION['login_time'] = time();
                
                if ($remember) {
                    $token = bin2hex(random_bytes(32));
                    $expiry = date('Y-m-d H:i:s', strtotime('+30 days'));
                    $stmt = $conn->prepare("UPDATE users SET remember_token = ?, remember_expiry = ? WHERE id = ?");
                    $stmt->bind_param("ssi", $token, $expiry, $row['id']);
                    $stmt->execute();
                    setcookie('remember_token', $token, time() + (30 * 24 * 60 * 60), '/', '', false, true);
                }
                
                header("Location: dashboard.php");
                exit();
            } else {
                $error = "Username atau password salah!";
            }
            $stmt->close();
        }
    }
}

// Get flash message if exists
$flash_message = null;
if (isset($_SESSION['flash_message'])) {
    $flash_message = $_SESSION['flash_message'];
    $flash_type = $_SESSION['flash_type'] ?? 'info';
    unset($_SESSION['flash_message']);
    unset($_SESSION['flash_type']);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login - LINE TOGEL Staff</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link rel="icon" type="image/png" href="https://cdn.areabermain.club/assets/cdn/az4/2025/04/23/20250423/a82bdc6fb564d0dff3671aeb9a4d1da5/logo.png">
<style>
* { 
    margin: 0; 
    padding: 0; 
    box-sizing: border-box; 
}

body { 
    font-family: 'Inter', sans-serif; 
    min-height: 100vh; 
    background: linear-gradient(135deg, #1e1e2f, #2d2d44);
    display: flex; 
    align-items: center; 
    justify-content: center; 
    padding: 20px; 
}

.login-container { 
    width: 100%; 
    max-width: 420px; 
    background: rgba(30, 30, 47, 0.95);
    backdrop-filter: blur(10px);
    border-radius: 24px; 
    box-shadow: 0 30px 60px rgba(0, 0, 0, 0.5);
    padding: 40px; 
    animation: slideUp 0.6s cubic-bezier(0.16, 1, 0.3, 1); 
    border: 1px solid rgba(255, 255, 255, 0.1);
}

@keyframes slideUp { 
    from { 
        opacity: 0; 
        transform: translateY(30px); 
    } 
    to { 
        opacity: 1; 
        transform: translateY(0); 
    } 
}

.login-logo-section { 
    text-align: center; 
    margin-bottom: 30px; 
}

.login-logo { 
    width: 200px; 
    height: auto; 
    margin-bottom: 15px;
    filter: drop-shadow(0 4px 8px rgba(0,0,0,0.3));
}

.login-subtitle { 
    color: #a0aec0; 
    font-size: 1rem; 
    font-weight: 400;
    margin-top: 5px;
}

.form-group { 
    margin-bottom: 24px; 
    text-align: left; 
    position: relative; 
}

.form-label { 
    display: block; 
    font-weight: 600; 
    color: #cbd5e0; 
    font-size: 0.9rem; 
    margin-bottom: 8px; 
}

.form-input-wrapper { 
    position: relative; 
}

.form-input-icon { 
    position: absolute; 
    left: 16px; 
    top: 50%; 
    transform: translateY(-50%); 
    color: #718096; 
    font-size: 1.1rem; 
    pointer-events: none; 
    z-index: 1; 
}

.form-control { 
    width: 100%; 
    padding: 14px 16px 14px 48px; 
    font-size: 1rem; 
    border: 2px solid #4a5568; 
    border-radius: 16px; 
    background: #2d2d44; 
    color: #f7fafc; 
    transition: all 0.3s ease; 
    box-shadow: 0 2px 4px rgba(0,0,0,0.2);
}

.form-control:focus { 
    outline: none; 
    border-color: #667eea; 
    box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.2); 
}

.form-control::placeholder {
    color: #718096;
    opacity: 1;
}

.password-toggle-btn { 
    position: absolute; 
    right: 16px; 
    top: 50%; 
    transform: translateY(-50%); 
    background: none; 
    border: none; 
    color: #a0aec0; 
    cursor: pointer; 
    padding: 5px; 
    font-size: 1.1rem; 
    transition: all 0.3s ease; 
    z-index: 1; 
}

.password-toggle-btn:hover { 
    color: #667eea; 
}

.form-options { 
    display: flex; 
    justify-content: flex-start; 
    align-items: center; 
    margin-bottom: 28px; 
}

.remember-me { 
    display: flex; 
    align-items: center; 
    gap: 8px; 
    cursor: pointer; 
}

.remember-me input { 
    width: 18px; 
    height: 18px; 
    cursor: pointer; 
    accent-color: #667eea; 
    background-color: #2d2d44;
    border: 1px solid #4a5568;
}

.remember-me span { 
    font-size: 0.9rem; 
    color: #cbd5e0; 
    font-weight: 500;
}

.btn-login { 
    width: 100%; 
    padding: 16px; 
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white; 
    border: none; 
    border-radius: 16px; 
    font-size: 1.1rem; 
    font-weight: 600; 
    cursor: pointer; 
    display: flex; 
    align-items: center; 
    justify-content: center; 
    gap: 10px; 
    transition: all 0.3s ease; 
    box-shadow: 0 8px 20px rgba(102, 126, 234, 0.3);
}

.btn-login:hover { 
    transform: translateY(-2px); 
    box-shadow: 0 12px 28px rgba(102, 126, 234, 0.5); 
}

.btn-login:disabled { 
    background: #4a5568; 
    cursor: not-allowed; 
    transform: none; 
    box-shadow: none; 
}

.alert { 
    padding: 14px 18px; 
    border-radius: 16px; 
    margin-bottom: 24px; 
    display: flex; 
    align-items: center; 
    justify-content: center; 
    gap: 10px; 
    font-size: 0.9rem; 
    animation: slideIn 0.3s ease; 
    font-weight: 500;
}

@keyframes slideIn { 
    from { 
        opacity: 0; 
        transform: translateY(-10px); 
    } 
    to { 
        opacity: 1; 
        transform: translateY(0); 
    } 
}

.alert-error { 
    background: #742a2a; 
    border: 1px solid #9b2c2c; 
    color: #fed7d7; 
}

.alert-success { 
    background: #22543d; 
    border: 1px solid #276749; 
    color: #c6f6d5; 
}

.alert-info { 
    background: #2a4365; 
    border: 1px solid #2c5282; 
    color: #bee3f8; 
}

.login-footer { 
    text-align: center; 
    margin-top: 30px; 
    padding-top: 20px; 
    border-top: 1px solid #4a5568; 
}

.footer-text { 
    color: #a0aec0; 
    font-size: 0.85rem; 
    font-weight: 400;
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
    to { 
        transform: rotate(360deg); 
    } 
}

@media (max-width: 480px) {
    .login-container { 
        padding: 30px 20px; 
    }
    .login-logo {
        width: 160px;
    }
}
</style>
</head>
<body>
<div class="login-container">
    <div class="login-logo-section">
        <img src="https://cdn.areabermain.club/assets/cdn/az4/2025/04/23/20250423/a82bdc6fb564d0dff3671aeb9a4d1da5/logo.png" alt="LINE TOGEL Logo" class="login-logo">
        <div class="login-subtitle">Staff Permission Management System</div>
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
    </div>
    <?php endif; ?>
    
    <?php if($flash_message): ?>
    <div class="alert alert-<?php echo htmlspecialchars($flash_type); ?>">
        <i class="fas fa-info-circle"></i>
        <span><?php echo htmlspecialchars($flash_message); ?></span>
    </div>
    <?php endif; ?>
    
    <form method="POST" action="" id="loginForm" autocomplete="off">
        <?php if (function_exists('generateCSRFToken')): ?>
        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
        <?php endif; ?>
        
        <div class="form-group">
            <label class="form-label" for="log_usr">
                <i class="fas fa-user"></i> Username
            </label>
            <div class="form-input-wrapper">
                <i class="fas fa-user form-input-icon"></i>
                <input type="text" 
                       id="log_usr" 
                       name="log_usr" 
                       class="form-control" 
                       placeholder="Masukkan username Anda" 
                       required 
                       autocomplete="off" 
                       value="<?php echo isset($_POST['log_usr']) ? htmlspecialchars($_POST['log_usr']) : ''; ?>">
            </div>
        </div>
        
        <div class="form-group">
            <label class="form-label" for="log_pwd">
                <i class="fas fa-lock"></i> Password
            </label>
            <div class="form-input-wrapper">
                <i class="fas fa-lock form-input-icon"></i>
                <input type="password" 
                       id="log_pwd" 
                       name="log_pwd" 
                       class="form-control" 
                       placeholder="Masukkan password Anda" 
                       required 
                       autocomplete="new-password">
                <button type="button" 
                        class="password-toggle-btn" 
                        onclick="togglePassword()" 
                        title="Lihat Password">
                    <i class="fas fa-eye" id="toggleIcon"></i>
                </button>
            </div>
        </div>
        
        <div class="form-options">
            <label class="remember-me">
                <input type="checkbox" name="remember" id="remember">
                <span>Ingat Saya (30 hari)</span>
            </label>
        </div>
        
        <button type="submit" class="btn-login" id="loginBtn">
            <i class="fas fa-sign-in-alt"></i>
            <span>Masuk Dashboard</span>
        </button>
    </form>
    
    <div class="login-footer">
        <p class="footer-text">
            <i class="fas fa-shield-alt"></i> &copy; 2026 LINE TOGEL - All Rights Reserved
        </p>
    </div>
</div>

<script>
function togglePassword() {
    const passwordInput = document.getElementById('log_pwd');
    const toggleIcon = document.getElementById('toggleIcon');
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

document.addEventListener('DOMContentLoaded', function() {
    const loginForm = document.getElementById('loginForm');
    const loginBtn = document.getElementById('loginBtn');
    
    loginForm.addEventListener('submit', function(e) {
        const username = document.getElementById('log_usr').value.trim();
        const password = document.getElementById('log_pwd').value;
        
        if (username.length < 3) { 
            e.preventDefault(); 
            alert('⚠️ Username minimal 3 karakter!'); 
            return; 
        }
        if (password.length < 1) { 
            e.preventDefault(); 
            alert('⚠️ Password harus diisi!'); 
            return; 
        }
        
        loginBtn.innerHTML = '<span class="loading"></span> Memproses...'; 
        loginBtn.disabled = true;
    });
    
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => { 
        setTimeout(() => { 
            alert.style.opacity = '0'; 
            alert.style.transform = 'translateY(-10px)'; 
            setTimeout(() => alert.remove(), 400); 
        }, 5000); 
    });
    
    document.getElementById('log_usr').focus();
});

window.addEventListener('load', function() { 
    document.getElementById('log_usr').setAttribute('autocomplete', 'off'); 
    document.getElementById('log_pwd').setAttribute('autocomplete', 'new-password'); 
});

if (window.history.replaceState) {
    window.history.replaceState(null, null, window.location.href);
}
</script>
</body>
</html>