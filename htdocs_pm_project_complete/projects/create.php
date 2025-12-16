<?php
$page_title = 'Buat Proyek Baru';
require_once __DIR__ . '/../includes/header.php';

if ($_SESSION['user']['role'] !== 'manager') {
    $_SESSION['error'] = 'Anda tidak memiliki izin untuk mengakses halaman ini.';
    header('Location: /htdocs_pm_project_complete/index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $conn->real_escape_string(trim($_POST['name'] ?? ''));
    $description = $conn->real_escape_string(trim($_POST['description'] ?? ''));
    $start_date = !empty($_POST['start_date']) ? $conn->real_escape_string($_POST['start_date']) : null;
    $end_date = !empty($_POST['end_date']) ? $conn->real_escape_string($_POST['end_date']) : null;

    // Ambil anggota yang dipilih
    $members = $_POST['members'] ?? []; // array user_id anggota

    if (empty($name)) {
        $error = 'Nama proyek harus diisi';
    } else {
        $stmt = $conn->prepare("INSERT INTO projects (name, description, start_date, end_date, owner_id) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssi", $name, $description, $start_date, $end_date, $_SESSION['user']['id']);
        
        if ($stmt->execute()) {
            $project_id = $stmt->insert_id;

            // Simpan anggota ke project_members
            if (!empty($members)) {
                $member_stmt = $conn->prepare("INSERT INTO project_members (project_id, user_id, role) VALUES (?, ?, 'anggota')");
                foreach ($members as $user_id) {
                    $member_stmt->bind_param("ii", $project_id, $user_id);
                    $member_stmt->execute();
                }
            }

            $_SESSION['success'] = 'Proyek berhasil dibuat!';
            header("Location: /htdocs_pm_project_complete/sprints/list.php?project_id=$project_id");
            exit;
        } else {
            $error = 'Gagal membuat proyek. Silakan coba lagi.';
        }
    }
}

// Ambil semua anggota (role anggota) untuk checklist
$members_result = $conn->query("SELECT id, name FROM users WHERE role='anggota'");
?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">Buat Proyek Baru</h5>
                <a href="/htdocs_pm_project_complete/index.php" class="btn btn-sm btn-outline-secondary">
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
                               value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>">
                        <div class="invalid-feedback">Mohon isi nama proyek</div>
                    </div>

                    <div class="mb-3">
                        <label for="description" class="form-label">Deskripsi</label>
                        <textarea class="form-control" id="description" name="description" rows="3"><?php 
                            echo htmlspecialchars($_POST['description'] ?? ''); 
                        ?></textarea>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="start_date" class="form-label">Tanggal Mulai</label>
                            <input type="date" class="form-control datepicker" id="start_date" name="start_date"
                                   value="<?php echo htmlspecialchars($_POST['start_date'] ?? ''); ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="end_date" class="form-label">Tanggal Selesai</label>
                            <input type="date" class="form-control datepicker" id="end_date" name="end_date"
                                   value="<?php echo htmlspecialchars($_POST['end_date'] ?? ''); ?>">
                        </div>
                    </div>

                    <!-- Tambahkan checklist anggota -->
                    <div class="mb-3">
                        <label class="form-label">Pilih Anggota Proyek</label>
                        <div class="form-check">
                            <?php while($member = $members_result->fetch_assoc()): ?>
                                <input class="form-check-input" type="checkbox" 
                                       name="members[]" value="<?php echo $member['id']; ?>" 
                                       id="member_<?php echo $member['id']; ?>"
                                       <?php echo (isset($_POST['members']) && in_array($member['id'], $_POST['members'])) ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="member_<?php echo $member['id']; ?>">
                                    <?php echo htmlspecialchars($member['name']); ?>
                                </label><br>
                            <?php endwhile; ?>
                        </div>
                    </div>

                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                        <button type="reset" class="btn btn-outline-secondary me-md-2">
                            <i class="bi bi-arrow-counterclockwise me-1"></i> Reset
                        </button>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-save me-1"></i> Simpan Proyek
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
