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

// Get statistics
$totalUsers = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$totalStudents = $pdo->query("SELECT COUNT(*) FROM users WHERE role='student'")->fetchColumn();
$totalLecturers = $pdo->query("SELECT COUNT(*) FROM users WHERE role='lecturer'")->fetchColumn();
$totalExams = $pdo->query("SELECT COUNT(*) FROM exams")->fetchColumn();
$totalPublished = $pdo->query("SELECT COUNT(*) FROM exams WHERE status='published'")->fetchColumn();
$totalResults = $pdo->query("SELECT COUNT(*) FROM results")->fetchColumn();
$totalQuestions = $pdo->query("SELECT COUNT(*) FROM question_bank")->fetchColumn();
$totalTopics = $pdo->query("SELECT COUNT(*) FROM topics")->fetchColumn();

// Get monthly exam data
$monthly_exams = $pdo->query("
    SELECT DATE_FORMAT(created_at, '%Y-%m') as month, COUNT(*) as count 
    FROM exams 
    GROUP BY DATE_FORMAT(created_at, '%Y-%m') 
    ORDER BY month DESC LIMIT 6
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - TPSC</title>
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
        
        .card-modern {
            border: none;
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(44,62,80,0.05);
            background: #ffffff;
            border: 1px solid rgba(232,213,181,0.15);
            padding: 20px 24px;
        }
        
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
        
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .animate-in { animation: fadeInUp 0.5s ease forwards; opacity: 0; }
        .delay-1 { animation-delay: 0.05s; }
        .delay-2 { animation-delay: 0.10s; }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-2 p-0 sidebar">
                <div class="brand text-center">
                    <h5><i class="fas fa-graduation-cap me-2"></i>TPSC</h5>
                    <small>Admin Panel</small>
                </div>
                <div class="py-3">
                    <a href="dashboard.php" class="nav-link"><i class="fas fa-th-large me-3"></i>Dashboard</a>
                    <a href="manage_users.php" class="nav-link"><i class="fas fa-users me-3"></i>Manage Users</a>
                    <a href="manage_exams.php" class="nav-link"><i class="fas fa-file-alt me-3"></i>Manage Exams</a>
                    <a href="technical_support.php" class="nav-link"><i class="fas fa-headset me-3"></i>Technical Support</a>
                    <a href="reports.php" class="nav-link active"><i class="fas fa-chart-bar me-3"></i>Reports</a>
                    <hr class="mx-3 my-3" style="border-color: rgba(232,213,181,0.08);">
                    <a href="../auth/logout.php" class="nav-link"><i class="fas fa-sign-out-alt me-3"></i>Logout</a>
                </div>
                <div class="text-center footer-text py-3">ICT - TPSC Tanga</div>
            </div>
            
            <div class="col-md-10 main-content">
                <div class="d-flex justify-content-between align-items-center mb-4 animate-in">
                    <div>
                        <h2 class="page-title">📊 <span>Reports</span></h2>
                        <p class="page-subtitle">System overview and analytics</p>
                    </div>
                    <div>
                        <span class="badge bg-light text-dark px-4 py-2 rounded-pill border">
                            <i class="fas fa-chart-bar me-2" style="color:#8aa9c9;"></i>
                            System Analytics
                        </span>
                    </div>
                </div>
                
                <!-- Stats -->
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
                
                <!-- More Stats -->
                <div class="row g-4 mb-4">
                    <div class="col-md-4 animate-in delay-2">
                        <div class="stat-card stat-purple">
                            <div class="d-flex justify-content-between align-items-start">
                                <div><p class="stat-label">Published Exams</p><h2 class="stat-number"><?php echo $totalPublished; ?></h2></div>
                                <div class="stat-icon"><i class="fas fa-globe"></i></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 animate-in delay-3">
                        <div class="stat-card stat-green">
                            <div class="d-flex justify-content-between align-items-start">
                                <div><p class="stat-label">Results Submitted</p><h2 class="stat-number"><?php echo $totalResults; ?></h2></div>
                                <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 animate-in delay-4">
                        <div class="stat-card stat-cream">
                            <div class="d-flex justify-content-between align-items-start">
                                <div><p class="stat-label">Questions Bank</p><h2 class="stat-number"><?php echo $totalQuestions; ?></h2></div>
                                <div class="stat-icon"><i class="fas fa-database"></i></div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Monthly Exam Trend -->
                <div class="card-modern animate-in delay-3">
                    <h5 class="mb-3" style="font-family:'Inter',sans-serif;font-weight:700;color:#1a2a3a;">
                        <i class="fas fa-chart-line me-2" style="color:#8aa9c9;"></i>
                        Monthly Exam Trend
                    </h5>
                    <?php if(count($monthly_exams) > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-custom">
                                <thead>
                                    <tr>
                                        <th>Month</th>
                                        <th>Exams Created</th>
                                        <th>Trend</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $max_count = max(array_column($monthly_exams, 'count'));
                                    foreach($monthly_exams as $m): 
                                        $width = $max_count > 0 ? ($m['count'] / $max_count) * 100 : 0;
                                    ?>
                                        <tr>
                                            <td><strong><?php echo date('F Y', strtotime($m['month'] . '-01')); ?></strong></td>
                                            <td><?php echo $m['count']; ?></td>
                                            <td>
                                                <div class="progress" style="height:20px;border-radius:10px;">
                                                    <div class="progress-bar bg-primary" style="width:<?php echo $width; ?>%;border-radius:10px;">
                                                        <?php echo $m['count']; ?>
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="empty-state text-center py-4">
                            <p class="text-muted">No exam data available yet.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
