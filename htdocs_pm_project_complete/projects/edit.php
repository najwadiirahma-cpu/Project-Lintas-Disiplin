<?php
if (!isset($_GET['id'])) {
    header('Location: /htdocs_pm_project_complete/index.php');
    exit;
}

$project_id = (int)$_GET['id'];
$page_title = 'Edit Proyek';
require_once __DIR__ . '/../includes/header.php';

// Get project details
$project = $conn->query("
    SELECT p.*, u.name as owner_name 
    FROM projects p 
    JOIN users u ON p.owner_id = u.id 
    WHERE p.id = $project_id
")->fetch_assoc();

if (!$project) {
    $_SESSION['error'] = 'Proyek tidak ditemukan';
    header('Location: /htdocs_pm_project_complete/index.php');
    exit;
}

// Check if current user is the owner
if ($_SESSION['user']['id'] != $project['owner_id'] && $_SESSION['user']['role'] !== 'manager') {
    $_SESSION['error'] = 'Anda tidak memiliki izin untuk mengedit proyek ini';
    header('Location: /htdocs_pm_project_complete/index.php');
    exit;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $conn->real_escape_string(trim($_POST['name'] ?? ''));
    $description = $conn->real_escape_string(trim($_POST['description'] ?? ''));
    $start_date = !empty($_POST['start_date']) ? $conn->real_escape_string($_POST['start_date']) : null;
    $end_date = !empty($_POST['end_date']) ? $conn->real_escape_string($_POST['end_date']) : null;
    
    if (empty($name)) {
        $error = 'Nama proyek harus diisi';
    } else {
        $stmt = $conn->prepare("
            UPDATE projects 
            SET name = ?, description = ?, start_date = ?, end_date = ?
            WHERE id = ?
        ");
        $stmt->bind_param("ssssi", $name, $description, $start_date, $end_date, $project_id);
        
        if ($stmt->execute()) {
            $_SESSION['success'] = 'Proyek berhasil diperbarui!';
            header("Location: /htdocs_pm_project_complete/sprints/list.php?project_id=$project_id");
            exit;
        } else {
            $error = 'Gagal memperbarui proyek. Silakan coba lagi.';
        }
    }
}
?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">Edit Proyek</h5>
                <a href="/htdocs_pm_project_complete/sprints/list.php?project_id=<?php echo $project_id; ?>" 
                   class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-arrow-left me-1"></i> Kembali
                </a>
            </div>
            <div class="card-body">
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>

                <form method="post" class="needs-validation" novalidate>
                    <div class="mb-3">
                        <label for="name" class="form-label">Nama Proyek <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="name" name="name" required 
                               value="<?php echo htmlspecialchars($project['name']); ?>">
                        <div class="invalid-feedback">Mohon isi nama proyek</div>
                    </div>

                    <div class="mb-3">
                        <label for="description" class="form-label">Deskripsi</label>
                        <textarea class="form-control" id="description" name="description" rows="3"><?php 
                            echo htmlspecialchars($project['description']); 
                        ?></textarea>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="start_date" class="form-label">Tanggal Mulai</label>
                            <input type="date" class="form-control datepicker" id="start_date" name="start_date"
                                   value="<?php echo $project['start_date'] ?? ''; ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="end_date" class="form-label">Tanggal Selesai</label>
                            <input type="date" class="form-control datepicker" id="end_date" name="end_date"
                                   value="<?php echo $project['end_date'] ?? ''; ?>">
                        </div>
                    </div>

                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                        <a href="/htdocs_pm_project_complete/sprints/list.php?project_id=<?php echo $project_id; ?>" 
                           class="btn btn-outline-secondary me-md-2">
                            <i class="bi bi-x-lg me-1"></i> Batal
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-save me-1"></i> Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>