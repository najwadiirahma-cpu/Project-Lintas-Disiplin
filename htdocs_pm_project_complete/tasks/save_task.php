<?php
session_start();
require_once __DIR__ . '/../config.php';

// Pastikan user login
if (!isset($_SESSION['user'])) {
    $_SESSION['error'] = 'Anda harus login terlebih dahulu';
    header('Location: /htdocs_pm_project_complete/auth/login.php');
    exit;
}

// Pastikan request POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /htdocs_pm_project_complete/index.php');
    exit;
}

// Ambil data POST
$sprint_id    = (int)($_POST['sprint_id'] ?? 0);
$title        = trim($_POST['title'] ?? '');
$description  = trim($_POST['description'] ?? '');
$priority     = $_POST['priority'] ?? 'medium';
$due_date     = $_POST['due_date'] ?? null;
$assigned_to  = (int)($_POST['assigned_to'] ?? 0);

// Validasi sprint
$sprint = $conn->query("SELECT * FROM sprints WHERE id = $sprint_id")->fetch_assoc();
if (!$sprint) {
    $_SESSION['error'] = 'Sprint tidak ditemukan';
    header('Location: /htdocs_pm_project_complete/index.php');
    exit;
}

// Validasi judul
if (empty($title)) {
    $_SESSION['error'] = 'Judul tugas wajib diisi';
    header("Location: /htdocs_pm_project_complete/kanban/board.php?sprint_id=$sprint_id");
    exit;
}

// Validasi assigned_to (harus anggota proyek jika diisi)
if ($assigned_to) {
    $check = $conn->query("
        SELECT 1 
        FROM project_members 
        WHERE project_id = {$sprint['project_id']} AND user_id = $assigned_to
    ")->fetch_assoc();

    if (!$check) {
        $_SESSION['error'] = 'Anggota yang dipilih tidak terdaftar di proyek';
        header("Location: /htdocs_pm_project_complete/kanban/board.php?sprint_id=$sprint_id");
        exit;
    }
}

// Insert task
$stmt = $conn->prepare("
    INSERT INTO tasks (sprint_id, title, description, priority, due_date, assigned_to)
    VALUES (?, ?, ?, ?, ?, ?)
");
$stmt->bind_param(
    "issssi",
    $sprint_id,
    $title,
    $description,
    $priority,
    $due_date,
    $assigned_to
);

if ($stmt->execute()) {
    $_SESSION['success'] = 'Tugas berhasil dibuat';
} else {
    $_SESSION['error'] = 'Gagal menyimpan tugas, silakan coba lagi';
}

header("Location: /htdocs_pm_project_complete/tasks/kanban.php?sprint_id=$sprint_id");
exit;
