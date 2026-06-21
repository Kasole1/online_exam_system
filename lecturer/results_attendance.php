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

// Get selected exam for filtering
$selected_exam_id = isset($_GET['exam_id']) ? (int)$_GET['exam_id'] : 0;

// Get all exams created by this lecturer
$exams = $pdo->prepare("
    SELECT e.*, 
           (SELECT COUNT(*) FROM results WHERE exam_id = e.id) as total_students,
           (SELECT COUNT(*) FROM results WHERE exam_id = e.id AND status = 'passed') as passed_count,
           (SELECT COUNT(*) FROM results WHERE exam_id = e.id AND status = 'failed') as failed_count
    FROM exams e
    WHERE e.created_by = ?
    ORDER BY e.created_at DESC
");
$exams->execute([$lecturer_id]);
$exams = $exams->fetchAll();

// Get results for selected exam
$results = [];
$attendance = [];
$exam_details = null;

if ($selected_exam_id > 0) {
    // Get exam details
    $stmt = $pdo->prepare("SELECT * FROM exams WHERE id = ? AND created_by = ?");
    $stmt->execute([$selected_exam_id, $lecturer_id]);
    $exam_details = $stmt->fetch();
    
    // Get results with student info
    $stmt = $pdo->prepare("
        SELECT r.*, u.full_name, u.reg_no, u.email,
               (r.correct_answers + r.wrong_answers + r.skipped) as total_answered
        FROM results r
        JOIN users u ON r.student_id = u.id
        WHERE r.exam_id = ?
        ORDER BY r.score DESC
    ");
    $stmt->execute([$selected_exam_id]);
    $results = $stmt->fetchAll();
    
    // Get attendance
    $stmt = $pdo->prepare("
        SELECT a.*, u.full_name, u.reg_no, u.email
        FROM attendance a
        JOIN users u ON a.student_id = u.id
        WHERE a.exam_id = ?
        ORDER BY a.time_start DESC
    ");
    $stmt->execute([$selected_exam_id]);
    $attendance = $stmt->fetchAll();
    
    // If no attendance records, create from results
    if (empty($attendance) && !empty($results)) {
        foreach ($results as $r) {
            $stmt = $pdo->prepare("INSERT INTO attendance (student_id, exam_id, time_start, time_submitted) VALUES (?, ?, ?, ?)");
            $stmt->execute([$r['student_id'], $selected_exam_id, $r['time_submitted'], $r['time_submitted']]);
        }
        // Refresh attendance
        $stmt = $pdo->prepare("
            SELECT a.*, u.full_name, u.reg_no, u.email
            FROM attendance a
            JOIN users u ON a.student_id = u.id
            WHERE a.exam_id = ?
            ORDER BY a.time_start DESC
        ");
        $stmt->execute([$selected_exam_id]);
        $attendance = $stmt->fetchAll();
    }
}

// Calculate stats
$total_exams = count($exams);
$total_students = 0;
$total_passed = 0;
$total_failed = 0;

foreach ($exams as $e) {
    $total_students += ($e['total_students'] ?? 0);
    $total_passed += ($e['passed_count'] ?? 0);
    $total_failed += ($e['failed_count'] ?? 0);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Results & Attendance - TPSC</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        * { font-family: 'Times New Roman', Times, serif; }
        body { background: #f5f0eb; }
        .font-title { font-family: 'Inter', sans-serif; font-weight: 700; letter-spacing: -0.5px; }
        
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
        
        .card-modern {
            border: none;
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(44,62,80,0.05);
            background: #ffffff;
            border: 1px solid rgba(232,213,181,0.15);
            padding: 20px 24px;
        }
        
        .exam-selector {
            background: #fff;
            border-radius: 12px;
            padding: 12px 18px;
            border: 1px solid #ede8e0;
        }
        .exam-selector select {
            border: none;
            background: transparent;
            font-family: 'Inter', sans-serif;
            font-weight: 500;
            padding: 8px 12px;
            outline: none;
        }
        .exam-selector select:focus { box-shadow: none; }
        
        .table-custom {
            font-size: 14px;
        }
        .table-custom thead th {
            font-family: 'Inter', sans-serif;
            font-weight: 600;
            color: #4a5a6a;
            border-bottom: 2px solid #ede8e0;
            padding: 10px 12px;
        }
        .table-custom tbody td {
            padding: 10px 12px;
            vertical-align: middle;
            border-bottom: 1px solid #f0ece6;
        }
        .table-custom tbody tr:hover { background: #fcfaf8; }
        
        .badge-passed { background: #eafaf1; color: #2d8f5c; }
        .badge-failed { background: #fdedec; color: #c0392b; }
        .badge-present { background: #eafaf1; color: #2d8f5c; }
        .badge-absent { background: #fdedec; color: #c0392b; }
        
        .empty-state { text-align: center; padding: 50px 20px; }
        .empty-state i { font-size: 50px; color: #ede8e0; margin-bottom: 15px; }
        .empty-state h5 { color: #4a5a6a; font-weight: 600; font-family: 'Inter', sans-serif; }
        .empty-state p { color: #a8b5c0; font-size: 14px; }
        
        .btn-export {
            background: linear-gradient(135deg, #2d8f5c, #3daf7c);
            border: none;
            padding: 8px 20px;
            border-radius: 10px;
            font-weight: 600;
            color: #fff;
            font-family: 'Inter', sans-serif;
            font-size: 13px;
            transition: all 0.3s ease;
        }
        .btn-export:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(45,143,92,0.3); color: #fff; }
        
        .nav-tabs-custom .nav-link {
            border: none;
            padding: 10px 24px;
            border-radius: 10px;
            font-weight: 500;
            color: #8aa9c9;
            font-family: 'Inter', sans-serif;
            font-size: 14px;
            transition: all 0.3s ease;
        }
        .nav-tabs-custom .nav-link:hover { background: #f8f5f0; color: #5b7c9e; }
        .nav-tabs-custom .nav-link.active {
            background: linear-gradient(135deg, #5b7c9e, #8aa9c9);
            color: #fff;
            box-shadow: 0 4px 15px rgba(91,124,158,0.25);
        }
        .nav-tabs-custom .nav-link i { margin-right: 8px; }
        
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .animate-in { animation: fadeInUp 0.5s ease forwards; opacity: 0; }
        .delay-1 { animation-delay: 0.05s; }
        .delay-2 { animation-delay: 0.10s; }
        .delay-3 { animation-delay: 0.15s; }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-2 p-0 sidebar">
                <div class="brand text-center">
                    <h5><i class="fas fa-graduation-cap me-2"></i>TPSC</h5>
                    <small>Lecturer Panel</small>
                </div>
                <div class="py-3">
                    <a href="dashboard.php" class="nav-link"><i class="fas fa-th-large me-3"></i>Dashboard</a>
                    <a href="question_bank.php" class="nav-link"><i class="fas fa-database me-3"></i>Question Bank</a>
                    <a href="generate_exam.php" class="nav-link"><i class="fas fa-file-alt me-3"></i>Generate Exam</a>
                    <a href="results_attendance.php" class="nav-link active"><i class="fas fa-chart-bar me-3"></i>Results & Attendance</a>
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
                        <h2 class="page-title">📊 <span>Results & Attendance</span></h2>
                        <p class="page-subtitle">View student performance and attendance for your exams</p>
                    </div>
                    <div>
                        <span class="badge bg-light text-dark px-4 py-2 rounded-pill border">
                            <i class="fas fa-file-alt me-2" style="color:#8aa9c9;"></i>
                            <?php echo $total_exams; ?> Exams
                        </span>
                    </div>
                </div>
                
                <!-- Stats Cards -->
                <div class="row g-4 mb-4">
                    <div class="col-md-3 animate-in delay-1">
                        <div class="stat-card stat-cream">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <p class="stat-label">Total Students</p>
                                    <h2 class="stat-number"><?php echo $total_students; ?></h2>
                                </div>
                                <div class="stat-icon"><i class="fas fa-users"></i></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 animate-in delay-2">
                        <div class="stat-card stat-green">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <p class="stat-label">Passed</p>
                                    <h2 class="stat-number"><?php echo $total_passed; ?></h2>
                                </div>
                                <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 animate-in delay-3">
                        <div class="stat-card stat-gold">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <p class="stat-label">Failed</p>
                                    <h2 class="stat-number"><?php echo $total_failed; ?></h2>
                                </div>
                                <div class="stat-icon"><i class="fas fa-times-circle"></i></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 animate-in delay-3">
                        <div class="stat-card stat-blue">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <p class="stat-label">Pass Rate</p>
                                    <h2 class="stat-number">
                                        <?php 
                                            if ($total_students > 0) {
                                                echo round(($total_passed / $total_students) * 100, 1) . '%';
                                            } else {
                                                echo '0%';
                                            }
                                        ?>
                                    </h2>
                                </div>
                                <div class="stat-icon"><i class="fas fa-percentage"></i></div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Exam Selector -->
                <div class="exam-selector animate-in delay-1 mb-4">
                    <form method="GET" action="">
                        <div class="row g-3 align-items-center">
                            <div class="col-md-8">
                                <label class="form-label fw-semibold" style="font-family:'Inter',sans-serif;font-size:13px;color:#4a5a6a;margin:0;">
                                    <i class="fas fa-filter me-2"></i>Select Exam:
                                </label>
                                <select name="exam_id" class="form-select" style="display:inline-block;width:auto;border:2px solid #ede8e0;border-radius:10px;padding:8px 16px;font-family:'Inter',sans-serif;font-size:14px;">
                                    <option value="0">-- All Exams --</option>
                                    <?php foreach($exams as $e): ?>
                                        <option value="<?php echo $e['id']; ?>" <?php echo $selected_exam_id == $e['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($e['title']); ?> (<?php echo $e['exam_code']; ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4 text-end">
                                <button type="submit" class="btn-export">
                                    <i class="fas fa-search me-2"></i> View
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
                
                <?php if ($selected_exam_id > 0 && $exam_details): ?>
                    <!-- Tabs: Results | Attendance -->
                    <div class="card-modern animate-in delay-2">
                        <ul class="nav nav-tabs nav-tabs-custom border-0" id="resultsTabs" role="tablist">
                            <li class="nav-item">
                                <a class="nav-link active" id="results-tab" data-bs-toggle="tab" href="#results" role="tab">
                                    <i class="fas fa-check-circle"></i> Results (<?php echo count($results); ?>)
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" id="attendance-tab" data-bs-toggle="tab" href="#attendance" role="tab">
                                    <i class="fas fa-users"></i> Attendance (<?php echo count($attendance); ?>)
                                </a>
                            </li>
                        </ul>
                        
                        <div class="tab-content mt-3">
                            <!-- TAB 1: Results -->
                            <div class="tab-pane fade show active" id="results" role="tabpanel">
                                <?php if(count($results) > 0): ?>
                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <div>
                                            <span class="badge bg-light text-dark">Total: <?php echo count($results); ?></span>
                                            <span class="badge badge-passed ms-1">Passed: <?php echo array_count_values(array_column($results, 'status'))['passed'] ?? 0; ?></span>
                                            <span class="badge badge-failed ms-1">Failed: <?php echo array_count_values(array_column($results, 'status'))['failed'] ?? 0; ?></span>
                                        </div>
                                        <div>
                                            <button class="btn-export btn-sm" onclick="window.print()">
                                                <i class="fas fa-print me-1"></i> Print
                                            </button>
                                        </div>
                                    </div>
                                    
                                    <div class="table-responsive">
                                        <table class="table table-custom">
                                            <thead>
                                                <tr>
                                                    <th>#</th>
                                                    <th>Student</th>
                                                    <th>Reg No</th>
                                                    <th>Score</th>
                                                    <th>Correct</th>
                                                    <th>Wrong</th>
                                                    <th>Skipped</th>
                                                    <th>Status</th>
                                                    <th>Submitted</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php $count = 1; foreach($results as $r): ?>
                                                    <tr>
                                                        <td><?php echo $count++; ?></td>
                                                        <td><strong><?php echo htmlspecialchars($r['full_name']); ?></strong></td>
                                                        <td><?php echo htmlspecialchars($r['reg_no']); ?></td>
                                                        <td><strong><?php echo $r['score']; ?>%</strong></td>
                                                        <td class="text-success"><?php echo $r['correct_answers']; ?></td>
                                                        <td class="text-danger"><?php echo $r['wrong_answers']; ?></td>
                                                        <td class="text-warning"><?php echo $r['skipped']; ?></td>
                                                        <td>
                                                            <span class="badge badge-<?php echo $r['status']; ?>">
                                                                <?php echo ucfirst($r['status']); ?>
                                                            </span>
                                                        </td>
                                                        <td><?php echo date('d/m/Y H:i', strtotime($r['time_submitted'])); ?></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php else: ?>
                                    <div class="empty-state">
                                        <i class="fas fa-file-alt"></i>
                                        <h5>No Results Yet</h5>
                                        <p>No students have submitted this exam yet.</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <!-- TAB 2: Attendance -->
                            <div class="tab-pane fade" id="attendance" role="tabpanel">
                                <?php if(count($attendance) > 0): ?>
                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <div>
                                            <span class="badge bg-light text-dark">Total: <?php echo count($attendance); ?></span>
                                            <span class="badge badge-present ms-1">Present: <?php echo count($attendance); ?></span>
                                        </div>
                                        <div>
                                            <button class="btn-export btn-sm" onclick="window.print()">
                                                <i class="fas fa-print me-1"></i> Print
                                            </button>
                                        </div>
                                    </div>
                                    
                                    <div class="table-responsive">
                                        <table class="table table-custom">
                                            <thead>
                                                <tr>
                                                    <th>#</th>
                                                    <th>Student</th>
                                                    <th>Reg No</th>
                                                    <th>Email</th>
                                                    <th>Started</th>
                                                    <th>Submitted</th>
                                                    <th>Duration</th>
                                                    <th>Status</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php $count = 1; foreach($attendance as $a): ?>
                                                    <?php 
                                                        // ===== FIX: Use exam duration instead of calculating =====
                                                        $duration_minutes = $exam_details['duration_minutes'] ?? 0;
                                                        if ($duration_minutes >= 60) {
                                                            $hours = floor($duration_minutes / 60);
                                                            $mins = $duration_minutes % 60;
                                                            $duration_display = $hours . 'h ' . $mins . 'm';
                                                        } else {
                                                            $duration_display = $duration_minutes . ' min';
                                                        }
                                                    ?>
                                                    <tr>
                                                        <td><?php echo $count++; ?></td>
                                                        <td><strong><?php echo htmlspecialchars($a['full_name']); ?></strong></td>
                                                        <td><?php echo htmlspecialchars($a['reg_no']); ?></td>
                                                        <td><?php echo htmlspecialchars($a['email']); ?></td>
                                                        <td><?php echo date('d/m/Y H:i', strtotime($a['time_start'])); ?></td>
                                                        <td><?php echo date('d/m/Y H:i', strtotime($a['time_submitted'])); ?></td>
                                                        <td><?php echo $duration_display; ?></td>
                                                        <td>
                                                            <span class="badge badge-present">
                                                                <i class="fas fa-check-circle"></i> Present
                                                            </span>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php else: ?>
                                    <div class="empty-state">
                                        <i class="fas fa-users"></i>
                                        <h5>No Attendance Records</h5>
                                        <p>No attendance records found for this exam.</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php elseif($selected_exam_id > 0 && !$exam_details): ?>
                    <div class="alert alert-danger animate-in delay-2">
                        <i class="fas fa-exclamation-circle me-2"></i>
                        Exam not found or you don't have permission to view it.
                    </div>
                <?php else: ?>
                    <div class="card-modern animate-in delay-2">
                        <div class="empty-state">
                            <i class="fas fa-chart-bar"></i>
                            <h5>Select an Exam</h5>
                            <p>Please select an exam from the dropdown above to view results and attendance.</p>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
