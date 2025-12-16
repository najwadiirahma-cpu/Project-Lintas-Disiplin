<?php
if (!isset($_GET['id'])) {
    header('Location: /htdocs_pm_project_complete/index.php');
    exit;
}

$sprint_id = (int)$_GET['id'];
$page_title = 'Anggota Sprint';
require_once __DIR__ . '/../includes/header.php';

// Get sprint details
$sprint = $conn->query("
    SELECT s.*, p.name as project_name, p.owner_id 
    FROM sprints s
    JOIN projects p ON s.project_id = p.id
    WHERE s.id = $sprint_id
")->fetch_assoc();

if (!$sprint) {
    $_SESSION['error'] = 'Sprint tidak ditemukan';
    header('Location: /htdocs_pm_project_complete/index.php');
    exit;
}

// Check permissions
$is_owner = ($_SESSION['user']['id'] == $sprint['owner_id']);
$is_manager = ($_SESSION['user']['role'] === 'manager');
$is_member = $conn->query("
    SELECT 1 FROM sprint_members 
    WHERE sprint_id = $sprint_id AND user_id = {$_SESSION['user']['id']}
")->num_rows > 0;

if (!$is_owner && !$is_manager && !$is_member) {
    $_SESSION['error'] = 'Anda tidak memiliki akses ke halaman ini';
    header('Location: /htdocs_pm_project_complete/index.php');
    exit;
}

// Handle add/remove members
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_member']) && ($is_owner || $is_manager)) {
        $user_id = (int)$_POST['user_id'];
        $conn->query("
            INSERT IGNORE INTO sprint_members (sprint_id, user_id) 
            VALUES ($sprint_id, $user_id)
        ");
    } elseif (isset($_POST['remove_member']) && ($is_owner || $is_manager)) {
        $user_id = (int)$_POST['user_id'];
        $conn->query("
            DELETE FROM sprint_members 
            WHERE sprint_id = $sprint_id AND user_id = $user_id
        ");
    }
}

// Get current members
$members = $conn->query("
    SELECT u.id, u.name, u.email,
           u.id = ".(int)$_SESSION['user']['id']." as is_me
    FROM users u
    JOIN sprint_members sm ON u.id = sm.user_id
    JOIN project_members pm ON u.id = pm.user_id AND pm.project_id = {$sprint['project_id']}
    ORDER BY u.name
");

// Get available users to add (role 'anggota' saja)
$available_users = $conn->query("
    SELECT u.id, u.name, u.email 
    FROM users u
    JOIN project_members pm ON u.id = pm.user_id
    WHERE pm.project_id = {$sprint['project_id']}
      AND pm.role = 'anggota'
      AND u.id NOT IN (
          SELECT user_id FROM sprint_members 
          WHERE sprint_id = $sprint_id
      )
    ORDER BY u.name
");

?>

<div class="container">
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/htdocs_pm_project_complete/index.php">Beranda</a></li>
            <li class="breadcrumb-item"><a href="/htdocs_pm_project_complete/sprints/list.php?project_id=<?php echo $sprint['project_id']; ?>">
                <?php echo htmlspecialchars($sprint['project_name']); ?>
            </a></li>
            <li class="breadcrumb-item active">Anggota Sprint</li>
        </ol>
    </nav>

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Anggota Sprint: <?php echo htmlspecialchars($sprint['name']); ?></h5>
            <a href="/htdocs_pm_project_complete/sprints/list.php?project_id=<?php echo $sprint['project_id']; ?>" 
               class="btn btn-sm btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Kembali
            </a>
        </div>
        <div class="card-body">
            <?php if ($is_owner || $is_manager): ?>
            <div class="mb-4">
                <h6>Tambah Anggota</h6>
                <form method="post" class="row g-3">
                    <div class="col-md-8">
                        <select name="user_id" class="form-select" required>
                            <option value="">Pilih Anggota</option>
                            <?php while ($user = $available_users->fetch_assoc()): ?>
                                <option value="<?php echo $user['id']; ?>">
                                    <?php echo htmlspecialchars($user['name'] . ' (' . $user['email'] . ')'); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <button type="submit" name="add_member" class="btn btn-primary w-100">
                            <i class="bi bi-plus-lg me-1"></i> Tambah
                        </button>
                    </div>
                </form>
            </div>
            <?php endif; ?>

            <h6 class="mb-3">Daftar Anggota</h6>
            <div class="list-group">
                <?php while ($member = $members->fetch_assoc()): ?>
                <div class="list-group-item d-flex justify-content-between align-items-center">
                    <div>
                        <div class="d-flex align-items-center">
                            <?php if ($member['is_me']): ?>
                                <span class="badge bg-primary me-2">Anda</span>
                            <?php endif; ?>
                            <div>
                                <h6 class="mb-0"><?php echo htmlspecialchars($member['name']); ?></h6>
                                <small class="text-muted"><?php echo htmlspecialchars($member['email']); ?></small>
                            </div>
                        </div>
                    </div>
                    <div>
                        <?php if (($is_owner || $is_manager) && !$member['is_me']): ?>
                        <form method="post" class="d-inline">
                            <input type="hidden" name="user_id" value="<?php echo $member['id']; ?>">
                            <button type="submit" name="remove_member" class="btn btn-sm btn-outline-danger"
                                    onclick="return confirm('Hapus anggota ini dari sprint?')">
                                <i class="bi bi-x-lg"></i> Hapus
                            </button>
                        </form>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>