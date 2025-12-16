<?php
session_start();
require_once __DIR__ . '/../config.php';
$data = json_decode(file_get_contents('php://input'), true);
$task_id = (int)($data['task_id'] ?? 0);
if(!$task_id) { echo json_encode(['success'=>false]); exit; }

$stmt = $conn->prepare("DELETE FROM tasks WHERE id=?");
$stmt->bind_param('i',$task_id);
if($stmt->execute()) echo json_encode(['success'=>true]);
else echo json_encode(['success'=>false,'message'=>'Gagal hapus task']);
