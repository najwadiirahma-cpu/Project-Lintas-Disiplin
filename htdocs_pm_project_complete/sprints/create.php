<?php
session_start();
require_once __DIR__ . '/../config.php';

$page_title = 'Buat Sprint Baru';

// Validasi project_id
if (!isset($_GET['project_id']) || intval($_GET['project_id']) <= 0) {
    header('Location: /htdocs_pm_project_complete/index.php');
    exit;
}

$project_id = (int) $_GET['project_id'];

// Ambil project
$project = $conn->query("SELECT * FROM projects WHERE id = $project_id")->fetch_assoc();
if (!$project) {
    $_SESSION['error'] = 'Proyek tidak ditemukan';
    header('Location: /htdocs_pm_project_complete/index.php');
    exit;
}

// Akses: owner / manager
if ($_SESSION['user']['id'] != $project['owner_id'] && $_SESSION['user']['role'] !== 'manager') {
    $_SESSION['error'] = 'Anda tidak memiliki izin';
    header('Location: /htdocs_pm_project_complete/index.php');
    exit;
}

// Handle submit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name       = trim($_POST['name'] ?? '');
    $goal       = trim($_POST['goal'] ?? '');
    $start_date = $_POST['start_date'] ?? '';
    $end_date   = $_POST['end_date'] ?? '';
    $members    = $_POST['members'] ?? [];
    $pic_id     = (int) ($_POST['pic_id'] ?? 0);

    if (empty($name) || empty($start_date)) {
        $error = 'Nama dan tanggal mulai wajib diisi';
    } elseif (empty($members)) {
        $error = 'Pilih minimal satu anggota sprint';
    } elseif (!$pic_id || !in_array($pic_id, $members)) {
        $error = 'PIC harus dipilih dari anggota sprint';
    } else {

        $conn->begin_transaction();

        try {
            // Insert sprint + PIC
            $stmt = $conn->prepare("
                INSERT INTO sprints (project_id, name, goal, start_date, end_date, pic_id)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->bind_param(
                "issssi",
                $project_id,
                $name,
                $goal,
                $start_date,
                $end_date,
                $pic_id
            );
            $stmt->execute();

            $sprint_id = $conn->insert_id;

            // Insert sprint members
            $stmt = $conn->prepare("
                INSERT INTO sprint_members (sprint_id, user_id)
                VALUES (?, ?)
            ");

            foreach ($members as $uid) {
                $uid = (int) $uid;
                $stmt->bind_param("ii", $sprint_id, $uid);
                $stmt->execute();
            }

            // Pastikan owner ikut sprint
            if (!in_array($project['owner_id'], $members)) {
                $stmt->bind_param("ii", $sprint_id, $project['owner_id']);
                $stmt->execute();
            }

            $conn->commit();

            $_SESSION['success'] = 'Sprint berhasil dibuat';
            header("Location: /htdocs_pm_project_complete/sprints/list.php?project_id=$project_id");
            exit;

        } catch (Exception $e) {
            $conn->rollback();
            $error = 'Gagal membuat sprint';
        }
    }
}

// Ambil user role anggota
// Ambil anggota yang sudah terdaftar di project
$users = $conn->query("
    SELECT u.id, u.name, u.email
    FROM users u
    JOIN project_members pm ON u.id = pm.user_id
    WHERE pm.project_id = $project_id
    ORDER BY u.name
");


$selectedMembers = $_POST['members'] ?? [];
$selectedPIC     = $_POST['pic_id'] ?? '';
?>

<?php require_once __DIR__ . '/../includes/header.php'; ?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card">

            <div class="card-header d-flex justify-content-between">
                <h5 class="mb-0">Buat Sprint Baru</h5>
                <a href="list.php?project_id=<?php echo $project_id; ?>" 
                   class="btn btn-sm btn-outline-secondary">Kembali</a>
            </div>

            <div class="card-body">

                <?php if (isset($error)): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>

                <form method="post">

                    <div class="mb-3">
                        <label class="form-label">Nama Sprint *</label>
                        <input type="text" class="form-control" name="name"
                               value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Tujuan Sprint</label>
                        <textarea class="form-control" name="goal" rows="3"><?php
                            echo htmlspecialchars($_POST['goal'] ?? '');
                        ?></textarea>
                    </div>

                    <!-- ANGGOTA -->
                    <div class="mb-3">
                        <label class="form-label">Anggota Sprint *</label>
                        <div class="border rounded p-3" style="max-height:240px; overflow-y:auto;">
                            <?php while ($u = $users->fetch_assoc()): ?>
                                <div class="form-check">
                                    <input class="form-check-input member-checkbox"
                                           type="checkbox"
                                           name="members[]"
                                           value="<?php echo $u['id']; ?>"
                                           id="m_<?php echo $u['id']; ?>"
                                           <?php echo in_array($u['id'], $selectedMembers) ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="m_<?php echo $u['id']; ?>">
                                        <?php echo htmlspecialchars($u['name']); ?>
                                        <small class="text-muted">(<?php echo $u['email']; ?>)</small>
                                    </label>
                                </div>
                            <?php endwhile; ?>
                        </div>
                    </div>

                    <!-- PIC -->
                    <div class="mb-3">
                        <label class="form-label">Penanggung Jawab (PIC) *</label>
                        <select name="pic_id" class="form-select" required>
                            <option value="">-- Pilih PIC --</option>
                            <?php
                            // reset pointer
                            $users->data_seek(0);
                            while ($u = $users->fetch_assoc()):
                            ?>
                                <option value="<?php echo $u['id']; ?>"
                                    <?php echo ($selectedPIC == $u['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($u['name']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                        <div class="form-text">
                            PIC harus termasuk dalam anggota sprint
                        </div>
                    </div>

                    <!-- TANGGAL -->
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Tanggal Mulai *</label>
                            <input type="date" class="form-control" name="start_date"
                                   value="<?php echo htmlspecialchars($_POST['start_date'] ?? ''); ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Tanggal Selesai</label>
                            <input type="date" class="form-control" name="end_date"
                                   value="<?php echo htmlspecialchars($_POST['end_date'] ?? ''); ?>">
                        </div>
                    </div>

                    <div class="text-end">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-save me-1"></i> Simpan Sprint
                        </button>
                    </div>

                </form>

            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
