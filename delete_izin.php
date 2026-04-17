<?php
date_default_timezone_set('Asia/Jakarta');
require 'config.php';

// Set JSON header
header('Content-Type: application/json');

// Check authentication and admin
if (!isset($_SESSION['user_id'])) { 
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit();
}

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

$izin_id = intval($_POST['izin_id'] ?? 0);
if (!$izin_id) {
    echo json_encode(['success' => false, 'message' => 'Izin ID required']);
    exit();
}

// Hapus record izin
$stmt = $conn->prepare("DELETE FROM permissions WHERE id = ?");
$stmt->bind_param("i", $izin_id);
if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Izin dihapus']);
} else {
    echo json_encode(['success' => false, 'message' => 'Gagal: ' . $conn->error]);
}
$stmt->close();
?>