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

$message = '';
$messageType = '';

// Handle delete exam
if (isset($_GET['delete']) && isset($_GET['id'])) {
    $exam_id = (int)$_GET['id'];
    try {
        $pdo->prepare("DELETE FROM exam_questions WHERE exam_id = ?")->execute([$exam_id]);
        $pdo->prepare("DELETE FROM exam_sections WHERE exam_id = ?")->execute([$exam_id]);
        $pdo->prepare("DELETE FROM exams WHERE id = ?")->execute([$exam_id]);
        $message = "✅ Exam deleted successfully!";
        $messageType = 'success';
    } catch(PDOException $e) {
        $message = '❌ Error: ' . $e->getMessage();
        $messageType = 'danger';
    }
}

// Handle toggle status
if (isset($_GET['toggle']) && isset($_GET['id'])) {
    $exam_id = (int)$_GET['id'];
    $status = $_GET['toggle'];
    try {
        $pdo->prepare("UPDATE exams SET status = ? WHERE id = ?")->execute([$status, $exam_id]);
        $message = "✅ Exam status updated to " . ucfirst($status);
        $messageType = 'success';
    } catch(PDOException $e) {
        $message = '❌ Error: ' . $e->getMessage();
        $messageType = 'danger';
    }
}

// Get all exams
$exams = $pdo->query("
    SELECT e.*, u.full_name as lecturer_name 
    FROM exams e 
    JOIN users u ON e.created_by = u.id 
    ORDER BY e.created_at DESC
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Exams - TPSC</title>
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
        
        .btn-primary-custom {
            background: linear-gradient(135deg, #5b7c9e, #8aa9c9);
            border: none;
            padding: 10px 24px;
            border-radius: 12px;
            font-weight: 600;
            color: #fff;
            font-family: 'Inter', sans-serif;
            transition: all 0.3s ease;
        }
        .btn-primary-custom:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(91,124,158,0.3); color: #fff; }
        .btn-danger-custom {
            background: linear-gradient(135deg, #c0392b, #e74c3c);
            border: none;
            padding: 4px 12px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 600;
            color: #fff;
            transition: all 0.3s ease;
            font-family: 'Inter', sans-serif;
        }
        .btn-danger-custom:hover { transform: scale(1.05); color: #fff; }
        
        .btn-sm-custom {
            padding: 4px 12px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 600;
            border: none;
            font-family: 'Inter', sans-serif;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
        }
        .btn-sm-custom:hover { transform: scale(1.05); color: #fff; }
        .btn-publish { background: linear-gradient(135deg, #2980b9, #3498db); color: #fff; }
        .btn-draft { background: linear-gradient(135deg, #f39c12, #e67e22); color: #fff; }
        .btn-close-exam { background: linear-gradient(135deg, #c0392b, #e74c3c); color: #fff; }
        
        .status-badge { font-size: 11px; padding: 3px 14px; border-radius: 20px; font-weight: 600; font-family: 'Inter', sans-serif; }
        .status-draft { background: #fef9e7; color: #c9b85a; }
        .status-published { background: #eafaf1; color: #2d8f5c; }
        .status-closed { background: #fdedec; color: #c0392b; }
        
        .table-custom { font-size: 14px; }
        .table-custom thead th { font-family: 'Inter', sans-serif; font-weight: 600; color: #4a5a6a; border-bottom: 2px solid #ede8e0; padding: 10px 12px; }
        .table-custom tbody td { padding: 10px 12px; vertical-align: middle; border-bottom: 1px solid #f0ece6; }
        .table-custom tbody tr:hover { background: #fcfaf8; }
        
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .animate-in { animation: fadeInUp 0.5s ease forwards; opacity: 0; }
        .delay-1 { animation-delay: 0.05s; }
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
                    <a href="manage_exams.php" class="nav-link active"><i class="fas fa-file-alt me-3"></i>Manage Exams</a>
                    <a href="technical_support.php" class="nav-link"><i class="fas fa-headset me-3"></i>Technical Support</a>
                    <hr class="mx-3 my-3" style="border-color: rgba(232,213,181,0.08);">
                    <a href="../auth/logout.php" class="nav-link"><i class="fas fa-sign-out-alt me-3"></i>Logout</a>
                </div>
                <div class="text-center footer-text py-3">ICT - TPSC Tanga</div>
            </div>
            
            <div class="col-md-10 main-content">
                <div class="d-flex justify-content-between align-items-center mb-4 animate-in">
                    <div>
                        <h2 class="page-title">📋 <span>Manage Exams</span></h2>
                        <p class="page-subtitle">View, publish, and manage all exams in the system</p>
                    </div>
                    <div>
                        <span class="badge bg-light text-dark px-4 py-2 rounded-pill border">
                            <i class="fas fa-file-alt me-2" style="color:#8aa9c9;"></i>
                            <?php echo count($exams); ?> Exams
                        </span>
                    </div>
                </div>
                
                <?php if ($message): ?>
                <div class="alert alert-<?php echo $messageType == 'success' ? 'success' : 'danger'; ?> alert-dismissible fade show animate-in" role="alert">
                    <i class="fas fa-<?php echo $messageType == 'success' ? 'check-circle' : 'exclamation-circle'; ?> me-2"></i>
                    <?php echo $message; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>
                
                <div class="card-modern animate-in delay-1">
                    <?php if(count($exams) > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-custom">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Code</th>
                                    <th>Title</th>
                                    <th>Lecturer</th>
                                    <th>Questions</th>
                                    <th>Date</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $count = 1; foreach($exams as $e): ?>
                                    <tr>
                                        <td><?php echo $count++; ?></td>
                                        <td><strong><?php echo htmlspecialchars($e['exam_code']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($e['title']); ?></td>
                                        <td><?php echo htmlspecialchars($e['lecturer_name']); ?></td>
                                        <td><?php echo $e['total_questions']; ?></td>
                                        <td><?php echo date('d/m/Y', strtotime($e['exam_date'])); ?></td>
                                        <td>
                                            <span class="status-badge status-<?php echo $e['status'] ?? 'draft'; ?>">
                                                <?php echo ucfirst($e['status'] ?? 'Draft'); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="d-flex gap-1 flex-wrap">
                                                <?php if($e['status'] == 'draft'): ?>
                                                    <a href="?toggle=published&id=<?php echo $e['id']; ?>" class="btn-sm-custom btn-publish" onclick="return confirm('Publish this exam?')">
                                                        <i class="fas fa-globe me-1"></i> Publish
                                                    </a>
                                                <?php elseif($e['status'] == 'published'): ?>
                                                    <a href="?toggle=closed&id=<?php echo $e['id']; ?>" class="btn-sm-custom btn-close-exam" onclick="return confirm('Close this exam?')">
                                                        <i class="fas fa-lock me-1"></i> Close
                                                    </a>
                                                    <a href="?toggle=draft&id=<?php echo $e['id']; ?>" class="btn-sm-custom btn-draft" onclick="return confirm('Revert to draft?')">
                                                        <i class="fas fa-undo me-1"></i> Draft
                                                    </a>
                                                <?php elseif($e['status'] == 'closed'): ?>
                                                    <a href="?toggle=published&id=<?php echo $e['id']; ?>" class="btn-sm-custom btn-publish" onclick="return confirm('Re-open this exam?')">
                                                        <i class="fas fa-globe me-1"></i> Re-open
                                                    </a>
                                                <?php endif; ?>
                                                <a href="?delete=1&id=<?php echo $e['id']; ?>" class="btn-sm-custom btn-danger-custom" onclick="return confirm('Delete this exam permanently?')">
                                                    <i class="fas fa-trash me-1"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php else: ?>
                    <div class="empty-state text-center py-5">
                        <i class="fas fa-file-alt fa-3x text-muted mb-3"></i>
                        <h5>No Exams Found</h5>
                        <p class="text-muted">Exams will appear here once lecturers create them.</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
