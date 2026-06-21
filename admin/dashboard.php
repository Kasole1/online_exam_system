<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'admin') {
    header('Location: ../auth/login.php');
    exit;
}

$host = 'localhost';
$dbname = 'exam_system_db';
$user = 'root';
$pass = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// Get statistics - FIXED with correct table names
$totalUsers = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$totalStudents = $pdo->query("SELECT COUNT(*) FROM users WHERE role='student'")->fetchColumn();
$totalLecturers = $pdo->query("SELECT COUNT(*) FROM users WHERE role='lecturer'")->fetchColumn();
$totalAdmins = $pdo->query("SELECT COUNT(*) FROM users WHERE role='admin'")->fetchColumn();
$totalExams = $pdo->query("SELECT COUNT(*) FROM exams")->fetchColumn();
$totalPublished = $pdo->query("SELECT COUNT(*) FROM exams WHERE status='published'")->fetchColumn();
$totalResults = $pdo->query("SELECT COUNT(*) FROM results")->fetchColumn();

// Recent users
$recentUsers = $pdo->query("SELECT * FROM users ORDER BY created_at DESC LIMIT 5")->fetchAll();

// Recent exams
$recentExams = $pdo->query("
    SELECT e.*, u.full_name as lecturer_name 
    FROM exams e 
    JOIN users u ON e.created_by = u.id 
    ORDER BY e.created_at DESC LIMIT 5
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - TPSC</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        * { font-family: 'Times New Roman', Times, serif; }
        body { background: #f0ece6; }
        
        .sidebar {
            min-height: 100vh;
            background: #1a2a3a;
            box-shadow: 4px 0 20px rgba(0,0,0,0.08);
        }
        .sidebar .brand { padding: 25px 20px; border-bottom: 1px solid rgba(255,255,255,0.06); }
        .sidebar .brand h5 { color: #e8d5b5; font-weight: 700; font-family: 'Inter', sans-serif; }
        .sidebar .brand small { color: rgba(232,213,181,0.5); font-size: 10px; letter-spacing: 1.5px; text-transform: uppercase; font-family: 'Inter', sans-serif; }
        .sidebar .nav-link {
            color: rgba(232,213,181,0.6);
            padding: 12px 20px;
            margin: 4px 12px;
            border-radius: 10px;
            transition: all 0.3s ease;
            font-weight: 500;
            font-size: 14px;
            font-family: 'Inter', sans-serif;
        }
        .sidebar .nav-link:hover { background: rgba(232,213,181,0.08); color: #e8d5b5; transform: translateX(4px); }
        .sidebar .nav-link.active { background: linear-gradient(135deg, #5b7c9e, #8aa9c9); color: #fff; box-shadow: 0 4px 15px rgba(91,124,158,0.3); }
        .sidebar .nav-link i { width: 24px; text-align: center; }
        .sidebar .footer-text { color: rgba(232,213,181,0.2); font-size: 10px; letter-spacing: 1px; font-family: 'Inter', sans-serif; }
        
        .main-content { padding: 30px; }
        .page-title { font-family: 'Inter', sans-serif; font-weight: 800; color: #1a2a3a; font-size: 28px; letter-spacing: -1px; }
        .page-title span { color: #8aa9c9; }
        .page-subtitle { color: #a8b5c0; font-weight: 400; font-size: 15px; font-family: 'Inter', sans-serif; }
        
        .stat-card {
            border: none;
            border-radius: 16px;
            padding: 20px 24px;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            border: 1px solid rgba(255,255,255,0.3);
        }
        .stat-card:hover { transform: translateY(-4px); box-shadow: 0 12px 30px rgba(0,0,0,0.06); }
        .stat-card .stat-number {
            font-size: 28px;
            font-weight: 800;
            margin: 0;
            font-family: 'Inter', sans-serif;
            color: #1a2a3a;
        }
        .stat-card .stat-label {
            font-size: 12px;
            font-weight: 600;
            margin: 0;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: rgba(26,42,58,0.6);
            font-family: 'Inter', sans-serif;
        }
        .stat-card .stat-icon {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            color: #1a2a3a;
            background: rgba(26,42,58,0.06);
        }
        .stat-cream { background: linear-gradient(135deg, #f5efe6, #faf5ed); border-left: 4px solid #d4af37; }
        .stat-blue { background: linear-gradient(135deg, #e8eef3, #f0f4f8); border-left: 4px solid #8aa9c9; }
        .stat-green { background: linear-gradient(135deg, #e8f0ec, #f0f5f0); border-left: 4px solid #7ca88a; }
        .stat-gold { background: linear-gradient(135deg, #f5ede3, #faf2e5); border-left: 4px solid #c9b85a; }
        .stat-purple { background: linear-gradient(135deg, #e8e0f0, #f0ecf5); border-left: 4px solid #8a7cc9; }
        
        .card-modern {
            border: none;
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(44,62,80,0.05);
            background: #ffffff;
            border: 1px solid rgba(232,213,181,0.15);
            padding: 20px 24px;
        }
        
        .badge-role { font-size: 11px; padding: 3px 12px; border-radius: 20px; font-weight: 600; font-family: 'Inter', sans-serif; }
        .badge-admin { background: #fdedec; color: #c0392b; }
        .badge-lecturer { background: #e8f0fe; color: #5b7c9e; }
        .badge-student { background: #eafaf1; color: #2d8f5c; }
        
        .btn-primary-custom {
            background: linear-gradient(135deg, #5b7c9e, #8aa9c9);
            border: none;
            padding: 10px 24px;
            border-radius: 12px;
            font-weight: 600;
            color: #fff;
            font-family: 'Inter', sans-serif;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
        }
        .btn-primary-custom:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(91,124,158,0.3); color: #fff; }
        
        .status-badge { font-size: 11px; padding: 3px 14px; border-radius: 20px; font-weight: 600; font-family: 'Inter', sans-serif; }
        .status-draft { background: #fef9e7; color: #c9b85a; }
        .status-published { background: #eafaf1; color: #2d8f5c; }
        .status-closed { background: #fdedec; color: #c0392b; }
        
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .animate-in { animation: fadeInUp 0.5s ease forwards; opacity: 0; }
        .delay-1 { animation-delay: 0.05s; }
        .delay-2 { animation-delay: 0.10s; }
        .delay-3 { animation-delay: 0.15s; }
        .delay-4 { animation-delay: 0.20s; }
        
        .table-custom { font-size: 14px; }
        .table-custom thead th { font-family: 'Inter', sans-serif; font-weight: 600; color: #4a5a6a; border-bottom: 2px solid #ede8e0; padding: 10px 12px; }
        .table-custom tbody td { padding: 10px 12px; vertical-align: middle; border-bottom: 1px solid #f0ece6; }
        .table-custom tbody tr:hover { background: #fcfaf8; }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-2 p-0 sidebar">
                <div class="brand text-center">
                    <h5><i class="fas fa-graduation-cap me-2"></i>TPSC</h5>
                    <small>Admin Panel</small>
                </div>
                <div class="py-3">
                    <a href="dashboard.php" class="nav-link active"><i class="fas fa-th-large me-3"></i>Dashboard</a>
                    <a href="manage_users.php" class="nav-link"><i class="fas fa-users me-3"></i>Manage Users</a>
                    <a href="manage_exams.php" class="nav-link"><i class="fas fa-file-alt me-3"></i>Manage Exams</a>
                    <a href="technical_support.php" class="nav-link"><i class="fas fa-headset me-3"></i>Technical Support</a>
                    <hr class="mx-3 my-3" style="border-color: rgba(232,213,181,0.08);">
                    <a href="../auth/logout.php" class="nav-link"><i class="fas fa-sign-out-alt me-3"></i>Logout</a>
                </div>
                <div class="text-center footer-text py-3">ICT - TPSC Tanga</div>
            </div>
            
            <!-- Main Content -->
            <div class="col-md-10 main-content">
                <!-- Header -->
                <div class="d-flex justify-content-between align-items-center mb-4 animate-in">
                    <div>
                        <h2 class="page-title">⚙️ <span>Admin Dashboard</span></h2>
                        <p class="page-subtitle">Welcome back, <?php echo htmlspecialchars($_SESSION['user_name']); ?>!</p>
                    </div>
                    <div>
                        <span class="badge bg-light text-dark px-4 py-2 rounded-pill border">
                            <i class="fas fa-calendar-alt me-2" style="color:#8aa9c9;"></i>
                            <?php echo date('l, d F Y'); ?>
                        </span>
                    </div>
                </div>
                
                <!-- Stats Cards -->
                <div class="row g-4 mb-4">
                    <div class="col-md-3 animate-in delay-1">
                        <div class="stat-card stat-cream">
                            <div class="d-flex justify-content-between align-items-start">
                                <div><p class="stat-label">Total Users</p><h2 class="stat-number"><?php echo $totalUsers; ?></h2></div>
                                <div class="stat-icon"><i class="fas fa-users"></i></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 animate-in delay-2">
                        <div class="stat-card stat-blue">
                            <div class="d-flex justify-content-between align-items-start">
                                <div><p class="stat-label">Students</p><h2 class="stat-number"><?php echo $totalStudents; ?></h2></div>
                                <div class="stat-icon"><i class="fas fa-user-graduate"></i></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 animate-in delay-3">
                        <div class="stat-card stat-green">
                            <div class="d-flex justify-content-between align-items-start">
                                <div><p class="stat-label">Lecturers</p><h2 class="stat-number"><?php echo $totalLecturers; ?></h2></div>
                                <div class="stat-icon"><i class="fas fa-chalkboard-teacher"></i></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 animate-in delay-4">
                        <div class="stat-card stat-gold">
                            <div class="d-flex justify-content-between align-items-start">
                                <div><p class="stat-label">Exams</p><h2 class="stat-number"><?php echo $totalExams; ?></h2></div>
                                <div class="stat-icon"><i class="fas fa-file-alt"></i></div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Quick Actions -->
                <div class="row g-4 mb-4">
                    <div class="col-md-3 animate-in delay-2">
                        <a href="manage_users.php" class="btn btn-primary-custom w-100 py-3">
                            <i class="fas fa-user-plus me-2"></i> Add User
                        </a>
                    </div>
                    <div class="col-md-3 animate-in delay-3">
                        <a href="manage_exams.php" class="btn btn-primary-custom w-100 py-3">
                            <i class="fas fa-file-alt me-2"></i> Manage Exams
                        </a>
                    </div>
                    <div class="col-md-3 animate-in delay-4">
                        <a href="technical_support.php" class="btn btn-primary-custom w-100 py-3">
                            <i class="fas fa-headset me-2"></i> Technical Support
                        </a>
                    </div>
                    <div class="col-md-3 animate-in delay-4">
                        <a href="#" class="btn btn-primary-custom w-100 py-3">
                            <i class="fas fa-chart-bar me-2"></i> Reports
                        </a>
                    </div>
                </div>
                
                <!-- Recent Users -->
                <div class="card-modern animate-in delay-2 mb-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="mb-0" style="font-family:'Inter',sans-serif;font-weight:700;color:#1a2a3a;">
                            <i class="fas fa-users me-2" style="color:#8aa9c9;"></i>
                            Recent Users
                        </h5>
                        <a href="manage_users.php" class="btn btn-sm btn-outline-secondary">View All</a>
                    </div>
                    <?php if(count($recentUsers) > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-custom">
                            <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Joined</th></tr></thead>
                            <tbody>
                                <?php foreach($recentUsers as $u): ?>
                                    <tr>
                                        <td><strong><?php echo htmlspecialchars($u['full_name']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($u['email']); ?></td>
                                        <td><span class="badge-role badge-<?php echo $u['role']; ?>"><?php echo ucfirst($u['role']); ?></span></td>
                                        <td><?php echo date('d/m/Y', strtotime($u['created_at'])); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php else: ?>
                    <div class="empty-state"><p class="text-muted">No users found.</p></div>
                    <?php endif; ?>
                </div>
                
                <!-- Recent Exams -->
                <div class="card-modern animate-in delay-3">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="mb-0" style="font-family:'Inter',sans-serif;font-weight:700;color:#1a2a3a;">
                            <i class="fas fa-file-alt me-2" style="color:#8aa9c9;"></i>
                            Recent Exams
                        </h5>
                        <a href="manage_exams.php" class="btn btn-sm btn-outline-secondary">View All</a>
                    </div>
                    <?php if(count($recentExams) > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-custom">
                            <thead><tr><th>Code</th><th>Title</th><th>Lecturer</th><th>Status</th></tr></thead>
                            <tbody>
                                <?php foreach($recentExams as $e): ?>
                                    <tr>
                                        <td><strong><?php echo htmlspecialchars($e['exam_code']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($e['title']); ?></td>
                                        <td><?php echo htmlspecialchars($e['lecturer_name']); ?></td>
                                        <td><span class="status-badge status-<?php echo $e['status'] ?? 'draft'; ?>"><?php echo ucfirst($e['status'] ?? 'Draft'); ?></span></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php else: ?>
                    <div class="empty-state"><p class="text-muted">No exams found.</p></div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
