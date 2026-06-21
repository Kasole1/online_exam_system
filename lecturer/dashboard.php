<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'lecturer') {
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

$lecturer_id = $_SESSION['user_id'];

// Get statistics
$stmt = $pdo->prepare("SELECT COUNT(*) FROM question_bank WHERE created_by = ?");
$stmt->execute([$lecturer_id]);
$totalQuestions = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM topics WHERE created_by = ? OR created_by IS NULL");
$stmt->execute([$lecturer_id]);
$totalTopics = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM exams WHERE created_by = ?");
$stmt->execute([$lecturer_id]);
$totalExams = $stmt->fetchColumn();

// Get questions by type
$stmt = $pdo->prepare("SELECT question_type, COUNT(*) as count FROM question_bank WHERE created_by = ? GROUP BY question_type");
$stmt->execute([$lecturer_id]);
$typeCounts = $stmt->fetchAll();
$typeData = [];
foreach ($typeCounts as $tc) {
    $typeData[$tc['question_type']] = $tc['count'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lecturer Dashboard - TPSC</title>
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
        .page-subtitle { color: #6a7a8a; font-weight: 400; font-size: 15px; font-family: 'Inter', sans-serif; }
        
        .stat-card {
            border: none;
            border-radius: 16px;
            padding: 22px 25px;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            position: relative;
            overflow: hidden;
        }
        .stat-card::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 100%;
            height: 100%;
            background: rgba(255,255,255,0.06);
            border-radius: 50%;
            transition: all 0.6s ease;
        }
        .stat-card:hover { transform: translateY(-6px); box-shadow: 0 16px 40px rgba(0,0,0,0.1); }
        .stat-card:hover::before { transform: scale(1.5); }
        .stat-card .stat-number {
            font-size: 30px;
            font-weight: 700;
            margin: 0;
            line-height: 1.1;
            color: #1a2a3a;
            font-family: 'Inter', sans-serif;
        }
        .stat-card .stat-label {
            font-size: 13px;
            font-weight: 600;
            margin: 0;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #1a2a3a;
            font-family: 'Inter', sans-serif;
        }
        .stat-card .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            background: rgba(26, 42, 58, 0.08);
            color: #1a2a3a;
        }
        
        .stat-purple { background: linear-gradient(135deg, #c8d6e5, #dfe6e9); }
        .stat-blue { background: linear-gradient(135deg, #d4e6f1, #ebf5fb); }
        .stat-green { background: linear-gradient(135deg, #d5f5e3, #eafaf1); }
        .stat-gold { background: linear-gradient(135deg, #fdebd0, #fef9e7); }
        
        .welcome-banner {
            background: linear-gradient(135deg, #5b7c9e, #8aa9c9);
            border-radius: 16px;
            padding: 28px 32px;
            color: #fff;
            position: relative;
            overflow: hidden;
        }
        .welcome-banner::after { content: '📚'; position: absolute; right: 30px; top: 50%; transform: translateY(-50%); font-size: 70px; opacity: 0.12; }
        .welcome-banner h3 { font-weight: 700; color: #fff; font-family: 'Inter', sans-serif; }
        .welcome-banner p { opacity: 0.85; font-weight: 300; color: #fff; font-family: 'Inter', sans-serif; }
        
        .quick-action {
            border: none;
            border-radius: 14px;
            padding: 18px;
            transition: all 0.3s ease;
            background: #fff;
            box-shadow: 0 4px 15px rgba(0,0,0,0.04);
            border: 1px solid #ede8e0;
        }
        .quick-action:hover { transform: translateY(-4px); box-shadow: 0 12px 30px rgba(0,0,0,0.07); border-color: #8aa9c9; }
        .quick-action .icon-circle {
            width: 46px;
            height: 46px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            color: #fff;
            margin-bottom: 10px;
        }
        .quick-action .icon-purple { background: linear-gradient(135deg, #5b7c9e, #8aa9c9); }
        .quick-action .icon-blue { background: linear-gradient(135deg, #5b8a9e, #8ac9c9); }
        .quick-action .icon-green { background: linear-gradient(135deg, #5b9e7c, #8ac9a8); }
        .quick-action .icon-gold { background: linear-gradient(135deg, #b5a87c, #d4c8a8); }
        .quick-action h6 { font-weight: 600; color: #2c3e50; margin: 0; font-size: 15px; font-family: 'Inter', sans-serif; }
        .quick-action p { font-size: 12px; color: #a8b5c0; margin: 0; font-family: 'Inter', sans-serif; }
        .quick-action a { text-decoration: none; }
        
        .type-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 500;
            background: #f8f5f0;
            color: #2c3e50;
            border: 1px solid #ede8e0;
            font-family: 'Inter', sans-serif;
        }
        .type-badge .count { font-weight: 700; color: #1a2a3a; }
        
        .card-soft {
            background: #fff;
            border-radius: 16px;
            border: 1px solid #ede8e0;
            padding: 20px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.03);
        }
        .card-soft h6 { color: #1a2a3a; font-weight: 700; font-family: 'Inter', sans-serif; }
        
        .badge-mcq { background: #e3edf5; color: #5b7c9e; }
        .badge-tf { background: #f5e8e3; color: #c97a5a; }
        .badge-fill { background: #e3f5ed; color: #5a9e7c; }
        .badge-diagram { background: #f5f0e3; color: #c9b85a; }
        .badge-matching { background: #f0e3f5; color: #8a5ac9; }
        .badge-short { background: #e3f0f5; color: #5a8ac9; }
        
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(25px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .animate-in { animation: fadeInUp 0.5s ease forwards; opacity: 0; }
        .delay-1 { animation-delay: 0.08s; }
        .delay-2 { animation-delay: 0.15s; }
        .delay-3 { animation-delay: 0.22s; }
        .delay-4 { animation-delay: 0.29s; }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-2 p-0 sidebar">
                <div class="brand text-center">
                    <h5><i class="fas fa-graduation-cap me-2"></i>TPSC</h5>
                    <small>Lecturer Panel</small>
                </div>
                <div class="py-3">
                    <a href="dashboard.php" class="nav-link active"><i class="fas fa-th-large me-3"></i>Dashboard</a>
                    <a href="question_bank.php" class="nav-link"><i class="fas fa-database me-3"></i>Question Bank</a>
                    <a href="generate_exam.php" class="nav-link"><i class="fas fa-file-alt me-3"></i>Generate Exam</a>
                    <a href="results_attendance.php" class="nav-link"><i class="fas fa-chart-bar me-3"></i>Results & Attendance</a>
                    <hr class="mx-3 my-3" style="border-color: rgba(232,213,181,0.08);">
                    <a href="../auth/logout.php" class="nav-link"><i class="fas fa-sign-out-alt me-3"></i>Logout</a>
                </div>
                <div class="text-center footer-text py-3">ICT - TPSC Tanga</div>
            </div>
            
            <div class="col-md-10 main-content">
                <div class="d-flex justify-content-between align-items-center mb-4 animate-in">
                    <div>
                        <h2 class="page-title">📊 <span>Dashboard</span></h2>
                        <p class="page-subtitle">Welcome back, <?php echo htmlspecialchars($_SESSION['user_name']); ?>!</p>
                    </div>
                    <div>
                        <span class="badge bg-light text-dark px-4 py-2 rounded-pill border">
                            <i class="fas fa-calendar-alt me-2" style="color:#8aa9c9;"></i>
                            <?php echo date('l, d F Y'); ?>
                        </span>
                    </div>
                </div>
                
                <div class="welcome-banner animate-in delay-1 mb-4">
                    <div>
                        <h3>👋 Welcome, Lecturer!</h3>
                        <p class="mb-0">Manage your questions, create exams, and track student progress from one place.</p>
                    </div>
                </div>
                
                <div class="row g-4 mb-4">
                    <div class="col-md-3 animate-in delay-1">
                        <div class="stat-card stat-purple">
                            <div class="d-flex justify-content-between align-items-start">
                                <div><p class="stat-label">Total Questions</p><h2 class="stat-number"><?php echo $totalQuestions; ?></h2></div>
                                <div class="stat-icon"><i class="fas fa-question-circle"></i></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 animate-in delay-2">
                        <div class="stat-card stat-blue">
                            <div class="d-flex justify-content-between align-items-start">
                                <div><p class="stat-label">Topics/SEO</p><h2 class="stat-number"><?php echo $totalTopics; ?></h2></div>
                                <div class="stat-icon"><i class="fas fa-tags"></i></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 animate-in delay-3">
                        <div class="stat-card stat-green">
                            <div class="d-flex justify-content-between align-items-start">
                                <div><p class="stat-label">Exams Created</p><h2 class="stat-number"><?php echo $totalExams; ?></h2></div>
                                <div class="stat-icon"><i class="fas fa-file-alt"></i></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 animate-in delay-4">
                        <div class="stat-card stat-gold">
                            <div class="d-flex justify-content-between align-items-start">
                                <div><p class="stat-label">Students</p><h2 class="stat-number">0</h2></div>
                                <div class="stat-icon"><i class="fas fa-user-graduate"></i></div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="card-soft animate-in delay-2 mb-4">
                    <h6 class="mb-3"><i class="fas fa-chart-pie me-2" style="color:#8aa9c9;"></i>Question Type Breakdown</h6>
                    <div class="d-flex flex-wrap gap-3">
                        <span class="type-badge"><span class="badge badge-type badge-mcq">MCQ</span> <span class="count"><?php echo $typeData['MCQ'] ?? 0; ?></span></span>
                        <span class="type-badge"><span class="badge badge-type badge-tf">T/F</span> <span class="count"><?php echo $typeData['TRUE_FALSE'] ?? 0; ?></span></span>
                        <span class="type-badge"><span class="badge badge-type badge-fill">Fill</span> <span class="count"><?php echo $typeData['FILL_BLANK'] ?? 0; ?></span></span>
                        <span class="type-badge"><span class="badge badge-type badge-diagram">Diagram</span> <span class="count"><?php echo $typeData['DIAGRAM'] ?? 0; ?></span></span>
                        <span class="type-badge"><span class="badge badge-type badge-matching">Match</span> <span class="count"><?php echo $typeData['MATCHING'] ?? 0; ?></span></span>
                        <span class="type-badge"><span class="badge badge-type badge-short">Short</span> <span class="count"><?php echo $typeData['SHORT_ANSWER'] ?? 0; ?></span></span>
                    </div>
                </div>
                
                <div class="row g-4">
                    <div class="col-md-3 animate-in delay-2">
                        <a href="question_bank.php" style="text-decoration: none;">
                            <div class="quick-action text-center">
                                <div class="icon-circle icon-purple mx-auto"><i class="fas fa-plus-circle"></i></div>
                                <h6>Add Question</h6>
                                <p>Create new questions</p>
                            </div>
                        </a>
                    </div>
                    <div class="col-md-3 animate-in delay-3">
                        <a href="generate_exam.php" style="text-decoration: none;">
                            <div class="quick-action text-center">
                                <div class="icon-circle icon-blue mx-auto"><i class="fas fa-file-alt"></i></div>
                                <h6>Generate Exam</h6>
                                <p>Create an exam</p>
                            </div>
                        </a>
                    </div>
                    <div class="col-md-3 animate-in delay-4">
                        <a href="results_attendance.php" style="text-decoration: none;">
                            <div class="quick-action text-center">
                                <div class="icon-circle icon-green mx-auto"><i class="fas fa-chart-bar"></i></div>
                                <h6>View Results</h6>
                                <p>Check student performance</p>
                            </div>
                        </a>
                    </div>
                    <div class="col-md-3 animate-in delay-4">
                        <a href="#" style="text-decoration: none;">
                            <div class="quick-action text-center">
                                <div class="icon-circle icon-gold mx-auto"><i class="fas fa-users"></i></div>
                                <h6>Attendance</h6>
                                <p>Track attendance</p>
                            </div>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
