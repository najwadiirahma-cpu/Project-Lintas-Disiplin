<?php
session_start();
require_once __DIR__ . '/../config.php';

// Pastikan user login
if (!isset($_SESSION['user'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Anda harus login']);
    exit;
}

// Pastikan request POST dan content-type JSON
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || strpos($_SERVER['CONTENT_TYPE'], 'application/json') === false) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Request tidak valid']);
    exit;
}

// Ambil data JSON
$data = json_decode(file_get_contents('php://input'), true);
$task_id = (int)($data['task_id'] ?? 0);
$new_status = $data['status'] ?? '';

$valid_statuses = ['backlog', 'in_progress', 'review', 'done'];
if (!$task_id || !in_array($new_status, $valid_statuses)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Data tidak valid']);
    exit;
}

// Cek task ada
$task = $conn->query("SELECT * FROM tasks WHERE id = $task_id")->fetch_assoc();
if (!$task) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Tugas tidak ditemukan']);
    exit;
}

// Update status
$stmt = $conn->prepare("UPDATE tasks SET status = ? WHERE id = ?");
$stmt->bind_param('si', $new_status, $task_id);

error_log("Update task $task_id to status $new_status");


if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Status berhasil diperbarui']);
} else {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Gagal memperbarui status']);
}
