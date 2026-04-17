<?php
date_default_timezone_set('Asia/Jakarta');
require 'config.php';

header('Content-Type: application/json');

// Cek login
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit();
}

// Cek admin
$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT role FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user_role = $stmt->get_result()->fetch_assoc()['role'] ?? '';

if ($user_role !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Admin only']);
    exit();
}

// Validasi CSRF
if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
    echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
    exit();
}

$staff_id = intval($_POST['staff_id'] ?? 0);
$new_role = $_POST['role'] ?? '';

// Validasi input
$allowed_roles = ['CS', 'CS LINE', 'KKS', 'KS', 'KHMER', 'admin'];
if (!$staff_id || !in_array($new_role, $allowed_roles)) {
    echo json_encode(['success' => false, 'message' => 'Data tidak valid']);
    exit();
}

// Cegah admin mengubah role sendiri (opsional)
if ($staff_id == $user_id) {
    echo json_encode(['success' => false, 'message' => 'Tidak dapat mengubah role sendiri']);
    exit();
}

// Update role
$stmt = $conn->prepare("UPDATE users SET role = ? WHERE id = ?");
$stmt->bind_param("si", $new_role, $staff_id);
if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Role berhasil diperbarui']);
} else {
    echo json_encode(['success' => false, 'message' => 'Gagal: ' . $conn->error]);
}
$stmt->close();
?>