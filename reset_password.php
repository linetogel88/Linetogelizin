<?php
date_default_timezone_set('Asia/Jakarta');
require 'config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit();
}

// Check admin
$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT role FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user_role = $stmt->get_result()->fetch_assoc()['role'] ?? '';
if ($user_role !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Admin only']);
    exit();
}

// Validate CSRF
if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
    echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
    exit();
}

$staff_id = intval($_POST['staff_id'] ?? 0);
$new_password = $_POST['new_password'] ?? '';
$confirm_password = $_POST['confirm_password'] ?? '';

if (!$staff_id || empty($new_password) || empty($confirm_password)) {
    echo json_encode(['success' => false, 'message' => 'Data tidak lengkap']);
    exit();
}

if ($new_password !== $confirm_password) {
    echo json_encode(['success' => false, 'message' => 'Konfirmasi password tidak cocok']);
    exit();
}

// Update password (plain text sesuai sistem)
$stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
$stmt->bind_param("si", $new_password, $staff_id);
if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Password berhasil direset']);
} else {
    echo json_encode(['success' => false, 'message' => 'Gagal: ' . $conn->error]);
}
$stmt->close();
?>