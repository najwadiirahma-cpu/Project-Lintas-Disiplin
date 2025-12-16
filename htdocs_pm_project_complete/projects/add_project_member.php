<?php
session_start();
require '../config.php'; // pastikan path sesuai

// cek apakah user login
if(!isset($_SESSION['user'])){
    header('Location: ../auth/login.php');
    exit;
}

$project_id = (int)($_GET['project_id'] ?? 0);

// ambil data proyek
$project_res = $conn->query("SELECT * FROM projects WHERE id=$project_id LIMIT 1");
if(!$project_res || $project_res->num_rows === 0){
    die('Proyek tidak ditemukan.');
}

$project = $project_res->fetch_assoc();

// cek apakah user adalah owner proyek
if($_SESSION['user']['id'] != $project['owner_id']){
    die('Hanya manager proyek yang bisa menambah anggota.');
}

// ambil semua user
$all_users_res = $conn->query("SELECT id, name, email FROM users ORDER BY name");

// ambil anggota yang sudah ada di proyek
$existing_members_res = $conn->query("SELECT user_id FROM project_members WHERE project_id=$project_id");
$existing_members = [];
while($row = $existing_members_res->fetch_assoc()){
    $existing_members[] = $row['user_id'];
}

// jika form submit
if($_SERVER['REQUEST_METHOD'] === 'POST'){
    $selected_members = $_POST['members'] ?? [];
    foreach($selected_members as $user_id){
        $user_id = (int)$user_id;
        if(!in_array($user_id, $existing_members)){
            $conn->query("INSERT INTO project_members (project_id, user_id) VALUES ($project_id, $user_id)");
        }
    }
    $_SESSION['success'] = 'Anggota berhasil ditambahkan.';
    header("Location: add_project_members.php?project_id=$project_id");
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Tambah Anggota Proyek</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<div class="container mt-5">
    <h2>Tambah Anggota Proyek: <?php echo htmlspecialchars($project['name']); ?></h2>

    <?php if(isset($_SESSION['success'])): ?>
        <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
    <?php endif; ?>

    <form method="post">
        <div class="mb-3">
            <label for="members" class="form-label">Pilih anggota:</label>
            <select id="members" name="members[]" class="form-select" multiple size="10">
                <?php while($user = $all_users_res->fetch_assoc()): 
                    $selected = in_array($user['id'], $existing_members) ? 'selected' : '';
                ?>
                <option value="<?php echo $user['id']; ?>" <?php echo $selected; ?>>
                    <?php echo htmlspecialchars($user['name'] . ' (' . $user['email'] . ')'); ?>
                </option>
                <?php endwhile; ?>
            </select>
            <small class="text-muted">Ctrl/Cmd + klik untuk pilih lebih dari satu</small>
        </div>
        <button type="submit" class="btn btn-primary">Simpan Anggota</button>
        <a href="project_detail.php?id=<?php echo $project_id; ?>" class="btn btn-secondary">Kembali</a>
    </form>
</div>
</body>
</html>
