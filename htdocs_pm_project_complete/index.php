<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include database configuration
require 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user'])) {
    header('Location: /htdocs_pm_project_complete/auth/login.php');
    exit;
}

// Rest of your existing code...
$user_id = $_SESSION['user']['id'];
$is_manager = ($_SESSION['user']['role'] === 'manager');
// ... rest of your code
// Get projects where user is owner
$user_id = $_SESSION['user']['id'];
$is_manager = ($_SESSION['user']['role'] === 'manager');

// First, check if project_members table exists
$table_check = $conn->query("SHOW TABLES LIKE 'project_members'");
$has_project_members = $table_check->num_rows > 0;

// Build the query based on whether project_members table exists
if ($has_project_members) {
    $query = "SELECT DISTINCT p.*, u.name as owner_name 
              FROM projects p 
              JOIN users u ON p.owner_id = u.id 
              WHERE p.owner_id = ? 
              OR p.id IN (SELECT project_id FROM project_members WHERE user_id = ?)
              ORDER BY p.created_at DESC";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ii", $user_id, $user_id);
} else {
    $query = "SELECT p.*, u.name as owner_name 
              FROM projects p 
              JOIN users u ON p.owner_id = u.id 
              WHERE p.owner_id = ? 
              ORDER BY p.created_at DESC";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $user_id);
}

