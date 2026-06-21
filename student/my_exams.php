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

// Get all exams the student has taken
$exams = $pdo->prepare("
    SELECT e.*, r.score, r.status, r.correct_answers, r.wrong_answers, r.skipped, r.time_submitted,
           u.full_name as lecturer_name
    FROM results r
    JOIN exams e ON r.exam_id = e.id
    JOIN users u ON e.created_by = u.id
    WHERE r.student_id = ?
    ORDER BY r.time_submitted DESC
");
$exams->execute([$student_id]);
$exams = $exams->fetchAll();

// Get upcoming exams
$upcoming = $pdo->prepare("
    SELECT e.*, u.full_name as lecturer_name 
    FROM exams e 
    JOIN users u ON e.created_by = u.id 
    WHERE e.status = 'published' 
    AND e.exam_date > CURDATE()
    ORDER BY e.exam_date ASC
");
$upcoming->execute();
$upcoming = $upcoming->fetchAll();

// Get ongoing exams
$ongoing = $pdo->prepare("
    SELECT e.*, u.full_name as lecturer_name 
    FROM exams e 
    JOIN users u ON e.created_by = u.id 
    WHERE e.status = 'published' 
    AND e.exam_date = CURDATE()
    ORDER BY e.start_time ASC
");
$ongoing->execute();
$ongoing = $ongoing->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Exams - TPSC</title>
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
        
        .exam-card {
            border-left: 4px solid #8aa9c9;
            background: #fff;
            border-radius: 12px;
            padding: 14px 18px;
            margin-bottom: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.02);
            border: 1px solid #ede8e0;
            transition: all 0.3s ease;
        }
        .exam-card:hover { border-color: #8aa9c9; box-shadow: 0 4px 20px rgba(138,169,201,0.08); transform: translateX(4px); }
        .exam-card .exam-code { font-weight: 700; color: #8aa9c9; font-size: 13px; font-family: 'Inter', sans-serif; }
        .exam-card .exam-title { font-weight: 600; color: #1a2a3a; font-size: 15px; }
        .exam-card .exam-details { font-size: 13px; color: #a8b5c0; }
        .exam-card .status-badge { font-size: 11px; padding: 3px 14px; border-radius: 20px; font-weight: 600; font-family: 'Inter', sans-serif; }
        
        .status-upcoming { background: #e8f0fe; color: #5b7c9e; }
        .status-ongoing { background: #eafaf1; color: #2d8f5c; }
        .status-completed { background: #f8f5f0; color: #a8b5c0; }
        .status-passed { background: #eafaf1; color: #2d8f5c; }
        .status-failed { background: #fdedec; color: #c0392b; }
        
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
                    <a href="my_exams.php" class="nav-link active"><i class="fas fa-file-alt me-3"></i>My Exams</a>
                    <a href="my_results.php" class="nav-link"><i class="fas fa-chart-bar me-3"></i>Results</a>
                    <hr class="mx-3 my-3" style="border-color: rgba(232,213,181,0.08);">
                    <a href="../auth/logout.php" class="nav-link"><i class="fas fa-sign-out-alt me-3"></i>Logout</a>
                </div>
                <div class="text-center footer-text py-3">ICT - TPSC Tanga</div>
            </div>
            
            <div class="col-md-10 main-content">
                <div class="d-flex justify-content-between align-items-center mb-4 animate-in">
                    <div>
                        <h2 class="page-title">📋 <span>My Exams</span></h2>
                        <p class="page-subtitle">View all your exams and their status</p>
                    </div>
                    <div>
                        <span class="badge bg-light text-dark px-4 py-2 rounded-pill border">
                            <i class="fas fa-file-alt me-2" style="color:#8aa9c9;"></i>
                            <?php echo count($exams); ?> Exams Taken
                        </span>
                    </div>
                </div>
                
                <!-- Ongoing Exams -->
                <?php if(count($ongoing) > 0): ?>
                <div class="card-modern animate-in delay-1 mb-4">
                    <h5 class="mb-3" style="font-family:'Inter',sans-serif;font-weight:700;color:#1a2a3a;">
                        <i class="fas fa-play-circle me-2" style="color:#2d8f5c;"></i>
                        Ongoing Exams
                    </h5>
                    <?php foreach($ongoing as $exam): ?>
                        <div class="exam-card" style="border-left-color:#2d8f5c;">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <div class="d-flex align-items-center gap-3 flex-wrap">
                                        <span class="exam-code"><?php echo htmlspecialchars($exam['exam_code']); ?></span>
                                        <span class="exam-title"><?php echo htmlspecialchars($exam['title']); ?></span>
                                    </div>
                                    <div class="exam-details mt-1">
                                        <i class="fas fa-user me-1"></i>
                                        <?php echo htmlspecialchars($exam['lecturer_name']); ?>
                                        <span class="mx-2">|</span>
                                        <i class="far fa-calendar-alt me-1"></i>
                                        <?php echo date('d/m/Y', strtotime($exam['exam_date'])); ?>
                                        <span class="mx-2">|</span>
                                        <i class="fas fa-clock me-1"></i>
                                        <?php echo $exam['start_time']; ?>
                                    </div>
                                </div>
                                <div>
                                    <span class="status-badge status-ongoing">
                                        <i class="fas fa-play me-1"></i> Ongoing
                                    </span>
                                    <a href="take_exam.php?exam_id=<?php echo $exam['id']; ?>" class="btn-view-exam ms-2" style="background:linear-gradient(135deg,#2d8f5c,#3daf7c);">
                                        <i class="fas fa-arrow-right me-1"></i> Start
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
                
                <!-- Upcoming Exams -->
                <?php if(count($upcoming) > 0): ?>
                <div class="card-modern animate-in delay-2 mb-4">
                    <h5 class="mb-3" style="font-family:'Inter',sans-serif;font-weight:700;color:#1a2a3a;">
                        <i class="fas fa-clock me-2" style="color:#8aa9c9;"></i>
                        Upcoming Exams
                    </h5>
                    <?php foreach($upcoming as $exam): ?>
                        <div class="exam-card">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <div class="d-flex align-items-center gap-3 flex-wrap">
                                        <span class="exam-code"><?php echo htmlspecialchars($exam['exam_code']); ?></span>
                                        <span class="exam-title"><?php echo htmlspecialchars($exam['title']); ?></span>
                                    </div>
                                    <div class="exam-details mt-1">
                                        <i class="fas fa-user me-1"></i>
                                        <?php echo htmlspecialchars($exam['lecturer_name']); ?>
                                        <span class="mx-2">|</span>
                                        <i class="far fa-calendar-alt me-1"></i>
                                        <?php echo date('d/m/Y', strtotime($exam['exam_date'])); ?>
                                        <span class="mx-2">|</span>
                                        <i class="fas fa-clock me-1"></i>
                                        <?php echo $exam['start_time']; ?>
                                    </div>
                                </div>
                                <div>
                                    <span class="status-badge status-upcoming">
                                        <i class="fas fa-clock me-1"></i> Upcoming
                                    </span>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
                
                <!-- Completed Exams -->
                <div class="card-modern animate-in delay-3">
                    <h5 class="mb-3" style="font-family:'Inter',sans-serif;font-weight:700;color:#1a2a3a;">
                        <i class="fas fa-check-circle me-2" style="color:#2d8f5c;"></i>
                        Completed Exams
                    </h5>
                    <?php if(count($exams) > 0): ?>
                        <?php foreach($exams as $exam): ?>
                            <div class="exam-card" style="border-left-color:<?php echo $exam['status'] == 'passed' ? '#2d8f5c' : '#c0392b'; ?>;">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <div class="d-flex align-items-center gap-3 flex-wrap">
                                            <span class="exam-code"><?php echo htmlspecialchars($exam['exam_code']); ?></span>
                                            <span class="exam-title"><?php echo htmlspecialchars($exam['title']); ?></span>
                                        </div>
                                        <div class="exam-details mt-1">
                                            <i class="fas fa-user me-1"></i>
                                            <?php echo htmlspecialchars($exam['lecturer_name']); ?>
                                            <span class="mx-2">|</span>
                                            <i class="far fa-calendar-alt me-1"></i>
                                            <?php echo date('d/m/Y', strtotime($exam['exam_date'])); ?>
                                            <span class="mx-2">|</span>
                                            <i class="fas fa-check-circle me-1"></i>
                                            <?php echo $exam['correct_answers']; ?> correct
                                            <span class="mx-2">|</span>
                                            <i class="fas fa-times-circle me-1"></i>
                                            <?php echo $exam['wrong_answers']; ?> wrong
                                        </div>
                                    </div>
                                    <div class="text-end">
                                        <div style="font-family:'Inter',sans-serif;font-weight:800;font-size:18px;color:<?php echo $exam['status'] == 'passed' ? '#2d8f5c' : '#c0392b'; ?>;">
                                            <?php echo $exam['score']; ?>%
                                        </div>
                                        <span class="status-badge status-<?php echo $exam['status']; ?>">
                                            <?php echo ucfirst($exam['status']); ?>
                                        </span>
                                        <a href="exam_results.php?exam_id=<?php echo $exam['id']; ?>" class="btn-view-exam ms-2">
                                            <i class="fas fa-eye me-1"></i> View
                                        </a>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-file-alt"></i>
                            <h5>No Exams Completed</h5>
                            <p>You haven't completed any exams yet.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
