<?php
session_start();
require_once __DIR__ . '/../config.php';
$task_id = (int)($_GET['task_id'] ?? 0);
$task = $conn->query("SELECT * FROM tasks WHERE id=$task_id")->fetch_assoc();
if($task) echo json_encode(['success'=>true,'task'=>$task]);
else echo json_encode(['success'=>false]);
