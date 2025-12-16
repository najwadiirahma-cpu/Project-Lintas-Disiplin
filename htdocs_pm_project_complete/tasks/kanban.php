<?php
session_start();
require_once __DIR__ . '/../config.php';

if (!isset($_GET['sprint_id'])) {
    header('Location: /htdocs_pm_project_complete/index.php');
    exit;
}

$sprint_id = (int)$_GET['sprint_id'];
$page_title = 'Kanban Board';
require_once __DIR__ . '/../includes/header.php';

// Get sprint and project details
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

// Get tasks
$tasksRes = $conn->query("
    SELECT t.*, u.name as assignee_name 
    FROM tasks t
    LEFT JOIN users u ON t.assigned_to = u.id
    WHERE t.sprint_id = $sprint_id
    ORDER BY 
        CASE 
            WHEN t.priority = 'high' THEN 1
            WHEN t.priority = 'medium' THEN 2
            WHEN t.priority = 'low' THEN 3
            ELSE 4
        END,
        t.due_date ASC
");

$tasks = [];
while ($row = $tasksRes->fetch_assoc()) {
    $status = $row['status'] ?: 'backlog';
    $tasks[$status][] = $row;
}

$statuses = ['backlog' => 'Backlog', 'in_progress' => 'In Progress', 'review' => 'Review', 'done' => 'Done'];
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="mb-1"><?php echo htmlspecialchars($sprint['name']); ?></h2>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="/htdocs_pm_project_complete/index.php">Beranda</a></li>
                <li class="breadcrumb-item"><a href="/htdocs_pm_project_complete/sprints/list.php?project_id=<?php echo $sprint['project_id']; ?>">
                    <?php echo htmlspecialchars($sprint['project_name']); ?></a></li>
                <li class="breadcrumb-item active" aria-current="page"><?php echo htmlspecialchars($sprint['name']); ?></li>
            </ol>
        </nav>
    </div>
    <div>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#newTaskModal">
            <i class="bi bi-plus-lg me-1"></i> Tugas Baru
        </button>
    </div>
</div>

<div class="kanban-board d-flex gap-3">
    <?php foreach ($statuses as $statusKey => $statusLabel): ?>
        <div class="kanban-column border rounded p-2 flex-fill" 
             ondrop="drop(event)" 
             ondragover="allowDrop(event)" 
             data-status="<?php echo $statusKey; ?>">
            <div class="kanban-column-header d-flex justify-content-between align-items-center mb-2">
                <h6 class="mb-0"><?php echo $statusLabel; ?></h6>
                <span class="badge bg-primary" id="badge-<?php echo $statusKey; ?>">
                    <?php echo count($tasks[$statusKey] ?? []); ?> tugas
                </span>
            </div>

            <div class="kanban-items" id="column-<?php echo $statusKey; ?>">
                <?php if (!empty($tasks[$statusKey])): ?>
                    <?php foreach ($tasks[$statusKey] as $task): ?>
                        <div class="kanban-item border rounded p-2 mb-2 priority-<?php echo $task['priority'] ?? 'medium'; ?>" 
                             draggable="true" 
                             ondragstart="drag(event)" 
                             id="task-<?php echo $task['id']; ?>" 
                             data-task-id="<?php echo $task['id']; ?>">
                            <div class="d-flex justify-content-between align-items-start mb-1">
                                <h6 class="mb-0"><?php echo htmlspecialchars($task['title']); ?></h6>
                                <div class="dropdown">
    <button class="btn btn-sm btn-link text-muted p-0" type="button" 
            data-bs-toggle="dropdown" aria-expanded="false">
        <i class="bi bi-three-dots-vertical"></i>
    </button>
    <ul class="dropdown-menu dropdown-menu-end">
        <li><a class="dropdown-item edit-task" href="#" data-task-id="<?php echo $task['id']; ?>">
            <i class="bi bi-pencil me-2"></i>Edit</a></li>
        <li><a class="dropdown-item text-danger delete-task" href="#" data-task-id="<?php echo $task['id']; ?>">
            <i class="bi bi-trash me-2"></i>Hapus</a></li>
    </ul>
</div>

                            </div>
                            <p class="small text-muted mb-2"><?php 
                                echo nl2br(htmlspecialchars(mb_strimwidth($task['description'] ?? '', 0, 100, '...')));
                            ?></p>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="badge bg-light text-dark">
                                    <i class="bi bi-person me-1"></i>
                                    <?php echo $task['assignee_name'] ?: 'Belum ada'; ?>
                                </span>
                                <?php if (!empty($task['due_date'])): ?>
                                    <small class="text-muted">
                                        <i class="bi bi-calendar3 me-1"></i>
                                        <?php echo date('d M', strtotime($task['due_date'])); ?>
                                    </small>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<!-- New Task Modal -->
<div class="modal fade" id="newTaskModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Tugas Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="post" action="save_task.php">
                <input type="hidden" name="sprint_id" value="<?php echo $sprint_id; ?>">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="title" class="form-label">Judul Tugas <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="title" name="title" required>
                    </div>
                    <div class="mb-3">
                        <label for="description" class="form-label">Deskripsi</label>
                        <textarea class="form-control" id="description" name="description" rows="3"></textarea>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="priority" class="form-label">Prioritas</label>
                            <select class="form-select" id="priority" name="priority">
                                <option value="high">Tinggi</option>
                                <option value="medium" selected>Sedang</option>
                                <option value="low">Rendah</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="due_date" class="form-label">Batas Waktu</label>
                            <input type="date" class="form-control" id="due_date" name="due_date">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="assigned_to" class="form-label">Ditugaskan Kepada</label>
                        <select class="form-select" id="assigned_to" name="assigned_to">
                            <option value="">Pilih Anggota</option>
                            <?php
                            $members = $conn->query("
                                SELECT u.id, u.name 
                                FROM users u
                                JOIN project_members pm ON u.id = pm.user_id
                                WHERE pm.project_id = {$sprint['project_id']}
                                ORDER BY u.name
                            ");
                            while ($member = $members->fetch_assoc()):
                            ?>
                                <option value="<?php echo $member['id']; ?>">
                                    <?php echo htmlspecialchars($member['name']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save me-1"></i> Simpan Tugas
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Task Modal -->
<div class="modal fade" id="editTaskModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Tugas</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="editTaskForm">
                <input type="hidden" name="task_id" id="edit_task_id">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="edit_title" class="form-label">Judul Tugas <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="edit_title" name="title" required>
                    </div>
                    <div class="mb-3">
                        <label for="edit_description" class="form-label">Deskripsi</label>
                        <textarea class="form-control" id="edit_description" name="description" rows="3"></textarea>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="edit_priority" class="form-label">Prioritas</label>
                            <select class="form-select" id="edit_priority" name="priority">
                                <option value="high">Tinggi</option>
                                <option value="medium">Sedang</option>
                                <option value="low">Rendah</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="edit_due_date" class="form-label">Batas Waktu</label>
                            <input type="date" class="form-control" id="edit_due_date" name="due_date">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="edit_assigned_to" class="form-label">Ditugaskan Kepada</label>
                        <select class="form-select" id="edit_assigned_to" name="assigned_to">
                            <option value="">Pilih Anggota</option>
                            <?php
                            $members = $conn->query("SELECT u.id, u.name 
                                FROM users u
                                JOIN project_members pm ON u.id = pm.user_id
                                WHERE pm.project_id = {$sprint['project_id']}
                                ORDER BY u.name");
                            while ($member = $members->fetch_assoc()):
                            ?>
                                <option value="<?php echo $member['id']; ?>"><?php echo htmlspecialchars($member['name']); ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>


<script>
function allowDrop(ev) {
    ev.preventDefault();
}

function drag(ev) {
    ev.dataTransfer.setData("text", ev.target.dataset.taskId);
}

function drop(ev) {
    ev.preventDefault();
    const taskId = ev.dataTransfer.getData("text");
    const newStatus = ev.currentTarget.dataset.status;
    const taskElement = document.getElementById('task-' + taskId);

    // pindahkan DOM
    ev.currentTarget.querySelector('.kanban-items').appendChild(taskElement);

    // update badge count
    updateBadgeCounts();

    // kirim AJAX untuk update status
    fetch('/tasks/update_task_status.php', { // pastikan path benar
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ task_id: taskId, status: newStatus })
    })
    .then(res => res.json())
    .then(data => {
        if (!data.success) alert('Gagal update status');
    })
    .catch(err => console.error(err));
}
// Edit task
document.querySelectorAll('.edit-task').forEach(btn => {
    btn.addEventListener('click', e => {
        e.preventDefault();
        const taskId = btn.dataset.taskId;

        // ambil data task via AJAX
        fetch('/tasks/get_task.php?task_id=' + taskId)
            .then(res => res.json())
            .then(data => {
                if(data.success) {
                    const t = data.task;
                    document.getElementById('edit_task_id').value = t.id;
                    document.getElementById('edit_title').value = t.title;
                    document.getElementById('edit_description').value = t.description;
                    document.getElementById('edit_priority').value = t.priority;
                    document.getElementById('edit_due_date').value = t.due_date;
                    document.getElementById('edit_assigned_to').value = t.assigned_to;
                    new bootstrap.Modal(document.getElementById('editTaskModal')).show();
                } else {
                    alert('Gagal mengambil data tugas');
                }
            });
    });
});

// Submit edit form
document.getElementById('editTaskForm').addEventListener('submit', e => {
    e.preventDefault();
    const formData = new FormData(e.target);
    fetch('/tasks/update_task.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if(data.success) location.reload(); // refresh untuk update board
        else alert(data.message);
    });
});

// Delete task
document.querySelectorAll('.delete-task').forEach(btn => {
    btn.addEventListener('click', e => {
        e.preventDefault();
        if(!confirm('Hapus tugas ini?')) return;
        const taskId = btn.dataset.taskId;

        fetch('/tasks/delete_task.php', {
            method: 'POST',
            headers: { 'Content-Type':'application/json' },
            body: JSON.stringify({ task_id: taskId })
        })
        .then(res => res.json())
        .then(data => {
            if(data.success) location.reload();
            else alert(data.message);
        });
    });
});

function updateBadgeCounts() {
    document.querySelectorAll('.kanban-column').forEach(col => {
        const status = col.dataset.status;
        const count = col.querySelectorAll('.kanban-item').length;
        const badge = document.getElementById('badge-' + status);
        if (badge) badge.textContent = count + ' tugas';
    });
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
