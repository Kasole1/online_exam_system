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
$message = '';
$messageType = '';

// ===== PUBLISH EXAM =====
if (isset($_GET['publish']) && isset($_GET['id'])) {
    $exam_id = (int)$_GET['id'];
    try {
        $stmt = $pdo->prepare("UPDATE exams SET status = 'published' WHERE id = ? AND created_by = ?");
        $stmt->execute([$exam_id, $lecturer_id]);
        $message = "✅ Exam published successfully!";
        $messageType = 'success';
    } catch(PDOException $e) {
        $message = '❌ Error: ' . $e->getMessage();
        $messageType = 'danger';
    }
}

// ===== UNPUBLISH EXAM =====
if (isset($_GET['unpublish']) && isset($_GET['id'])) {
    $exam_id = (int)$_GET['id'];
    try {
        $stmt = $pdo->prepare("UPDATE exams SET status = 'draft' WHERE id = ? AND created_by = ?");
        $stmt->execute([$exam_id, $lecturer_id]);
        $message = "✅ Exam unpublished successfully.";
        $messageType = 'success';
    } catch(PDOException $e) {
        $message = '❌ Error: ' . $e->getMessage();
        $messageType = 'danger';
    }
}

// ===== DELETE EXAM =====
if (isset($_GET['delete']) && isset($_GET['id'])) {
    $exam_id = (int)$_GET['id'];
    try {
        $stmt = $pdo->prepare("DELETE FROM exam_questions WHERE exam_id = ?");
        $stmt->execute([$exam_id]);
        $stmt = $pdo->prepare("DELETE FROM exam_sections WHERE exam_id = ?");
        $stmt->execute([$exam_id]);
        $stmt = $pdo->prepare("DELETE FROM exams WHERE id = ? AND created_by = ? AND status = 'draft'");
        $stmt->execute([$exam_id, $lecturer_id]);
        $message = "✅ Exam deleted successfully!";
        $messageType = 'success';
    } catch(PDOException $e) {
        $message = '❌ Error: ' . $e->getMessage();
        $messageType = 'danger';
    }
}

