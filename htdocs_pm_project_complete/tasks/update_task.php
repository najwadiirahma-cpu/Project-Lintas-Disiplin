<?php
session_start();
require_once __DIR__ . '/../config.php';

$task_id = (int)($_POST['task_id'] ?? 0);
$title = $_POST['title'] ?? '';
$description = $_POST['description'] ?? '';
$priority = $_POST['priority'] ?? 'medium';
$due_date = $_POST['due_date'] ?: null;
$assigned_to = $_POST['assigned_to'] ?: null;

if(!$task_id || !$title) {
    echo json_encode(['success'=>false,'message'=>'Data tidak valid']); exit;
}

$stmt = $conn->prepare("UPDATE tasks SET title=?, description=?, priority=?, due_date=?, assigned_to=? WHERE id=?");
$stmt->bind_param('ssssii', $title, $description, $priority, $due_date, $assigned_to, $task_id);
if($stmt->execute()) echo json_encode(['success'=>true]);
else echo json_encode(['success'=>false,'message'=>'Gagal update task']);