$stmt->execute();
$projects = $stmt->get_result();
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Dashboard - PM App</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <style>
    :root {
      --primary: #4361ee;
      --primary-hover: #3a56d4;
      --secondary: #6c757d;
      --success: #2ecc71;
      --danger: #e74c3c;
    }
    body { 
      background-color: #f8fafc;
      color: #1e293b;
    }
    .navbar {
      background: white;
      box-shadow: 0 2px 10px rgba(0,0,0,0.05);
    }
    .navbar-brand {
      color: var(--primary) !important;
      font-weight: 700;
      font-size: 1.5rem;
    }
    .welcome-card {
      background: linear-gradient(135deg, #4361ee 0%, #3a0ca3 100%);
      color: white;
      border-radius: 12px;
      padding: 2rem;
      margin-bottom: 2rem;
      box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
    }
    .project-card {
      background: white;
      border-radius: 12px;
      border: 1px solid #e2e8f0;
      transition: all 0.3s ease;
      height: 100%;
      display: flex;
      flex-direction: column;
    }
    .project-card:hover {
      transform: translateY(-5px);
      box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
    }
    .project-header {
      border-bottom: 1px solid #e2e8f0;
      padding: 1.25rem;
    }
    .project-body {
      padding: 1.25rem;
      flex-grow: 1;
      display: flex;
      flex-direction: column;
    }
    .project-description {
      color: #64748b;
      flex-grow: 1;
      margin-bottom: 1rem;
    }
    .project-footer {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 0.75rem 1.25rem;
      background-color: #f8fafc;
      border-top: 1px solid #e2e8f0;
      border-radius: 0 0 12px 12px;
    }
    .btn-primary {
      background-color: var(--primary);
      border-color: var(--primary);
    }
    .btn-primary:hover {
      background-color: var(--primary-hover);
      border-color: var(--primary-hover);
    }
    .badge-role {
      background-color: #e0f2fe;
      color: #0369a1;
      font-weight: 500;
      padding: 0.35em 0.65em;
    }
  </style>
</head>
<body>
  <!-- Navbar -->
  <nav class="navbar navbar-expand-lg navbar-light mb-4">
    <div class="container">
      <a class="navbar-brand" href="#"><i class="bi bi-kanban-fill me-2"></i>PM App</a>
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
        <span class="navbar-toggler-icon"></span>
      </button>
      <div class="collapse navbar-collapse" id="navbarNav">
        <ul class="navbar-nav me-auto">
          <li class="nav-item">
            <a class="nav-link active" href="#"><i class="bi bi-house-door me-1"></i> Beranda</a>
          </li>
        </ul>
        <div class="d-flex align-items-center">
          <span class="me-3 text-muted">
            <i class="bi bi-person-circle me-1"></i> 
            <?php echo htmlspecialchars($_SESSION['user']['name']); ?>
            <span class="badge bg-primary ms-2"><?php echo ucfirst($_SESSION['user']['role']); ?></span>
          </span>
          <a href="logout.php" class="btn btn-outline-danger btn-sm">
            <i class="bi bi-box-arrow-right"></i> Logout
          </a>
        </div>
      </div>
    </div>
  </nav>

  <!-- Main Content -->
  <div class="container mb-5">
    <!-- Welcome Card -->
    <div class="welcome-card">
      <div class="row align-items-center">
        <div class="col-md-8">
          <h2 class="mb-3">Selamat Datang, <?php echo htmlspecialchars($_SESSION['user']['name']); ?>!</h2>
          <p class="lead mb-0">Kelola proyek Anda dengan mudah dan efisien.</p>
        </div>
        <div class="col-md-4 text-md-end mt-3 mt-md-0">
          <?php if($is_manager): ?>
            <a href="projects/create.php" class="btn btn-light">
              <i class="bi bi-plus-lg me-2"></i> Buat Proyek Baru
            </a>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <!-- Projects Section -->
    <div class="d-flex justify-content-between align-items-center mb-4">
      <h4 class="mb-0">Daftar Proyek</h4>
      <div class="text-muted">
        <i class="bi bi-grid-3x3-gap me-1"></i> Total: <?php echo $projects->num_rows; ?> Proyek
      </div>
    </div>

    <?php if(isset($_SESSION['success'])): ?>
      <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
        <?php 
          echo $_SESSION['success']; 
          unset($_SESSION['success']);
        ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    <?php endif; ?>

    <div class="row g-4">
      <?php if($projects && $projects->num_rows > 0): ?>
        <?php while($project = $projects->fetch_assoc()): ?>
          <div class="col-md-6 col-lg-4">
            <div class="project-card h-100">
              <div class="project-header">
                <div class="d-flex justify-content-between align-items-start">
                  <div>
                    <h5 class="mb-1 fw-bold"><?php echo htmlspecialchars($project['name']); ?></h5>
                    <span class="badge bg-light text-dark">
                      <i class="bi bi-person me-1"></i> <?php echo htmlspecialchars($project['owner_name']); ?>
                      <?php if($project['owner_id'] == $_SESSION['user']['id']): ?>
                        <span class="badge bg-primary ms-1">Pemilik</span>
                      <?php endif; ?>
                    </span>
                  </div>
                  <div class="dropdown">
                    <button class="btn btn-sm btn-link text-muted" type="button" data-bs-toggle="dropdown">
                      <i class="bi bi-three-dots-vertical"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                      <li>
                        <a class="dropdown-item" href="sprints/list.php?project_id=<?php echo $project['id']; ?>">
                          <i class="bi bi-kanban me-2"></i>Lihat Sprint
                        </a>
                      </li>
                      <?php if($is_manager && $project['owner_id'] == $_SESSION['user']['id']): ?>
                        <li>
                          <a class="dropdown-item" href="projects/edit.php?id=<?php echo $project['id']; ?>">
                            <i class="bi bi-pencil me-2"></i>Edit Proyek
                          </a>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                          <a class="dropdown-item text-danger" 
                             href="projects/delete.php?id=<?php echo $project['id']; ?>" 
                             onclick="return confirm('Hapus proyek ini? Tindakan ini tidak dapat dibatalkan.')">
                            <i class="bi bi-trash me-2"></i>Hapus
                          </a>
                        </li>
                      <?php endif; ?>
                    </ul>
                  </div>
                </div>
              </div>
              <div class="project-body">
                <p class="project-description">
                  <?php 
                    echo !empty($project['description']) 
                      ? nl2br(htmlspecialchars($project['description'])) 
                      : '<span class="text-muted fst-italic">Tidak ada deskripsi</span>'; 
                  ?>
                </p>
                <div class="mt-auto">
                  <?php if($project['start_date'] || $project['end_date']): ?>
                    <div class="d-flex gap-2 mb-3">
                      <?php if($project['start_date']): ?>
                        <span class="badge bg-light text-dark">
                          <i class="bi bi-calendar3 me-1"></i> Mulai: <?php echo date('d M Y', strtotime($project['start_date'])); ?>
                        </span>
                      <?php endif; ?>
                      <?php if($project['end_date']): ?>
                        <span class="badge bg-light text-dark">
                          <i class="bi bi-calendar-check me-1"></i> Selesai: <?php echo date('d M Y', strtotime($project['end_date'])); ?>
                        </span>
                      <?php endif; ?>
                    </div>
                  <?php endif; ?>
                </div>
              </div>
              <div class="project-footer">
                <a href="sprints/list.php?project_id=<?php echo $project['id']; ?>" class="btn btn-sm btn-outline-primary">
                  <i class="bi bi-kanban me-1"></i> Lihat Sprint
                </a>
                <span class="text-muted small">
                  Dibuat: <?php echo date('d M Y', strtotime($project['created_at'])); ?>
                </span>
              </div>
            </div>
          </div>
        <?php endwhile; ?>
      <?php else: ?>
        <div class="col-12">
          <div class="text-center py-5">
            <div class="mb-3">
              <i class="bi bi-kanban" style="font-size: 3rem; color: #cbd5e1;"></i>
            </div>
            <h5 class="text-muted mb-3">Belum ada proyek</h5>
            <?php if($is_manager): ?>
              <p class="text-muted mb-4">Mulai dengan membuat proyek pertama Anda</p>
              <a href="projects/create.php" class="btn btn-primary">
                <i class="bi bi-plus-lg me-2"></i> Buat Proyek Pertama
              </a>
            <?php else: ?>
              <p class="text-muted">Anda belum memiliki akses ke proyek apapun. Hubungi manajer proyek Anda.</p>
            <?php endif; ?>
          </div>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    // Enable tooltips
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
      return new bootstrap.Tooltip(tooltipTriggerEl);
    });
  </script>
</body>
</html>