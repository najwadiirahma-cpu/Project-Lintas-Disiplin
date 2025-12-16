<?php require '../config.php';
if(!isset($_SESSION['user'])){ header('Location: ../auth/login.php'); exit; }
$id=intval($_GET['id'] ?? 0);
if($id){ $conn->query("DELETE FROM projects WHERE id=$id"); }
header('Location: ../index.php'); exit;
?>
