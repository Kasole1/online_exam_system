<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'student') {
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

$student_id = $_SESSION['user_id'];

// Get all results
$results = $pdo->prepare("
    SELECT r.*, e.title, e.exam_code, e.subject_name, e.subject_code,
           u.full_name as lecturer_name
    FROM results r
    JOIN exams e ON r.exam_id = e.id
    JOIN users u ON e.created_by = u.id
    WHERE r.student_id = ?
    ORDER BY r.time_submitted DESC
");
$results->execute([$student_id]);
$results = $results->fetchAll();

// Calculate stats
$total = count($results);
$passed = 0;
$failed = 0;
$total_score = 0;
foreach ($results as $r) {
    if ($r['status'] == 'passed') $passed++;
    else $failed++;
    $total_score += $r['score'];
}
$avg_score = $total > 0 ? round($total_score / $total, 1) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Results - TPSC</title>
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
        
        .result-item {
            border-left: 4px solid #8aa9c9;
            background: #fff;
            border-radius: 12px;
            padding: 14px 18px;
            margin-bottom: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.02);
            border: 1px solid #ede8e0;
            transition: all 0.3s ease;
        }
        .result-item:hover { border-color: #8aa9c9; box-shadow: 0 4px 20px rgba(138,169,201,0.08); transform: translateX(4px); }
        
        .btn-view-exam {
            background: linear-gradient(135deg, #5b7c9e, #8aa9c9);
            border: none;
            padding: 4px 12px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 600;
            color: #fff;
            transition: all 0.3s ease;
            font-family: 'Inter', sans-serif;
            text-decoration: none;
            display: inline-block;
        }
        .btn-view-exam:hover { transform: scale(1.05); color: #fff; }
        
        .status-badge { font-size: 11px; padding: 3px 14px; border-radius: 20px; font-weight: 600; font-family: 'Inter', sans-serif; }
        .status-passed { background: #eafaf1; color: #2d8f5c; }
        .status-failed { background: #fdedec; color: #c0392b; }
        
        .empty-state { text-align: center; padding: 40px 20px; }
        .empty-state i { font-size: 50px; color: #ede8e0; margin-bottom: 15px; }
        .empty-state h5 { color: #4a5a6a; font-weight: 600; font-family: 'Inter', sans-serif; }
        .empty-state p { color: #a8b5c0; font-size: 14px; }
        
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
                    <small>Student Panel</small>
                </div>
                <div class="py-3">
                    <a href="dashboard.php" class="nav-link"><i class="fas fa-th-large me-3"></i>Dashboard</a>
                    <a href="my_exams.php" class="nav-link"><i class="fas fa-file-alt me-3"></i>My Exams</a>
                    <a href="my_results.php" class="nav-link active"><i class="fas fa-chart-bar me-3"></i>Results</a>
                    <hr class="mx-3 my-3" style="border-color: rgba(232,213,181,0.08);">
                    <a href="../auth/logout.php" class="nav-link"><i class="fas fa-sign-out-alt me-3"></i>Logout</a>
                </div>
                <div class="text-center footer-text py-3">ICT - TPSC Tanga</div>
            </div>
            
            <div class="col-md-10 main-content">
                <div class="d-flex justify-content-between align-items-center mb-4 animate-in">
                    <div>
                        <h2 class="page-title">📊 <span>My Results</span></h2>
                        <p class="page-subtitle">View all your exam results and performance</p>
                    </div>
                    <div>
                        <span class="badge bg-light text-dark px-4 py-2 rounded-pill border">
                            <i class="fas fa-chart-bar me-2" style="color:#8aa9c9;"></i>
                            <?php echo $total; ?> Results
                        </span>
                    </div>
                </div>
                
                <!-- Stats -->
                <div class="row g-4 mb-4">
                    <div class="col-md-3 animate-in delay-1">
                        <div class="stat-card stat-cream">
                            <div class="d-flex justify-content-between align-items-start">
                                <div><p class="stat-label">Total Exams</p><h2 class="stat-number"><?php echo $total; ?></h2></div>
                                <div class="stat-icon"><i class="fas fa-file-alt"></i></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 animate-in delay-2">
                        <div class="stat-card stat-green">
                            <div class="d-flex justify-content-between align-items-start">
                                <div><p class="stat-label">Passed</p><h2 class="stat-number"><?php echo $passed; ?></h2></div>
                                <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 animate-in delay-3">
                        <div class="stat-card stat-gold">
                            <div class="d-flex justify-content-between align-items-start">
                                <div><p class="stat-label">Failed</p><h2 class="stat-number"><?php echo $failed; ?></h2></div>
                                <div class="stat-icon"><i class="fas fa-times-circle"></i></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 animate-in delay-3">
                        <div class="stat-card stat-blue">
                            <div class="d-flex justify-content-between align-items-start">
                                <div><p class="stat-label">Average Score</p><h2 class="stat-number"><?php echo $avg_score; ?>%</h2></div>
                                <div class="stat-icon"><i class="fas fa-percentage"></i></div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Results List -->
                <div class="card-modern animate-in delay-2">
                    <h5 class="mb-3" style="font-family:'Inter',sans-serif;font-weight:700;color:#1a2a3a;">
                        <i class="fas fa-list me-2" style="color:#8aa9c9;"></i>
                        All Results
                    </h5>
                    <?php if(count($results) > 0): ?>
                        <?php foreach($results as $r): ?>
                            <div class="result-item" style="border-left-color:<?php echo $r['status'] == 'passed' ? '#2d8f5c' : '#c0392b'; ?>;">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <div class="d-flex align-items-center gap-3 flex-wrap">
                                            <span class="exam-code" style="font-weight:700;color:#8aa9c9;font-size:13px;font-family:'Inter',sans-serif;">
                                                <?php echo htmlspecialchars($r['exam_code']); ?>
                                            </span>
                                            <span class="exam-title" style="font-weight:600;color:#1a2a3a;font-size:15px;">
                                                <?php echo htmlspecialchars($r['title']); ?>
                                            </span>
                                        </div>
                                        <div class="exam-details mt-1" style="font-size:13px;color:#a8b5c0;">
                                            <i class="fas fa-user me-1"></i>
                                            <?php echo htmlspecialchars($r['lecturer_name']); ?>
                                            <span class="mx-2">|</span>
                                            <i class="fas fa-book me-1"></i>
                                            <?php echo htmlspecialchars($r['subject_name']); ?> (<?php echo htmlspecialchars($r['subject_code']); ?>)
                                            <span class="mx-2">|</span>
                                            <i class="fas fa-check-circle me-1"></i>
                                            <?php echo $r['correct_answers']; ?> correct
                                            <span class="mx-2">|</span>
                                            <i class="fas fa-times-circle me-1"></i>
                                            <?php echo $r['wrong_answers']; ?> wrong
                                            <span class="mx-2">|</span>
                                            <i class="fas fa-forward me-1"></i>
                                            <?php echo $r['skipped']; ?> skipped
                                        </div>
                                    </div>
                                    <div class="text-end">
                                        <div style="font-family:'Inter',sans-serif;font-weight:800;font-size:20px;color:<?php echo $r['status'] == 'passed' ? '#2d8f5c' : '#c0392b'; ?>;">
                                            <?php echo $r['score']; ?>%
                                        </div>
                                        <span class="status-badge status-<?php echo $r['status']; ?>">
                                            <?php echo ucfirst($r['status']); ?>
                                        </span>
                                        <a href="exam_results.php?exam_id=<?php echo $r['exam_id']; ?>" class="btn-view-exam ms-2">
                                            <i class="fas fa-eye me-1"></i> View
                                        </a>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-chart-bar"></i>
                            <h5>No Results Yet</h5>
                            <p>You haven't completed any exams. Results will appear here once you take an exam.</p>
                            <a href="dashboard.php" class="btn btn-primary-custom mt-3">
                                <i class="fas fa-arrow-right me-2"></i> View Available Exams
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
