<?php
require '../config.php';

// Start Session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Require login
if (!isset($_SESSION['user'])) {
    $_SESSION['error'] = 'Anda harus login terlebih dahulu';
    header('Location: /htdocs_pm_project_complete/auth/login.php');
    exit;
}

// Validate sprint id
if (!isset($_GET['id']) || intval($_GET['id']) <= 0) {
    $_SESSION['error'] = 'ID sprint tidak valid';
    header('Location: /htdocs_pm_project_complete/index.php');
    exit;
}

$sprint_id = intval($_GET['id']);

$page_title = 'Edit Sprint';
require_once __DIR__ . '/../includes/header.php';

// Fetch sprint
$sprint = $conn->query("
    SELECT s.*, p.owner_id, p.id AS project_id, p.name AS project_name 
    FROM sprints s
    JOIN projects p ON s.project_id = p.id
    WHERE s.id = $sprint_id
")->fetch_assoc();

if (!$sprint) {
    $_SESSION['error'] = 'Sprint tidak ditemukan';
    header('Location: /htdocs_pm_project_complete/index.php');
    exit;
}

// Permission check: owner atau manager
$user = $_SESSION['user'];

if ($user['id'] != $sprint['owner_id'] && $user['role'] !== 'manager') {
    $_SESSION['error'] = 'Anda tidak memiliki izin untuk mengedit sprint ini';
    header('Location: /htdocs_pm_project_complete/index.php');
    exit;
}

// Get sprint members
$currentMembers = [];
$res = $conn->query("SELECT user_id FROM sprint_members WHERE sprint_id = $sprint_id");
while ($row = $res->fetch_assoc()) {
    $currentMembers[] = $row['user_id'];
}

// Handle submit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name = $conn->real_escape_string(trim($_POST['name'] ?? ''));
    $goal = $conn->real_escape_string(trim($_POST['goal'] ?? ''));
    $start_date = $conn->real_escape_string($_POST['start_date'] ?? '');
    $end_date = $conn->real_escape_string($_POST['end_date'] ?? '');

    $members = $_POST['members'] ?? [];

    if (empty($name) || empty($start_date)) {
        $error = 'Nama dan tanggal mulai wajib diisi';
    } elseif (empty($members)) {
        $error = 'Minimal 1 anggota harus dipilih';
    } else {
        try {
            $conn->begin_transaction();

            // Update sprint
            $stmt = $conn->prepare("
                UPDATE sprints
                SET name=?, goal=?, start_date=?, end_date=?
                WHERE id=?
            ");
            $stmt->bind_param("ssssi", $name, $goal, $start_date, $end_date, $sprint_id);
            $stmt->execute();

            // Reset sprint members
            $conn->query("DELETE FROM sprint_members WHERE sprint_id = $sprint_id");

            // Add new members
            $stmt = $conn->prepare("INSERT INTO sprint_members (sprint_id, user_id) VALUES (?, ?)");

            foreach ($members as $mID) {
                $uid = intval($mID);
                $stmt->bind_param("ii", $sprint_id, $uid);
                $stmt->execute();
            }

            // Ensure project owner always included
            if (!in_array($sprint['owner_id'], $members)) {
                $stmt->bind_param("ii", $sprint_id, $sprint['owner_id']);
                $stmt->execute();
            }

            $conn->commit();

            $_SESSION['success'] = 'Sprint berhasil diperbarui!';
            header("Location: /htdocs_pm_project_complete/sprints/list.php?project_id={$sprint['project_id']}");
            exit;

        } catch (Exception $e) {
            $conn->rollback();
            $error = 'Gagal memperbarui sprint, terjadi kesalahan server.';
        }
    }
}
?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card">

            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">Edit Sprint</h5>
                <a href="/htdocs_pm_project_complete/sprints/list.php?project_id=<?php echo $sprint['project_id']; ?>" 
                   class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-arrow-left me-1"></i> Kembali
                </a>
            </div>

            <div class="card-body">

                <div class="mb-4">
                    <h6 class="text-muted mb-1">Proyek</h6>
                    <h5><?php echo htmlspecialchars($sprint['project_name']); ?></h5>
                </div>

                <?php if (isset($error)): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>

                <form method="post" class="needs-validation" novalidate>

                    <div class="mb-3">
                        <label class="form-label">Nama Sprint *</label>
                        <input type="text" class="form-control" name="name" required 
                               value="<?php echo htmlspecialchars($sprint['name']); ?>">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Tujuan Sprint</label>
                        <textarea class="form-control" name="goal" rows="3"><?php echo htmlspecialchars($sprint['goal']); ?></textarea>
                    </div>

                    <!-- ANGGOTA -->
                    <div class="mb-3">
    <label class="form-label">
        Anggota Sprint <span class="text-danger">*</span>
    </label>

    <div class="border rounded p-3" style="max-height: 230px; overflow-y: auto;">

        <?php
        // Ambil anggota yang sudah terdaftar di project
$users = $conn->query("
    SELECT u.id, u.name, u.email
    FROM users u
    JOIN project_members pm ON u.id = pm.user_id
    WHERE pm.project_id = {$sprint['project_id']}
    ORDER BY u.name
");


        if ($users->num_rows > 0):
            while ($u = $users->fetch_assoc()):
                $checked = in_array($u['id'], $currentMembers) ? 'checked' : '';
        ?>
            <div class="form-check">
                <input class="form-check-input"
                       type="checkbox"
                       name="members[]"
                       value="<?php echo $u['id']; ?>"
                       id="member_<?php echo $u['id']; ?>"
                       <?php echo $checked; ?>>

                <label class="form-check-label" for="member_<?php echo $u['id']; ?>">
                    <?php echo htmlspecialchars($u['name']); ?>
                    <small class="text-muted">
                        (<?php echo htmlspecialchars($u['email']); ?>)
                    </small>
                </label>
            </div>
        <?php
            endwhile;
        else:
        ?>
            <div class="text-muted">Tidak ada user dengan role anggota</div>
        <?php endif; ?>

    </div>

    <div class="form-text">
        Centang anggota yang berhak mengakses sprint ini
    </div>
</div>


                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Tanggal Mulai *</label>
                            <input type="date" class="form-control" name="start_date" required
                                   value="<?php echo $sprint['start_date']; ?>">
                        </div>

                        <div class="col-md-6 mb-3">
                            <label class="form-label">Tanggal Selesai</label>
                            <input type="date" class="form-control" name="end_date"
                                   value="<?php echo $sprint['end_date'] ?? ''; ?>">
                        </div>
                    </div>

                    <div class="text-end">
                        <a href="/htdocs_pm_project_complete/sprints/list.php?project_id=<?php echo $sprint['project_id']; ?>" 
                           class="btn btn-outline-secondary">
                            Batal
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
