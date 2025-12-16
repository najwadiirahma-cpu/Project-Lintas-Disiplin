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

// Validate project ID
if (!isset($_GET['project_id']) || intval($_GET['project_id']) <= 0) {
    $_SESSION['error'] = 'ID proyek tidak valid';
    header('Location: /htdocs_pm_project_complete/index.php');
    exit;
}

$project_id = intval($_GET['project_id']);
$user_id    = $_SESSION['user']['id'];
$user_role  = $_SESSION['user']['role'];

$page_title = 'Daftar Sprint';
require_once __DIR__ . '/../includes/header.php';

// Get project
$project = $conn->query("
    SELECT p.*, u.name AS owner_name
    FROM projects p
    JOIN users u ON p.owner_id = u.id
    WHERE p.id = $project_id
")->fetch_assoc();

if (!$project) {
    $_SESSION['error'] = 'Proyek tidak ditemukan';
    header('Location: /htdocs_pm_project_complete/index.php');
    exit;
}

// Permission check
$is_member = $conn->query("
    SELECT 1 FROM project_members 
    WHERE project_id = $project_id AND user_id = $user_id
")->num_rows > 0;

if ($user_id != $project['owner_id'] && $user_role !== 'manager' && !$is_member) {
    $_SESSION['error'] = 'Anda tidak memiliki akses ke proyek ini';
    header('Location: /htdocs_pm_project_complete/index.php');
    exit;
}

$is_owner = ($user_id == $project['owner_id']);

// Get sprints + PIC + progress
$sprints = $conn->query("
    SELECT 
        s.*,
        u.name AS pic_name,
        COUNT(DISTINCT sm.user_id) AS member_count,
        COUNT(DISTINCT t.id) AS task_count,
        SUM(CASE WHEN t.status = 'done' THEN 1 ELSE 0 END) AS completed_tasks
    FROM sprints s
    LEFT JOIN users u ON s.pic_id = u.id
    LEFT JOIN sprint_members sm ON s.id = sm.sprint_id
    LEFT JOIN tasks t ON s.id = t.sprint_id
    WHERE s.project_id = $project_id
    GROUP BY s.id
    ORDER BY s.start_date DESC
");
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="mb-1"><?php echo htmlspecialchars($project['name']); ?></h2>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item">
                    <a href="/htdocs_pm_project_complete/index.php">Beranda</a>
                </li>
                <li class="breadcrumb-item active">
                    <?php echo htmlspecialchars($project['name']); ?>
                </li>
            </ol>
        </nav>
    </div>

    <?php if ($is_owner || $user_role === 'manager'): ?>
        <a href="create.php?project_id=<?php echo $project_id; ?>" class="btn btn-primary">
            <i class="bi bi-plus-lg me-1"></i> Sprint Baru
        </a>
    <?php endif; ?>
</div>

<div class="card">
    <div class="card-header">
        <h5 class="card-title mb-0">Daftar Sprint</h5>
    </div>

    <div class="card-body p-0">
        <?php if ($sprints->num_rows > 0): ?>
            <div class="list-group list-group-flush">

                <?php while ($s = $sprints->fetch_assoc()): 
                    $total = $s['task_count'] ?? 0;
                    $done  = $s['completed_tasks'] ?? 0;
                    $progress = $total ? round(($done / $total) * 100) : 0;
                ?>

                <div class="list-group-item">

                    <div class="d-flex justify-content-between">
                        <h5 class="mb-1">
                            <a href="/htdocs_pm_project_complete/tasks/kanban.php?sprint_id=<?php echo $s['id']; ?>" 
                               class="text-decoration-none">
                                <?php echo htmlspecialchars($s['name']); ?>
                            </a>

                            <span class="badge bg-info ms-2">
                                <i class="bi bi-people"></i> <?php echo $s['member_count']; ?>
                            </span>
                        </h5>

                        <small class="text-muted">
                            <?php echo date('d M Y', strtotime($s['start_date'])); ?> -
                            <?php echo $s['end_date'] 
                                ? date('d M Y', strtotime($s['end_date'])) 
                                : 'Tidak ada batas'; ?>
                        </small>
                    </div>

                    <p class="mb-1"><?php echo htmlspecialchars($s['goal']); ?></p>

                    <p class="mb-2">
                        <strong>PIC:</strong>
                        <?php echo $s['pic_name'] 
                            ? htmlspecialchars($s['pic_name']) 
                            : '<span class="text-muted">Belum ditentukan</span>'; ?>
                    </p>

                    <div class="d-flex justify-content-between align-items-center">
                        <div class="progress w-50" style="height: 8px;">
                            <div class="progress-bar bg-success" style="width: <?php echo $progress; ?>%"></div>
                        </div>

                        <small class="text-muted">
                            <?php echo $progress; ?>%
                            (<?php echo $done; ?>/<?php echo $total; ?> tugas)
                        </small>

                        <div class="btn-group">

    <a href="/htdocs_pm_project_complete/tasks/kanban.php?sprint_id=<?php echo $s['id']; ?>"
       class="btn btn-sm btn-primary">
        <i class="bi bi-kanban me-1"></i> Kanban
    </a>

    <a href="edit.php?id=<?php echo $s['id']; ?>" 
       class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-pencil"></i>
    </a>

    <?php if ($is_owner || $user_role === 'manager'): ?>
        <a href="delete.php?id=<?php echo $s['id']; ?>&project_id=<?php echo $project_id; ?>"
           class="btn btn-sm btn-outline-danger"
           onclick="return confirm('Yakin ingin menghapus sprint ini?')">
            <i class="bi bi-trash"></i>
        </a>
    <?php endif; ?>

</div>

                    </div>

                </div>

                <?php endwhile; ?>

            </div>
        <?php else: ?>
            <div class="text-center py-5 text-muted">
                Belum ada sprint
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
