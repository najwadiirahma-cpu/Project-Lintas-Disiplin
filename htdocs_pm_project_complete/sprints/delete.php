<?php
require '../config.php';

// Start session if not started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check login
if (!isset($_SESSION['user'])) {
    $_SESSION['error'] = 'Anda harus login terlebih dahulu';
    header('Location: /htdocs_pm_project_complete/auth/login.php');
    exit;
}

// Validate GET
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$project_id = isset($_GET['project_id']) ? intval($_GET['project_id']) : 0;

if ($id <= 0) {
    $_SESSION['error'] = 'ID sprint tidak valid';
    header('Location: list.php?project_id=' . $project_id);
    exit;
}

try {
    $conn->begin_transaction();

    // Delete sprint members
    $conn->query("DELETE FROM sprint_members WHERE sprint_id = $id");

    // Remove sprint from tasks
    $conn->query("UPDATE tasks SET sprint_id = NULL WHERE sprint_id = $id");

    // Delete sprint
    $conn->query("DELETE FROM sprints WHERE id = $id");

    if ($conn->affected_rows > 0) {
        $_SESSION['success'] = 'Sprint berhasil dihapus';
    } else {
        $_SESSION['error'] = 'Sprint tidak ditemukan atau gagal dihapus';
    }

    $conn->commit();

} catch (Exception $e) {
    $conn->rollback();
    $_SESSION['error'] = 'Terjadi kesalahan: ' . $e->getMessage();
}

header('Location: list.php?project_id=' . $project_id);
exit;
?>