// ===== GENERATE EXAM =====
if (isset($_POST['generate_exam'])) {
    $campus = $_POST['campus'];
    $exam_type = $_POST['exam_type'];
    $subject_name = trim($_POST['subject_name']);
    $subject_code = trim($_POST['subject_code']);
    $subject_credit = (int)$_POST['subject_credit'];
    $course_name = trim($_POST['course_name']);
    $duration = (int)$_POST['duration'];
    $passing_score = (int)$_POST['passing_score'];
    $exam_date = $_POST['exam_date'];
    $exam_time = $_POST['exam_time'];
    $description = $_POST['exam_description'] ?? '';
    $sections_data = json_decode($_POST['sections_data'], true);
    
    $exam_title = $subject_code . ' - ' . $exam_type;
    $exam_code = 'EXAM-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -4));
    
    try {
        $conn = new mysqli('localhost', 'root', '', 'exam_system_db');
        if ($conn->connect_error) {
            throw new Exception("Connection failed: " . $conn->connect_error);
        }
        
        $sql = "INSERT INTO exams (
            exam_code, title, exam_type, subject_name, subject_code, 
            subject_credit, course_name, campus, description, 
            created_by, duration_minutes, passing_score, 
            exam_date, start_time, status, total_questions, is_active
        ) VALUES (
            '$exam_code', 
            '$exam_title', 
            '$exam_type', 
            '$subject_name', 
            '$subject_code', 
            $subject_credit, 
            '$course_name', 
            '$campus', 
            '$description', 
            $lecturer_id, 
            $duration, 
            $passing_score, 
            '$exam_date', 
            '$exam_time', 
            'draft', 
            0, 
            1
        )";
        
        if ($conn->query($sql) === TRUE) {
            $exam_id = $conn->insert_id;
            
            $total_questions = 0;
            $section_counter = 1;
            if ($sections_data && is_array($sections_data)) {
                foreach ($sections_data as $section) {
                    $topic_id = isset($section['topic_id']) ? (int)$section['topic_id'] : 0;
                    $question_type = $section['type'] ?? 'MCQ';
                    $num_questions = isset($section['num_questions']) ? (int)$section['num_questions'] : 0;
                    $section_marks = isset($section['marks']) ? (int)$section['marks'] : 1;
                    $section_instructions = isset($section['instructions']) ? $section['instructions'] : '';
                    
                    $conn->query("INSERT INTO exam_sections (exam_id, section_name, question_type, num_questions, topics, marks, instructions) 
                                 VALUES ($exam_id, 'Section " . chr(64 + $section_counter) . "', '$question_type', $num_questions, '$topic_id', $section_marks, '$section_instructions')");
                    $section_id = $conn->insert_id;
                    
                    if ($num_questions > 0) {
                        if ($topic_id > 0) {
                            $result = $conn->query("SELECT id FROM question_bank 
                                                   WHERE created_by = $lecturer_id AND topic_id = $topic_id AND question_type = '$question_type' 
                                                   ORDER BY RAND() LIMIT $num_questions");
                        } else {
                            $result = $conn->query("SELECT id FROM question_bank 
                                                   WHERE created_by = $lecturer_id AND question_type = '$question_type' 
                                                   ORDER BY RAND() LIMIT $num_questions");
                        }
                        
                        $question_ids = [];
                        while ($row = $result->fetch_assoc()) {
                            $question_ids[] = $row['id'];
                        }
                        
                        $order = 1;
                        foreach ($question_ids as $qid) {
                            $conn->query("INSERT INTO exam_questions (exam_id, question_bank_id, section_id, question_order) VALUES ($exam_id, $qid, $section_id, $order)");
                            $order++;
                            $total_questions++;
                        }
                    }
                    $section_counter++;
                }
            }
            
            if ($total_questions > 0) {
                $conn->query("UPDATE exams SET total_questions = $total_questions WHERE id = $exam_id");
            }
            
            $message = "✅ Exam generated successfully! Code: $exam_code";
            $messageType = 'success';
        } else {
            $message = "❌ Error: " . $conn->error;
            $messageType = 'danger';
        }
        $conn->close();
    } catch(Exception $e) {
        $message = '❌ Error: ' . $e->getMessage();
        $messageType = 'danger';
    }
}

// ===== GET DATA =====
$conn = new mysqli('localhost', 'root', '', 'exam_system_db');
$topics = $conn->query("SELECT * FROM topics WHERE created_by = $lecturer_id OR created_by IS NULL ORDER BY topic_name")->fetch_all(MYSQLI_ASSOC);
$exams = $conn->query("SELECT * FROM exams WHERE created_by = $lecturer_id ORDER BY created_at DESC")->fetch_all(MYSQLI_ASSOC);

// Preview
$preview_exam_id = isset($_GET['preview']) ? (int)$_GET['preview'] : 0;
$preview_questions = [];
$preview_exam = null;
$preview_sections = [];
if ($preview_exam_id > 0) {
    $preview_exam = $conn->query("SELECT * FROM exams WHERE id = $preview_exam_id AND created_by = $lecturer_id")->fetch_assoc();
    if ($preview_exam) {
        $sections_result = $conn->query("SELECT * FROM exam_sections WHERE exam_id = $preview_exam_id ORDER BY id");
        $preview_sections = $sections_result->fetch_all(MYSQLI_ASSOC);
        
        $result = $conn->query("
            SELECT q.*, eq.question_order, eq.section_id, es.section_name, es.marks as section_marks, es.instructions as section_instructions
            FROM exam_questions eq 
            JOIN question_bank q ON eq.question_bank_id = q.id 
            LEFT JOIN exam_sections es ON eq.section_id = es.id
            WHERE eq.exam_id = $preview_exam_id 
            ORDER BY eq.section_id, eq.question_order
        ");
        $preview_questions = $result->fetch_all(MYSQLI_ASSOC);
    }
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Generate Exam - TPSC</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        /* Force Font Awesome */
        .fa, .fas, .far, .fal, .fab, .fa-solid {
            font-family: 'Font Awesome 6 Free' !important;
            font-weight: 900 !important;
        }
        .far { font-weight: 400 !important; }
        .fa-regular { font-weight: 400 !important; }
        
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
        .page-title { font-family: 'Inter', sans-serif; font-weight: 800; color: #1a2a3a; font-size: 32px; letter-spacing: -1px; }
        .page-title span { color: #8aa9c9; }
        .page-subtitle { color: #a8b5c0; font-weight: 400; font-size: 16px; font-family: 'Inter', sans-serif; }
        
        .card-modern {
            border: none;
            border-radius: 20px;
            box-shadow: 0 8px 40px rgba(26,42,58,0.06);
            background: #ffffff;
            border: 1px solid rgba(232,213,181,0.15);
            padding: 28px 30px;
        }
        
        .form-section {
            border-radius: 14px;
            padding: 20px 24px;
            margin-bottom: 20px;
            transition: all 0.3s ease;
        }
        .form-section:hover { transform: translateY(-2px); box-shadow: 0 4px 20px rgba(0,0,0,0.05); }
        .section-mode { background: #ffffff; border: 2px solid #e8ecf0; }
        .section-campus { background: #fcf8f0; border-left: 4px solid #d4af37; }
        .section-subject { background: #f8f5ee; border-left: 4px solid #c9b85a; }
        .section-settings { background: #f2f5f0; border-left: 4px solid #8aa9c9; }
        
        .form-section .section-icon { font-size: 18px; margin-right: 12px; }
        .form-section .section-title { font-family: 'Inter', sans-serif; font-weight: 600; color: #1a2a3a; font-size: 15px; }
        
        .form-control, .form-select {
            border-radius: 12px;
            padding: 14px 18px;
            border: 2px solid #ede8e0;
            transition: all 0.3s ease;
            font-size: 15px;
            background: #fcfaf8;
            font-family: 'Times New Roman', Times, serif;
        }
        .form-control:focus, .form-select:focus { border-color: #8aa9c9; box-shadow: 0 0 0 4px rgba(138,169,201,0.12); background: #fff; }
        .form-label { font-family: 'Inter', sans-serif; font-weight: 600; color: #4a5a6a; font-size: 12px; text-transform: uppercase; letter-spacing: 0.8px; margin-bottom: 6px; }
        .form-label .required { color: #e74c3c; }
        
        .mode-selector { display: flex; gap: 15px; }
        .mode-selector .mode-option {
            flex: 1;
            padding: 15px 20px;
            border: 2px solid #ede8e0;
            border-radius: 12px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            background: #fcfaf8;
        }
        .mode-selector .mode-option:hover { border-color: #8aa9c9; transform: translateY(-2px); }
        .mode-selector .mode-option.active { border-color: #2d8f5c; background: #eafaf1; box-shadow: 0 4px 15px rgba(45,143,92,0.15); }
        .mode-selector .mode-option input[type="radio"] { display: none; }
        .mode-selector .mode-option .mode-icon { font-size: 28px; display: block; margin-bottom: 5px; }
        .mode-selector .mode-option .mode-label { font-family: 'Inter', sans-serif; font-weight: 700; font-size: 15px; color: #1a2a3a; }
        .mode-selector .mode-option .mode-desc { font-family: 'Times New Roman', Times, serif; font-size: 13px; color: #a8b5c0; }
        
        .section-card {
            background: #fcfaf8;
            border-radius: 14px;
            padding: 18px 22px;
            margin-bottom: 12px;
            border: 2px solid #ede8e0;
            transition: all 0.3s ease;
        }
        .section-card:hover { border-color: #c9b85a; }
        .section-card .section-letter { font-family: 'Inter', sans-serif; font-weight: 700; color: #8aa9c9; font-size: 16px; }
        .section-card .remove-btn {
            background: none;
            border: none;
            color: #e74c3c;
            cursor: pointer;
            font-size: 18px;
            opacity: 0.5;
            transition: all 0.3s ease;
        }
        .section-card .remove-btn:hover { opacity: 1; transform: scale(1.2); }
        
        .exam-card {
            border-left: 4px solid #2d8f5c;
            background: #fff;
            border-radius: 12px;
            padding: 16px 20px;
            margin-bottom: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.03);
            border: 1px solid #ede8e0;
            transition: all 0.3s ease;
        }
        .exam-card:hover { border-color: #8aa9c9; box-shadow: 0 4px 20px rgba(138,169,201,0.08); transform: translateX(4px); }
        .exam-card .exam-code { font-weight: 700; color: #8aa9c9; font-size: 13px; font-family: 'Inter', sans-serif; }
        .exam-card .exam-title { font-weight: 600; color: #1a2a3a; font-size: 16px; }
        .exam-card .exam-details { font-size: 13px; color: #a8b5c0; }
        .exam-card .status-badge { font-size: 11px; padding: 3px 14px; border-radius: 20px; font-weight: 600; font-family: 'Inter', sans-serif; }
        .status-draft { background: #fef9e7; color: #c9b85a; }
        .status-published { background: #eafaf1; color: #2d8f5c; }
        .status-closed { background: #fdedec; color: #c0392b; }
        
        .btn-success-custom {
            background: linear-gradient(135deg, #2d8f5c, #3daf7c);
            border: none;
            padding: 14px 30px;
            border-radius: 12px;
            font-weight: 600;
            color: #fff;
            transition: all 0.3s ease;
            font-size: 16px;
            font-family: 'Inter', sans-serif;
        }
        .btn-success-custom:hover { transform: translateY(-2px); box-shadow: 0 8px 30px rgba(45,143,92,0.35); color: #fff; }
        
        .btn-outline-custom {
            background: transparent;
            border: 2px dashed #c9b85a;
            padding: 10px 24px;
            border-radius: 12px;
            font-weight: 600;
            color: #c9b85a;
            transition: all 0.3s ease;
            font-size: 14px;
            font-family: 'Inter', sans-serif;
        }
        .btn-outline-custom:hover { background: #fef9e7; border-color: #b5a87c; color: #b5a87c; }
        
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
        
        .btn-preview-custom {
            background: linear-gradient(135deg, #5b7c9e, #8aa9c9);
            border: none;
            padding: 4px 12px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 600;
            color: #fff;
            transition: all 0.3s ease;
            font-family: 'Inter', sans-serif;
        }
        .btn-preview-custom:hover { transform: scale(1.05); color: #fff; }
        
        .btn-publish {
            background: linear-gradient(135deg, #2980b9, #3498db);
            border: none;
            padding: 4px 14px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 600;
            color: #fff;
            transition: all 0.3s ease;
            font-family: 'Inter', sans-serif;
            text-decoration: none;
            display: inline-block;
        }
        .btn-publish:hover { transform: scale(1.05); color: #fff; }
        
        .btn-unpublish {
            background: linear-gradient(135deg, #f39c12, #e67e22);
            border: none;
            padding: 4px 14px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 600;
            color: #fff;
            transition: all 0.3s ease;
            font-family: 'Inter', sans-serif;
            text-decoration: none;
            display: inline-block;
        }
        .btn-unpublish:hover { transform: scale(1.05); color: #fff; }
        
        .badge-available {
            background: #eafaf1;
            color: #2d8f5c;
            font-weight: 600;
            padding: 4px 14px;
            border-radius: 20px;
            font-size: 12px;
            font-family: 'Inter', sans-serif;
        }
        .campus-badge {
            display: inline-block;
            padding: 2px 10px;
            border-radius: 12px;
            font-size: 10px;
            font-weight: 600;
            background: #e8f0fe;
            color: #5b7c9e;
            font-family: 'Inter', sans-serif;
        }
        
        .empty-state { text-align: center; padding: 40px 20px; }
        .empty-state i { font-size: 48px; color: #ede8e0; margin-bottom: 15px; }
        .empty-state h5 { color: #4a5a6a; font-weight: 600; font-family: 'Inter', sans-serif; }
        .empty-state p { color: #a8b5c0; font-size: 14px; }
        
        .preview-section-box {
            background: #f8f6f2;
            border-radius: 14px;
            padding: 20px 24px;
            margin-bottom: 20px;
            border-left: 4px solid #8aa9c9;
        }
        .preview-section-box .section-title {
            font-family: 'Inter', sans-serif;
            font-weight: 700;
            color: #1a2a3a;
            font-size: 18px;
        }
        .preview-section-box .section-marks {
            font-family: 'Inter', sans-serif;
            font-weight: 600;
            color: #2d8f5c;
            font-size: 14px;
        }
        .preview-section-box .section-instructions {
            font-size: 14px;
            color: #4a5a6a;
            font-style: italic;
            padding: 10px 15px;
            background: #fff;
            border-radius: 8px;
            border: 1px solid #ede8e0;
        }
        .preview-question {
            background: #ffffff;
            border-radius: 12px;
            padding: 15px 20px;
            margin-bottom: 10px;
            border: 1px solid #ede8e0;
        }
        .preview-question .q-number { font-weight: 700; color: #5b7c9e; font-family: 'Inter', sans-serif; }
        .preview-question .q-text { font-size: 15px; }
        .preview-question .q-answer { color: #2d8f5c; font-weight: 600; }
        .preview-question .q-marks { 
            font-family: 'Inter', sans-serif;
            font-weight: 600; 
            color: #c9b85a; 
            font-size: 13px;
            background: #fef9e7;
            padding: 2px 10px;
            border-radius: 12px;
        }
        .preview-header {
            background: linear-gradient(135deg, #5b7c9e, #8aa9c9);
            color: #fff;
            padding: 20px 25px;
            border-radius: 14px;
            margin-bottom: 20px;
        }
        .preview-header .exam-description {
            background: rgba(255,255,255,0.15);
            padding: 10px 15px;
            border-radius: 8px;
            font-size: 14px;
        }
        
        .exam-link-box {
            background: #f8f6f2;
            padding: 12px 18px;
            border-radius: 10px;
            border: 1px solid #ede8e0;
            margin-top: 8px;
        }
        .exam-link-box code {
            background: #fff;
            padding: 4px 12px;
            border-radius: 6px;
            border: 1px solid #ede8e0;
            font-size: 14px;
            font-family: 'Courier New', monospace;
        }
        .exam-link-box .btn-copy {
            background: none;
            border: none;
            color: #8aa9c9;
            cursor: pointer;
            font-size: 14px;
        }
        .exam-link-box .btn-copy:hover { color: #5b7c9e; }
        
        .section-label {
            font-size: 11px;
            font-weight: 700;
            color: #4a5a6a;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 2px;
            display: block;
            font-family: 'Inter', sans-serif;
        }
        
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(25px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .animate-in { animation: fadeInUp 0.5s ease forwards; opacity: 0; }
        .delay-1 { animation-delay: 0.06s; }
        .delay-2 { animation-delay: 0.12s; }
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
                    <a href="dashboard.php" class="nav-link"><i class="fas fa-th-large me-3"></i>Dashboard</a>
                    <a href="question_bank.php" class="nav-link"><i class="fas fa-database me-3"></i>Question Bank</a>
                    <a href="generate_exam.php" class="nav-link active"><i class="fas fa-file-alt me-3"></i>Generate Exam</a>
                    <a href="results_attendance.php" class="nav-link"><i class="fas fa-chart-bar me-3"></i>Results & Attendance</a>
                    <hr class="mx-3 my-3" style="border-color: rgba(232,213,181,0.08);">
                    <a href="../auth/logout.php" class="nav-link"><i class="fas fa-sign-out-alt me-3"></i>Logout</a>
                </div>
                <div class="text-center footer-text py-3">ICT - TPSC Tanga</div>
            </div>
            
            <div class="col-md-10 main-content" id="mainContent">
                <div class="d-flex justify-content-between align-items-center mb-4 animate-in">
                    <div>
                        <h2 class="page-title">📝 <span>Generate Exam</span></h2>
                        <p class="page-subtitle">Create professional exams from your question bank</p>
                    </div>
                    <div>
                        <span class="badge bg-light text-dark px-4 py-2 rounded-pill border">
                            <i class="fas fa-file-alt me-2" style="color:#8aa9c9;"></i>
                            <?php echo count($exams); ?> Exams
                        </span>
                    </div>
                </div>
                
                <?php if ($message): ?>
                <div class="alert alert-<?php echo $messageType == 'success' ? 'success' : 'danger'; ?> alert-dismissible fade show animate-in" role="alert" style="border-radius:14px;border:none;padding:16px 22px;">
                    <i class="fas fa-<?php echo $messageType == 'success' ? 'check-circle' : 'exclamation-circle'; ?> me-2"></i>
                    <?php echo $message; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>
                
                <!-- ===== GENERATE FORM ===== -->
                <div class="card-modern animate-in delay-1" id="generateForm">
                    <form method="POST" id="examForm">
                        <!-- Mode -->
                        <div class="form-section section-mode">
                            <div class="d-flex align-items-center mb-3">
                                <i class="fas fa-cog section-icon" style="color:#5b7c9e;"></i>
                                <span class="section-title">Generation Mode</span>
                            </div>
                            <div class="mode-selector">
                                <label class="mode-option active" id="modeAuto">
                                    <input type="radio" name="generation_mode" value="auto" checked>
                                    <span class="mode-icon">🤖</span>
                                    <span class="mode-label">Auto Generate</span>
                                    <span class="mode-desc">System selects questions automatically</span>
                                </label>
                                <label class="mode-option" id="modeManual">
                                    <input type="radio" name="generation_mode" value="manual">
                                    <span class="mode-icon">✋</span>
                                    <span class="mode-label">Manual Select</span>
                                    <span class="mode-desc">You select each question manually</span>
                                </label>
                            </div>
                        </div>
                        
                        <!-- Campus & Type -->
                        <div class="form-section section-campus">
                            <div class="d-flex align-items-center mb-3">
                                <i class="fas fa-university section-icon" style="color:#d4af37;"></i>
                                <span class="section-title">Campus & Exam Information</span>
                            </div>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Campus <span class="required">*</span></label>
                                    <select name="campus" class="form-select" required>
                                        <option value="Tanga">Tanga (Tng)</option>
                                        <option value="Singida">Singida (Sgd)</option>
                                        <option value="Dar Es Salaam">Dar Es Salaam (Dsm)</option>
                                        <option value="Tabora">Tabora (Tbr)</option>
                                        <option value="Mtwara">Mtwara (Mtr)</option>
                                        <option value="Mbeya">Mbeya (mBY)</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Exam Type <span class="required">*</span></label>
                                    <select name="exam_type" class="form-select" required>
                                        <option value="Quiz">Quiz</option>
                                        <option value="Test 1">Test 1</option>
                                        <option value="Test 2">Test 2</option>
                                        <option value="Test 3">Test 3</option>
                                        <option value="Midterm Exam">Midterm Exam</option>
                                        <option value="Final Exam">Final Exam</option>
                                        <option value="Assignment">Assignment</option>
                                        <option value="Practical">Practical</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Subject -->
                        <div class="form-section section-subject">
                            <div class="d-flex align-items-center mb-3">
                                <i class="fas fa-book section-icon" style="color:#c9b85a;"></i>
                                <span class="section-title">Subject & Course Details</span>
                            </div>
                            <div class="row g-3">
                                <div class="col-md-5">
                                    <label class="form-label">Subject Name <span class="required">*</span></label>
                                    <input type="text" name="subject_name" class="form-control" placeholder="e.g., Computer Application" required>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Subject Code <span class="required">*</span></label>
                                    <input type="text" name="subject_code" class="form-control" placeholder="e.g., HRT 05105" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Subject Credit</label>
                                    <input type="number" name="subject_credit" class="form-control" placeholder="e.g., 12" value="12">
                                </div>
                                <div class="col-md-12">
                                    <label class="form-label">Course Name <span class="required">*</span></label>
                                    <input type="text" name="course_name" class="form-control" placeholder="e.g., DHRM (Diploma in Human Resource Management)" required>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Settings -->
                        <div class="form-section section-settings">
                            <div class="d-flex align-items-center mb-3">
                                <i class="fas fa-sliders-h section-icon" style="color:#8aa9c9;"></i>
                                <span class="section-title">Exam Settings</span>
                            </div>
                            <div class="row g-3">
                                <div class="col-md-3">
                                    <label class="form-label">Duration (min) <span class="required">*</span></label>
                                    <input type="number" name="duration" class="form-control" placeholder="60" value="60" required>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Passing Score (%)</label>
                                    <input type="number" name="passing_score" class="form-control" placeholder="50" value="50">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Exam Date <span class="required">*</span></label>
                                    <input type="date" name="exam_date" class="form-control" required>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Start Time <span class="required">*</span></label>
                                    <input type="time" name="exam_time" class="form-control" required>
                                </div>
                                <div class="col-12">
                                    <label class="form-label">General Instructions</label>
                                    <textarea name="exam_description" class="form-control" rows="3" placeholder="Enter general instructions for students..."></textarea>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Sections -->
                        <div class="mt-4">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h6 class="mb-0" style="font-family:'Inter',sans-serif;font-weight:700;color:#1a2a3a;">
                                    <i class="fas fa-layer-group me-2" style="color:#d4af37;"></i>
                                    Exam Sections
                                </h6>
                                <span class="badge-available" id="totalQuestionsBadge">0 questions total</span>
                            </div>
                            
                            <div id="sections_container">
                                <div class="section-card" data-section-index="0">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <span class="section-letter">Section A</span>
                                        <button type="button" class="remove-btn" onclick="removeSection(this)" style="display:none;">
                                            <i class="fas fa-times-circle"></i>
                                        </button>
                                    </div>
                                    <div class="row g-2 mt-2">
                                        <div class="col-md-3">
                                            <span class="section-label">Question Type</span>
                                            <select name="section_type[]" class="form-select" required style="font-size:13px;">
                                                <option value="MCQ">MCQ</option>
                                                <option value="TRUE_FALSE">True/False</option>
                                                <option value="FILL_BLANK">Fill in the Blanks</option>
                                                <option value="DIAGRAM">Diagram</option>
                                                <option value="MATCHING">Matching</option>
                                                <option value="SHORT_ANSWER">Short Answer</option>
                                            </select>
                                        </div>
                                        <div class="col-md-3">
                                            <span class="section-label">Topic/SEO</span>
                                            <select name="section_topic[]" class="form-select" style="font-size:13px;">
                                                <option value="0">All Topics</option>
                                                <?php foreach($topics as $topic): ?>
                                                    <option value="<?php echo $topic['id']; ?>"><?php echo htmlspecialchars($topic['topic_name']); ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="col-md-2">
                                            <span class="section-label"># Questions</span>
                                            <input type="number" name="section_questions[]" class="form-control" placeholder="e.g., 5" value="2" min="1" required style="font-size:13px;" onchange="updateTotalQuestions()">
                                        </div>
                                        <div class="col-md-2">
                                            <span class="section-label">Marks per Q</span>
                                            <input type="number" name="section_marks[]" class="form-control" placeholder="e.g., 2" value="1" min="1" style="font-size:13px;">
                                        </div>
                                        <div class="col-md-2">
                                            <span class="section-label">Instructions</span>
                                            <textarea name="section_instructions[]" class="form-control" placeholder="Section instructions..." rows="1" style="font-size:12px;resize:vertical;"></textarea>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <button type="button" class="btn btn-outline-custom mt-2" onclick="addSection()">
                                <i class="fas fa-plus me-2"></i> Add Section
                            </button>
                        </div>
                        
                        <hr class="my-4" style="border-color:#ede8e0;">
                        
                        <button type="submit" name="generate_exam" class="btn btn-success-custom w-100">
                            <i class="fas fa-rocket me-2"></i> Generate Exam
                        </button>
                    </form>
                </div>
                
                <!-- ===== EXISTING EXAMS ===== -->
                <div class="card-modern animate-in delay-2 mt-4">
                    <h5 class="mb-3" style="font-family:'Inter',sans-serif;font-weight:700;color:#1a2a3a;">
                        <i class="fas fa-list me-2" style="color:#8aa9c9;"></i>
                        Existing Exams
                    </h5>
                    
                    <?php if(count($exams) > 0): ?>
                        <?php foreach($exams as $exam): ?>
                            <div class="exam-card">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <div class="d-flex align-items-center gap-3 flex-wrap">
                                            <span class="exam-code"><?php echo htmlspecialchars($exam['exam_code']); ?></span>
                                            <span class="exam-title"><?php echo htmlspecialchars($exam['title']); ?></span>
                                            <span class="campus-badge"><?php echo htmlspecialchars($exam['campus'] ?? 'Tanga'); ?></span>
                                        </div>
                                        <div class="exam-details mt-1">
                                            <i class="fas fa-tag me-1"></i>
                                            <?php echo htmlspecialchars($exam['exam_type'] ?? 'Quiz'); ?>
                                            <span class="mx-2">|</span>
                                            <i class="fas fa-book me-1"></i>
                                            <?php echo htmlspecialchars($exam['subject_code'] ?? ''); ?>
                                            <span class="mx-2">|</span>
                                            <i class="far fa-calendar-alt me-1"></i>
                                            <?php echo date('d/m/Y', strtotime($exam['exam_date'])); ?>
                                            <span class="mx-2">|</span>
                                            <i class="fas fa-clock me-1"></i>
                                            <?php echo $exam['duration_minutes']; ?> min
                                            <span class="mx-2">|</span>
                                            <i class="fas fa-question-circle me-1"></i>
                                            <?php echo $exam['total_questions']; ?> questions
                                        </div>
                                        
                                        <?php if($exam['status'] == 'published'): ?>
                                        <div class="exam-link-box">
                                            <strong style="font-family:'Inter',sans-serif;font-size:12px;color:#2d8f5c;">
                                                <i class="fas fa-link me-1"></i> Student Access Link:
                                            </strong>
                                            <br>
                                            <code><?php echo "http://localhost/online_exam_system/student/verify_exam.php"; ?></code>
                                            <span class="ms-2" style="font-size:13px;">
                                                <strong>Exam Code:</strong> <span style="font-family:'Courier New',monospace;font-weight:700;color:#5b7c9e;"><?php echo htmlspecialchars($exam['exam_code']); ?></span>
                                            </span>
                                            <button class="btn-copy ms-2" onclick="copyToClipboard('<?php echo $exam['exam_code']; ?>')" title="Copy Exam Code">
                                                <i class="fas fa-copy"></i>
                                            </button>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="d-flex align-items-center gap-2 flex-wrap">
                                        <span class="status-badge status-<?php echo $exam['status'] ?? 'draft'; ?>">
                                            <?php echo ucfirst($exam['status'] ?? 'Draft'); ?>
                                        </span>
                                        
                                        <?php if(($exam['status'] ?? 'draft') == 'draft'): ?>
                                            <a href="?publish=1&id=<?php echo $exam['id']; ?>" class="btn-publish" onclick="return confirm('Publish this exam?');">
                                                <i class="fas fa-globe me-1"></i> Publish
                                            </a>
                                        <?php else: ?>
                                            <a href="?unpublish=1&id=<?php echo $exam['id']; ?>" class="btn-unpublish" onclick="return confirm('Unpublish this exam?');">
                                                <i class="fas fa-lock me-1"></i> Unpublish
                                            </a>
                                        <?php endif; ?>
                                        
                                        <a href="?preview=<?php echo $exam['id']; ?>" class="btn-preview-custom" title="Preview Exam">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        
                                        <?php if(($exam['status'] ?? 'draft') == 'draft'): ?>
                                            <a href="?delete=1&id=<?php echo $exam['id']; ?>" 
                                               class="btn-danger-custom" 
                                               onclick="return confirm('Are you sure you want to delete this exam?');">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-file-alt"></i>
                            <h5>No Exams Created</h5>
                            <p>Generate your first exam using the form above.</p>
                        </div>
                    <?php endif; ?>
                </div>
                
                <!-- ===== PREVIEW ===== -->
                <?php if ($preview_exam_id > 0 && $preview_exam): ?>
                <div class="card-modern animate-in delay-3 mt-4" id="previewSection">
                    <div class="preview-header">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h5 class="mb-0" style="font-family:'Inter',sans-serif;font-weight:700;">
                                    <i class="fas fa-eye me-2"></i> Exam Preview
                                </h5>
                                <small><?php echo htmlspecialchars($preview_exam['title']); ?> (<?php echo $preview_exam['exam_code']; ?>)</small>
                            </div>
                            <a href="generate_exam.php" class="btn btn-light btn-sm">
                                <i class="fas fa-times"></i> Close
                            </a>
                        </div>
                        <?php if($preview_exam['description']): ?>
                            <div class="exam-description mt-2">
                                <strong>General Instructions:</strong> <?php echo nl2br(htmlspecialchars($preview_exam['description'])); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-3"><strong>Campus:</strong> <?php echo $preview_exam['campus']; ?></div>
                        <div class="col-md-3"><strong>Type:</strong> <?php echo $preview_exam['exam_type']; ?></div>
                        <div class="col-md-3"><strong>Duration:</strong> <?php echo $preview_exam['duration_minutes']; ?> min</div>
                        <div class="col-md-3"><strong>Passing Score:</strong> <?php echo $preview_exam['passing_score']; ?>%</div>
                        <div class="col-md-3"><strong>Date:</strong> <?php echo date('d/m/Y', strtotime($preview_exam['exam_date'])); ?></div>
                        <div class="col-md-3"><strong>Time:</strong> <?php echo $preview_exam['start_time']; ?></div>
                        <div class="col-md-3"><strong>Questions:</strong> <?php echo count($preview_questions); ?></div>
                        <div class="col-md-3"><strong>Status:</strong> <?php echo ucfirst($preview_exam['status'] ?? 'Draft'); ?></div>
                    </div>
                    
                    <?php if(!empty($preview_sections)): ?>
                        <?php foreach($preview_sections as $section): ?>
                            <div class="preview-section-box">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <span class="section-title"><?php echo $section['section_name']; ?></span>
                                        <span class="section-marks ms-3">(<?php echo $section['num_questions']; ?> questions × <?php echo $section['marks']; ?> marks)</span>
                                    </div>
                                    <span class="badge bg-light text-dark"><?php echo $section['question_type']; ?></span>
                                </div>
                                <?php if(!empty($section['instructions'])): ?>
                                    <div class="section-instructions mt-2">
                                        <strong>Instructions:</strong> <?php echo nl2br(htmlspecialchars($section['instructions'])); ?>
                                    </div>
                                <?php endif; ?>
                                
                                <?php 
                                    $section_questions = array_filter($preview_questions, function($q) use ($section) {
                                        return $q['section_id'] == $section['id'];
                                    });
                                ?>
                                <?php foreach($section_questions as $q): ?>
                                    <div class="preview-question">
                                        <div class="d-flex justify-content-between">
                                            <div>
                                                <span class="q-number">Q<?php echo $q['question_order']; ?>.</span>
                                                <span class="q-text"><?php echo htmlspecialchars($q['question_text']); ?></span>
                                            </div>
                                            <div>
                                                <span class="q-marks"><?php echo $section['marks']; ?> mark(s)</span>
                                                <span class="badge bg-light text-dark ms-1"><?php echo $q['question_type']; ?></span>
                                            </div>
                                        </div>
                                        <div class="mt-1">
                                            <span class="q-answer">Answer: <?php echo htmlspecialchars($q['correct_answer']); ?></span>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    
                    <div class="mt-3 d-flex gap-2 flex-wrap">
                        <button class="btn btn-success-custom" onclick="alert('Exam is published!')">
                            <i class="fas fa-paper-plane me-2"></i> Publish to Students
                        </button>
                        <button class="btn btn-outline-secondary" onclick="window.print()">
                            <i class="fas fa-print me-2"></i> Print Preview
                        </button>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script>
        let sectionCount = 1;
        
        function updateTotalQuestions() {
            const inputs = document.querySelectorAll('input[name="section_questions[]"]');
            let total = 0;
            inputs.forEach(input => {
                const val = parseInt(input.value) || 0;
                total += val;
            });
            document.getElementById('totalQuestionsBadge').textContent = total + ' questions total';
        }
        
        function addSection() {
            const container = document.getElementById('sections_container');
            const firstSelect = document.querySelector('select[name="section_topic[]"]');
            const topicOptions = firstSelect ? firstSelect.innerHTML : '';
            
            const section = document.createElement('div');
            section.className = 'section-card';
            section.setAttribute('data-section-index', sectionCount);
            section.innerHTML = `
                <div class="d-flex justify-content-between align-items-center">
                    <span class="section-letter">Section ${String.fromCharCode(65 + sectionCount)}</span>
                    <button type="button" class="remove-btn" onclick="removeSection(this)">
                        <i class="fas fa-times-circle"></i>
                    </button>
                </div>
                <div class="row g-2 mt-2">
                    <div class="col-md-3">
                        <span class="section-label">Question Type</span>
                        <select name="section_type[]" class="form-select" required style="font-size:13px;">
                            <option value="MCQ">MCQ</option>
                            <option value="TRUE_FALSE">True/False</option>
                            <option value="FILL_BLANK">Fill in the Blanks</option>
                            <option value="DIAGRAM">Diagram</option>
                            <option value="MATCHING">Matching</option>
                            <option value="SHORT_ANSWER">Short Answer</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <span class="section-label">Topic/SEO</span>
                        <select name="section_topic[]" class="form-select" style="font-size:13px;">
                            ${topicOptions}
                        </select>
                    </div>
                    <div class="col-md-2">
                        <span class="section-label"># Questions</span>
                        <input type="number" name="section_questions[]" class="form-control" placeholder="e.g., 5" value="2" min="1" required style="font-size:13px;" onchange="updateTotalQuestions()">
                    </div>
                    <div class="col-md-2">
                        <span class="section-label">Marks per Q</span>
                        <input type="number" name="section_marks[]" class="form-control" placeholder="e.g., 2" value="1" min="1" style="font-size:13px;">
                    </div>
                    <div class="col-md-2">
                        <span class="section-label">Instructions</span>
                        <textarea name="section_instructions[]" class="form-control" placeholder="Section instructions..." rows="1" style="font-size:12px;resize:vertical;"></textarea>
                    </div>
                </div>
            `;
            container.appendChild(section);
            sectionCount++;
            updateTotalQuestions();
        }
        
        function removeSection(btn) {
            const section = btn.closest('.section-card');
            if (section) {
                section.remove();
                const sections = document.querySelectorAll('.section-card');
                sections.forEach((s, index) => {
                    const label = s.querySelector('.section-letter');
                    if (label) {
                        label.textContent = `Section ${String.fromCharCode(65 + index)}`;
                    }
                    s.setAttribute('data-section-index', index);
                });
                sectionCount = sections.length;
                updateTotalQuestions();
            }
        }
        
        function copyToClipboard(text) {
            navigator.clipboard.writeText(text).then(() => {
                alert('Exam Code copied to clipboard: ' + text);
            });
        }
        
        document.addEventListener('DOMContentLoaded', function() {
            updateTotalQuestions();
            
            document.addEventListener('change', function(e) {
                if (e.target.name === 'section_questions[]') {
                    updateTotalQuestions();
                }
            });
            
            document.getElementById('examForm').addEventListener('submit', function(e) {
                const sections = document.querySelectorAll('.section-card');
                const data = [];
                sections.forEach((s) => {
                    const type = s.querySelector('select[name="section_type[]"]').value;
                    const topic = s.querySelector('select[name="section_topic[]"]').value;
                    const num = s.querySelector('input[name="section_questions[]"]').value;
                    const marks = s.querySelector('input[name="section_marks[]"]').value || 1;
                    const instructions = s.querySelector('textarea[name="section_instructions[]"]').value || '';
                    data.push({
                        type: type,
                        topic_id: parseInt(topic),
                        num_questions: parseInt(num),
                        marks: parseInt(marks),
                        instructions: instructions
                    });
                });
                
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'sections_data';
                input.value = JSON.stringify(data);
                this.appendChild(input);
            });
            
            <?php if ($preview_exam_id > 0): ?>
                setTimeout(function() {
                    const previewSection = document.getElementById('previewSection');
                    if (previewSection) {
                        previewSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    }
                }, 500);
            <?php endif; ?>
        });
    </script>
</body>
</html>
