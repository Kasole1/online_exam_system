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
$active_tab = 'list'; // default tab

// ===== DELETE TOPIC =====
if (isset($_GET['delete_topic'])) {
    $topic_id = (int)$_GET['delete_topic'];
    try {
        $stmt = $pdo->prepare("DELETE FROM topics WHERE id = ? AND created_by = ?");
        $stmt->execute([$topic_id, $lecturer_id]);
        $message = '? Topic/SEO deleted successfully!';
        $messageType = 'success';
        $active_tab = 'topics';
    } catch(PDOException $e) {
        $message = '? Error: ' . $e->getMessage();
        $messageType = 'danger';
    }
}

// ===== DELETE QUESTION =====
if (isset($_GET['delete_question'])) {
    $question_id = (int)$_GET['delete_question'];
    try {
        $stmt = $pdo->prepare("DELETE FROM question_bank WHERE id = ? AND created_by = ?");
        $stmt->execute([$question_id, $lecturer_id]);
        $message = '? Question deleted successfully!';
        $messageType = 'success';
        $active_tab = 'list';
    } catch(PDOException $e) {
        $message = '? Error: ' . $e->getMessage();
        $messageType = 'danger';
    }
}

// ===== ADD TOPIC =====
if (isset($_POST['add_topic'])) {
    $topic_name = trim($_POST['topic_name']);
    $description = trim($_POST['description']);
    $seo_version = trim($_POST['seo_version'] ?? '1.0');
    
    if (!empty($topic_name)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO topics (topic_name, description, created_by, seo_version) VALUES (?, ?, ?, ?)");
            $stmt->execute([$topic_name, $description, $lecturer_id, $seo_version]);
            $message = '? Topic/SEO added successfully!';
            $messageType = 'success';
            $active_tab = 'topics';
        } catch(PDOException $e) {
            $message = '? Error: ' . $e->getMessage();
            $messageType = 'danger';
        }
    } else {
        $message = '? Please enter a topic name.';
        $messageType = 'danger';
    }
}

// ===== ADD QUESTION =====
if (isset($_POST['add_question'])) {
    $topic_id = $_POST['topic_id'];
    $question_text = $_POST['question_text'];
    $question_type = $_POST['question_type'];
    $difficulty = $_POST['difficulty'];
    $correct_answer = $_POST['correct_answer'];
    
    $options = null;
    if ($question_type == 'MCQ') {
        $options_array = [];
        for ($i = 1; $i <= 4; $i++) {
            if (!empty($_POST['option_' . $i])) {
                $options_array[] = $_POST['option_' . $i];
            }
        }
        $options = json_encode($options_array);
    }
    
    if ($question_type == 'DIAGRAM') {
        $options = json_encode(['diagram' => $_POST['diagram_description'] ?? '']);
    }
    
    if ($question_type == 'MATCHING') {
        $pairs = [];
        for ($i = 1; $i <= 4; $i++) {
            if (!empty($_POST['match_left_' . $i]) && !empty($_POST['match_right_' . $i])) {
                $pairs[] = [
                    'left' => $_POST['match_left_' . $i],
                    'right' => $_POST['match_right_' . $i]
                ];
            }
        }
        $options = json_encode(['pairs' => $pairs]);
    }
    
    try {
        $stmt = $pdo->prepare("INSERT INTO question_bank (topic_id, question_text, question_type, difficulty, options, correct_answer, created_by) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$topic_id, $question_text, $question_type, $difficulty, $options, $correct_answer, $lecturer_id]);
        $message = '? Question added successfully!';
        $messageType = 'success';
        $active_tab = 'list';
    } catch(PDOException $e) {
        $message = '? Error: ' . $e->getMessage();
        $messageType = 'danger';
    }
}

// ===== GET DATA =====
$topics = $pdo->prepare("SELECT * FROM topics WHERE created_by = ? OR created_by IS NULL ORDER BY id ASC");
$topics->execute([$lecturer_id]);
$topics = $topics->fetchAll();

$questions = $pdo->prepare("
    SELECT q.*, t.topic_name, t.seo_version 
    FROM question_bank q 
    LEFT JOIN topics t ON q.topic_id = t.id 
    WHERE q.created_by = ? 
    ORDER BY q.question_type, t.id ASC, q.id ASC
");
$questions->execute([$lecturer_id]);
$questions = $questions->fetchAll();

// Group questions by type
$grouped_questions = [];
foreach ($questions as $q) {
    $type = $q['question_type'];
    if (!isset($grouped_questions[$type])) {
        $grouped_questions[$type] = [];
    }
    $grouped_questions[$type][] = $q;
}

$countMCQ = count($grouped_questions['MCQ'] ?? []);
$countTF = count($grouped_questions['TRUE_FALSE'] ?? []);
$countFill = count($grouped_questions['FILL_BLANK'] ?? []);
$countDiagram = count($grouped_questions['DIAGRAM'] ?? []);
$countMatching = count($grouped_questions['MATCHING'] ?? []);
$countShort = count($grouped_questions['SHORT_ANSWER'] ?? []);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Question Bank - TPSC</title>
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
        
        .card-modern {
            border: none;
            border-radius: 18px;
            box-shadow: 0 4px 25px rgba(44,62,80,0.06);
            background: #ffffff;
            border: 1px solid rgba(232,213,181,0.2);
            padding: 20px;
        }
        
        .tab-custom .nav-link {
            border: none;
            padding: 12px 24px;
            border-radius: 12px;
            font-weight: 500;
            color: #8aa9c9;
            transition: all 0.3s ease;
            font-size: 14px;
            font-family: 'Inter', sans-serif;
        }
        .tab-custom .nav-link:hover { background: #f8f5f0; color: #5b7c9e; }
        .tab-custom .nav-link.active {
            background: linear-gradient(135deg, #5b7c9e, #8aa9c9);
            color: #fff;
            box-shadow: 0 4px 15px rgba(91,124,158,0.25);
        }
        .tab-custom .nav-link i { margin-right: 8px; }
        
        .form-control, .form-select {
            border-radius: 12px;
            padding: 12px 16px;
            border: 2px solid #ede8e0;
            transition: all 0.3s ease;
            font-size: 14px;
            background: #fcfaf8;
            font-family: 'Times New Roman', Times, serif;
        }
        .form-control:focus, .form-select:focus { border-color: #8aa9c9; box-shadow: 0 0 0 4px rgba(138,169,201,0.12); background: #fff; }
        .form-label { font-weight: 600; color: #4a5a6a; font-size: 14px; font-family: 'Inter', sans-serif; }
        
        .btn-primary-custom {
            background: linear-gradient(135deg, #5b7c9e, #8aa9c9);
            border: none;
            padding: 12px 30px;
            border-radius: 12px;
            font-weight: 600;
            color: #fff;
            transition: all 0.3s ease;
            font-family: 'Inter', sans-serif;
        }
        .btn-primary-custom:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(91,124,158,0.3); color: #fff; }
        
        .btn-success-custom {
            background: linear-gradient(135deg, #2d8f5c, #3daf7c);
            border: none;
            padding: 10px 24px;
            border-radius: 12px;
            font-weight: 600;
            color: #fff;
            transition: all 0.3s ease;
            font-family: 'Inter', sans-serif;
        }
        .btn-success-custom:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(45,143,92,0.3); color: #fff; }
        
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
        
        .badge-type {
            font-size: 11px;
            padding: 4px 14px;
            border-radius: 20px;
            font-weight: 600;
            font-family: 'Inter', sans-serif;
        }
        .badge-mcq { background: #e3edf5; color: #5b7c9e; }
        .badge-tf { background: #f5e8e3; color: #c97a5a; }
        .badge-fill { background: #e3f5ed; color: #5a9e7c; }
        .badge-diagram { background: #f5f0e3; color: #c9b85a; }
        .badge-matching { background: #f0e3f5; color: #8a5ac9; }
        .badge-short { background: #e3f0f5; color: #5a8ac9; }
        .badge-easy { background: #e3f5ed; color: #5a9e7c; }
        .badge-fair { background: #f5f0e3; color: #c9b85a; }
        .badge-difficult { background: #f5e8e3; color: #c97a5a; }
        
        .question-card {
            border: 1px solid #ede8e0;
            border-radius: 12px;
            padding: 15px 20px;
            margin-bottom: 10px;
            background: #fff;
            transition: all 0.3s ease;
        }
        .question-card:hover { border-color: #8aa9c9; box-shadow: 0 4px 20px rgba(138,169,201,0.08); transform: translateX(4px); }
        
        .topic-list-item {
            border-left: 4px solid #2d8f5c;
            background: #fff;
            border-radius: 10px;
            padding: 10px 16px;
            margin-bottom: 6px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.03);
            transition: all 0.3s ease;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .topic-list-item:hover { background: #fcfaf8; transform: translateX(3px); }
        .topic-list-item .topic-number { font-weight: 700; color: #8aa9c9; font-size: 14px; min-width: 30px; font-family: 'Inter', sans-serif; }
        .topic-list-item .topic-name { font-weight: 600; color: #2c3e50; font-size: 14px; flex: 1; }
        .topic-list-item .topic-version { 
            font-size: 11px; 
            color: #d4af37; 
            background: #fef9e7; 
            padding: 2px 10px; 
            border-radius: 12px;
            font-family: 'Inter', sans-serif;
            font-weight: 600;
            margin: 0 8px;
        }
        .topic-list-item .topic-date { font-size: 11px; color: #c9b85a; background: #f5f0e3; padding: 2px 10px; border-radius: 20px; white-space: nowrap; margin: 0 10px; font-family: 'Inter', sans-serif; }
        
        .topics-scroll { max-height: 350px; overflow-y: auto; padding-right: 5px; }
        .topics-scroll::-webkit-scrollbar { width: 4px; }
        .topics-scroll::-webkit-scrollbar-track { background: #f5f0eb; border-radius: 10px; }
        .topics-scroll::-webkit-scrollbar-thumb { background: #8aa9c9; border-radius: 10px; }
        
        .empty-state { text-align: center; padding: 40px 20px; }
        .empty-state i { font-size: 50px; color: #ede8e0; margin-bottom: 15px; }
        .empty-state h5 { color: #4a5a6a; font-weight: 600; font-family: 'Inter', sans-serif; }
        .empty-state p { color: #a8b5c0; font-size: 14px; }
        
        .mcq-options-box {
            background: #fcfaf8;
            border-radius: 14px;
            padding: 18px;
            border: 2px dashed #ede8e0;
        }
        
        .stats-bar { display: flex; gap: 10px; flex-wrap: wrap; }
        .stats-bar .stat-item {
            background: #fcfaf8;
            padding: 6px 16px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 500;
            color: #4a5a6a;
            border: 1px solid #ede8e0;
            font-family: 'Inter', sans-serif;
        }
        .stats-bar .stat-item .num { font-weight: 700; color: #2c3e50; }
        
        .matching-pairs { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
        .matching-pairs .pair-item { display: flex; gap: 10px; align-items: center; }
        .matching-pairs .pair-item input { flex: 1; }
        
        .type-group-header {
            background: #f8f6f2;
            padding: 10px 18px;
            border-radius: 10px;
            margin: 15px 0 10px 0;
            border-left: 4px solid #8aa9c9;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .type-group-header .type-title {
            font-family: 'Inter', sans-serif;
            font-weight: 700;
            color: #1a2a3a;
            font-size: 16px;
        }
        
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .animate-in { animation: fadeInUp 0.5s ease forwards; }
        .delay-1 { animation-delay: 0.05s; opacity: 0; }
        .delay-2 { animation-delay: 0.1s; opacity: 0; }
        
        .btn-warning-custom {
            background: linear-gradient(135deg, #f39c12, #e67e22);
            border: none;
            padding: 4px 12px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 600;
            color: #fff;
            transition: all 0.3s ease;
            font-family: 'Inter', sans-serif;
        }
        .btn-warning-custom:hover { transform: scale(1.05); color: #fff; }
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
                    <a href="question_bank.php" class="nav-link active"><i class="fas fa-database me-3"></i>Question Bank</a>
                    <a href="generate_exam.php" class="nav-link"><i class="fas fa-file-alt me-3"></i>Generate Exam</a>
                    <a href="results_attendance.php" class="nav-link"><i class="fas fa-chart-bar me-3"></i>Results</a>
                    <a href="results_attendance.php" class="nav-link"><i class="fas fa-users me-3"></i>Attendance</a>
                    <hr class="mx-3 my-3" style="border-color: rgba(232,213,181,0.08);">
                    <a href="../auth/logout.php" class="nav-link"><i class="fas fa-sign-out-alt me-3"></i>Logout</a>
                </div>
                <div class="text-center footer-text py-3">ICT - TPSC Tanga</div>
            </div>
            
            <!-- Main Content -->
            <div class="col-md-10 main-content">
                <!-- Page Header -->
                <div class="d-flex justify-content-between align-items-center mb-4 animate-in">
                    <div>
                        <h2 class="page-title"><i class="fas fa-database me-2 text-primary"></i>Question <span>Bank</span></h2>
                        <p class="page-subtitle">Create and manage your questions</p>
                    </div>
                    <div>
                        <span class="badge bg-light text-dark px-4 py-2 rounded-pill border">
                            <i class="fas fa-question-circle me-2" style="color:#8aa9c9;"></i>
                            <?php echo count($questions); ?> Questions
                        </span>
                    </div>
                </div>
                
                <!-- Alert Messages -->
                <?php if ($message): ?>
                <div class="alert alert-<?php echo $messageType == 'success' ? 'success' : 'danger'; ?> alert-dismissible fade show animate-in" role="alert" style="border-radius:14px;border:none;">
                    <i class="fas fa-<?php echo $messageType == 'success' ? 'check-circle' : 'exclamation-circle'; ?> me-2"></i>
                    <?php echo $message; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>
                
                <!-- Tabs -->
                <div class="card-modern p-3 animate-in delay-1">
                    <ul class="nav nav-tabs tab-custom border-0" id="myTab" role="tablist">
                        <li class="nav-item">
                            <a class="nav-link <?php echo $active_tab == 'add' ? 'active' : ''; ?>" id="add-tab" data-bs-toggle="tab" href="#add" role="tab">
                                <i class="fas fa-plus-circle"></i> Add Question
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo $active_tab == 'topics' ? 'active' : ''; ?>" id="topics-tab" data-bs-toggle="tab" href="#topics" role="tab">
                                <i class="fas fa-tags"></i> Topics/SEO
                                <span class="badge bg-light text-dark ms-1 rounded-pill"><?php echo count($topics); ?></span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo $active_tab == 'list' ? 'active' : ''; ?>" id="list-tab" data-bs-toggle="tab" href="#list" role="tab">
                                <i class="fas fa-list"></i> All Questions
                                <span class="badge bg-light text-dark ms-1 rounded-pill"><?php echo count($questions); ?></span>
                            </a>
                        </li>
                    </ul>
                    
                    <div class="tab-content mt-4">
                        <!-- TAB 1: ADD QUESTION -->
                        <div class="tab-pane fade <?php echo $active_tab == 'add' ? 'show active' : ''; ?>" id="add" role="tabpanel">
                            <div class="row">
                                <div class="col-lg-10 mx-auto">
                                    <h5 class="mb-4"><i class="fas fa-pen-fancy me-2" style="color:#d4af37;"></i>Fill Question Details</h5>
                                    <form method="POST">
                                        <div class="row g-3">
                                            <div class="col-md-6">
                                                <label class="form-label">Topic/SEO <span class="text-danger">*</span></label>
                                                <select name="topic_id" class="form-select" required>
                                                    <option value="">-- Select Topic --</option>
                                                    <?php foreach($topics as $topic): ?>
                                                        <option value="<?php echo $topic['id']; ?>"><?php echo htmlspecialchars($topic['topic_name']); ?> (SEO <?php echo htmlspecialchars($topic['seo_version'] ?? '1.0'); ?>)</option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label">Question Type <span class="text-danger">*</span></label>
                                                <select name="question_type" class="form-select" id="question_type" required>
                                                    <option value="MCQ">Multiple Choice (MCQ)</option>
                                                    <option value="TRUE_FALSE">True / False</option>
                                                    <option value="FILL_BLANK">Fill in the Blanks</option>
                                                    <option value="DIAGRAM">Diagram / Labels</option>
                                                    <option value="MATCHING">Matching Items</option>
                                                    <option value="SHORT_ANSWER">Short Answer</option>
                                                </select>
                                            </div>
                                            <div class="col-12">
                                                <label class="form-label">Question <span class="text-danger">*</span></label>
                                                <textarea name="question_text" class="form-control" rows="3" placeholder="Enter your question here..." required></textarea>
                                            </div>
                                        </div>
                                        
                                        <!-- MCQ Options -->
                                        <div id="mcq_options" class="mcq-options-box mt-3">
                                            <label class="form-label">MCQ Options <span class="text-danger">*</span></label>
                                            <div class="row g-2">
                                                <div class="col-md-6">
                                                    <div class="input-group">
                                                        <span class="input-group-text" style="background:#e3edf5;border-color:#ede8e0;color:#5b7c9e;font-weight:600;font-family:'Inter',sans-serif;">A</span>
                                                        <input type="text" name="option_1" class="form-control" placeholder="Option A">
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="input-group">
                                                        <span class="input-group-text" style="background:#e3edf5;border-color:#ede8e0;color:#5b7c9e;font-weight:600;font-family:'Inter',sans-serif;">B</span>
                                                        <input type="text" name="option_2" class="form-control" placeholder="Option B">
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="input-group">
                                                        <span class="input-group-text" style="background:#e3edf5;border-color:#ede8e0;color:#5b7c9e;font-weight:600;font-family:'Inter',sans-serif;">C</span>
                                                        <input type="text" name="option_3" class="form-control" placeholder="Option C">
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="input-group">
                                                        <span class="input-group-text" style="background:#e3edf5;border-color:#ede8e0;color:#5b7c9e;font-weight:600;font-family:'Inter',sans-serif;">D</span>
                                                        <input type="text" name="option_4" class="form-control" placeholder="Option D">
                                                    </div>
                                                </div>
                                            </div>
                                            <small class="text-muted" style="font-size:12px;">Enter all 4 options for MCQ questions</small>
                                        </div>
                                        
                                        <!-- Diagram Options -->
                                        <div id="diagram_options" class="mcq-options-box mt-3" style="display:none;">
                                            <label class="form-label">Diagram Description <span class="text-danger">*</span></label>
                                            <textarea name="diagram_description" class="form-control" rows="3" placeholder="Describe the diagram or enter image path..."></textarea>
                                            <small class="text-muted" style="font-size:12px;">Describe what students need to label or identify</small>
                                        </div>
                                        
                                        <!-- Matching Options -->
                                        <div id="matching_options" class="mcq-options-box mt-3" style="display:none;">
                                            <label class="form-label">Matching Pairs <span class="text-danger">*</span></label>
                                            <div class="matching-pairs">
                                                <div class="pair-item">
                                                    <input type="text" name="match_left_1" class="form-control" placeholder="Left item 1">
                                                    <span style="font-weight:bold;color:#8aa9c9;font-family:'Inter',sans-serif;">?</span>
                                                    <input type="text" name="match_right_1" class="form-control" placeholder="Right item 1">
                                                </div>
                                                <div class="pair-item">
                                                    <input type="text" name="match_left_2" class="form-control" placeholder="Left item 2">
                                                    <span style="font-weight:bold;color:#8aa9c9;font-family:'Inter',sans-serif;">?</span>
                                                    <input type="text" name="match_right_2" class="form-control" placeholder="Right item 2">
                                                </div>
                                                <div class="pair-item">
                                                    <input type="text" name="match_left_3" class="form-control" placeholder="Left item 3">
                                                    <span style="font-weight:bold;color:#8aa9c9;font-family:'Inter',sans-serif;">?</span>
                                                    <input type="text" name="match_right_3" class="form-control" placeholder="Right item 3">
                                                </div>
                                                <div class="pair-item">
                                                    <input type="text" name="match_left_4" class="form-control" placeholder="Left item 4">
                                                    <span style="font-weight:bold;color:#8aa9c9;font-family:'Inter',sans-serif;">?</span>
                                                    <input type="text" name="match_right_4" class="form-control" placeholder="Right item 4">
                                                </div>
                                            </div>
                                            <small class="text-muted" style="font-size:12px;">Enter matching pairs (left ? right)</small>
                                        </div>
                                        
                                        <div class="row g-3 mt-2">
                                            <div class="col-md-6">
                                                <label class="form-label">Difficulty Level <span class="text-danger">*</span></label>
                                                <select name="difficulty" class="form-select" required>
                                                    <option value="easy">Easy</option>
                                                    <option value="fair" selected>Fair</option>
                                                    <option value="difficult">Difficult</option>
                                                </select>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label">Correct Answer <span class="text-danger">*</span></label>
                                                <input type="text" name="correct_answer" class="form-control" placeholder="Enter the correct answer" required>
                                            </div>
                                        </div>
                                        
                                        <button type="submit" name="add_question" class="btn btn-primary-custom mt-4 w-100">
                                            <i class="fas fa-save me-2"></i> Save Question
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                        
                        <!-- TAB 2: TOPICS/SEO -->
                        <div class="tab-pane fade <?php echo $active_tab == 'topics' ? 'show active' : ''; ?>" id="topics" role="tabpanel">
                            <div class="row">
                                <div class="col-lg-6 mx-auto">
                                    <h5 class="mb-4"><i class="fas fa-plus-circle me-2" style="color:#2d8f5c;"></i>Add New Topic/SEO</h5>
                                    
                                    <form method="POST" class="row g-3">
                                        <div class="col-md-5">
                                            <input type="text" name="topic_name" class="form-control" placeholder="Topic/SEO Name" required>
                                        </div>
                                        <div class="col-md-3">
                                            <input type="text" name="seo_version" class="form-control" placeholder="e.g., 1.0, 1.2" value="1.0">
                                        </div>
                                        <div class="col-md-4">
                                            <button type="submit" name="add_topic" class="btn btn-success-custom w-100">
                                                <i class="fas fa-plus me-2"></i> Add Topic
                                            </button>
                                        </div>
                                        <div class="col-12">
                                            <input type="text" name="description" class="form-control" placeholder="Description (optional)">
                                        </div>
                                    </form>
                                    
                                    <hr class="my-4" style="border-color:#ede8e0;">
                                    
                                    <h6 class="mb-3"><i class="fas fa-list me-2" style="color:#d4af37;"></i>Topics/SEO List (<?php echo count($topics); ?>)</h6>
                                    
                                    <div class="topics-scroll">
                                        <?php if(count($topics) > 0): ?>
                                            <?php $counter = 1; foreach($topics as $topic): ?>
                                                <div class="topic-list-item">
                                                    <div style="display:flex;align-items:center;flex:1;gap:12px;">
                                                        <span class="topic-number">#<?php echo $counter++; ?></span>
                                                        <div>
                                                            <div class="topic-name"><?php echo htmlspecialchars($topic['topic_name']); ?></div>
                                                            <?php if(!empty($topic['description'])): ?>
                                                                <div class="topic-desc" style="font-size:12px;color:#a8b5c0;"><?php echo htmlspecialchars($topic['description']); ?></div>
                                                            <?php endif; ?>
                                                        </div>
                                                        <span class="topic-version">SEO <?php echo htmlspecialchars($topic['seo_version'] ?? '1.0'); ?></span>
                                                    </div>
                                                    <span class="topic-date">
                                                        <i class="far fa-calendar-alt me-1"></i>
                                                        <?php 
                                                            if (isset($topic['created_at']) && !empty($topic['created_at']) && $topic['created_at'] != '0000-00-00 00:00:00') {
                                                                echo date('d/m/Y', strtotime($topic['created_at']));
                                                            } else {
                                                                echo date('d/m/Y');
                                                            }
                                                        ?>
                                                    </span>
                                                    <a href="?delete_topic=<?php echo $topic['id']; ?>" 
                                                       class="btn btn-danger-custom" 
                                                       onclick="return confirm('Are you sure you want to delete this topic? All related questions will also be deleted.');">
                                                        <i class="fas fa-trash"></i>
                                                    </a>
                                                </div>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <div class="empty-state">
                                                <i class="fas fa-tags"></i>
                                                <h5>No Topics Added</h5>
                                                <p>Start by adding a new topic/SEO above.</p>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- TAB 3: ALL QUESTIONS -->
                        <div class="tab-pane fade <?php echo $active_tab == 'list' ? 'show active' : ''; ?>" id="list" role="tabpanel">
                            <div class="stats-bar mb-4">
                                <span class="stat-item"><i class="fas fa-list-ul" style="color:#5b7c9e;"></i> Total: <span class="num"><?php echo count($questions); ?></span></span>
                                <span class="stat-item"><span class="badge badge-type badge-mcq">MCQ</span> <span class="num"><?php echo $countMCQ; ?></span></span>
                                <span class="stat-item"><span class="badge badge-type badge-tf">T/F</span> <span class="num"><?php echo $countTF; ?></span></span>
                                <span class="stat-item"><span class="badge badge-type badge-fill">Fill</span> <span class="num"><?php echo $countFill; ?></span></span>
                                <span class="stat-item"><span class="badge badge-type badge-diagram">Diagram</span> <span class="num"><?php echo $countDiagram; ?></span></span>
                                <span class="stat-item"><span class="badge badge-type badge-matching">Match</span> <span class="num"><?php echo $countMatching; ?></span></span>
                                <span class="stat-item"><span class="badge badge-type badge-short">Short</span> <span class="num"><?php echo $countShort; ?></span></span>
                            </div>
                            
                            <?php if(count($questions) > 0): ?>
                                <?php 
                                $type_labels = [
                                    'MCQ' => 'Multiple Choice (MCQ)',
                                    'TRUE_FALSE' => 'True / False',
                                    'FILL_BLANK' => 'Fill in the Blanks',
                                    'DIAGRAM' => 'Diagram / Labels',
                                    'MATCHING' => 'Matching Items',
                                    'SHORT_ANSWER' => 'Short Answer'
                                ];
                                $type_icons = [
                                    'MCQ' => 'fa-check-circle',
                                    'TRUE_FALSE' => 'fa-check',
                                    'FILL_BLANK' => 'fa-edit',
                                    'DIAGRAM' => 'fa-image',
                                    'MATCHING' => 'fa-link',
                                    'SHORT_ANSWER' => 'fa-pen'
                                ];
                                $type_colors = [
                                    'MCQ' => 'badge-mcq',
                                    'TRUE_FALSE' => 'badge-tf',
                                    'FILL_BLANK' => 'badge-fill',
                                    'DIAGRAM' => 'badge-diagram',
                                    'MATCHING' => 'badge-matching',
                                    'SHORT_ANSWER' => 'badge-short'
                                ];
                                ?>
                                
                                <?php foreach($grouped_questions as $type => $q_list): ?>
                                    <div class="type-group-header">
                                        <span class="type-title">
                                            <i class="fas <?php echo $type_icons[$type] ?? 'fa-question'; ?> me-2"></i>
                                            <?php echo $type_labels[$type] ?? $type; ?>
                                            <span class="badge bg-light text-dark ms-2"><?php echo count($q_list); ?></span>
                                        </span>
                                    </div>
                                    
                                    <?php foreach($q_list as $q): ?>
                                        <div class="question-card">
                                            <div class="d-flex justify-content-between align-items-start">
                                                <div class="flex-grow-1">
                                                    <div class="d-flex align-items-center gap-2 mb-1 flex-wrap">
                                                        <span class="badge badge-type <?php echo $type_colors[$q['question_type']] ?? 'badge-mcq'; ?>">
                                                            <?php echo $q['question_type']; ?>
                                                        </span>
                                                        <span class="badge badge-<?php echo $q['difficulty']; ?>">
                                                            <?php echo ucfirst($q['difficulty']); ?>
                                                        </span>
                                                        <span class="text-muted small">
                                                            <i class="fas fa-tag me-1"></i>
                                                            <?php echo htmlspecialchars($q['topic_name'] ?? 'No Topic'); ?>
                                                        </span>
                                                        <?php if(!empty($q['seo_version'])): ?>
                                                            <span class="text-muted small">
                                                                <i class="fas fa-hashtag me-1"></i>
                                                                SEO <?php echo htmlspecialchars($q['seo_version']); ?>
                                                            </span>
                                                        <?php endif; ?>
                                                    </div>
                                                    <div class="mb-1" style="font-weight:500;color:#2c3e50;"><?php echo htmlspecialchars($q['question_text']); ?></div>
                                                    <div style="color:#5a9e7c;font-size:14px;">
                                                        <strong>Answer:</strong> <?php echo htmlspecialchars($q['correct_answer']); ?>
                                                    </div>
                                                    <?php if($q['options']): ?>
                                                        <?php 
                                                            $opts = json_decode($q['options'], true);
                                                            if($opts && $q['question_type'] == 'MCQ'): 
                                                        ?>
                                                            <div class="text-muted small mt-1">Options: <?php echo implode(' | ', $opts); ?></div>
                                                        <?php elseif($opts && isset($opts['diagram'])): ?>
                                                            <div class="text-muted small mt-1"><i class="fas fa-image me-1"></i><?php echo htmlspecialchars($opts['diagram']); ?></div>
                                                        <?php elseif($opts && isset($opts['pairs'])): ?>
                                                            <div class="text-muted small mt-1">
                                                                <?php foreach($opts['pairs'] as $pair): ?>
                                                                    <span class="badge bg-light me-1"><?php echo htmlspecialchars($pair['left']); ?> ? <?php echo htmlspecialchars($pair['right']); ?></span>
                                                                <?php endforeach; ?>
                                                            </div>
                                                        <?php endif; ?>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="d-flex align-items-center gap-2 ms-3">
                                                    <button class="btn btn-warning-custom" onclick="editQuestion(<?php echo $q['id']; ?>)">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    <a href="?delete_question=<?php echo $q['id']; ?>" 
                                                       class="btn btn-danger-custom" 
                                                       onclick="return confirm('Are you sure you want to delete this question?');">
                                                        <i class="fas fa-trash"></i>
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="empty-state">
                                    <i class="fas fa-question-circle"></i>
                                    <h5>No Questions Added</h5>
                                    <p>Start by adding your first question in the "Add Question" tab.</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- ===== EDIT QUESTION MODAL ===== -->
    <div class="modal fade" id="editModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-edit me-2" style="color:#f39c12;"></i>Edit Question</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="question_id" id="edit_question_id">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Topic/SEO <span class="text-danger">*</span></label>
                                <select name="topic_id" id="edit_topic_id" class="form-select" required>
                                    <option value="">-- Select Topic --</option>
                                    <?php foreach($topics as $topic): ?>
                                        <option value="<?php echo $topic['id']; ?>"><?php echo htmlspecialchars($topic['topic_name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Question Type <span class="text-danger">*</span></label>
                                <select name="question_type" id="edit_question_type" class="form-select" required>
                                    <option value="MCQ">Multiple Choice (MCQ)</option>
                                    <option value="TRUE_FALSE">True / False</option>
                                    <option value="FILL_BLANK">Fill in the Blanks</option>
                                    <option value="DIAGRAM">Diagram / Labels</option>
                                    <option value="MATCHING">Matching Items</option>
                                    <option value="SHORT_ANSWER">Short Answer</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Question <span class="text-danger">*</span></label>
                                <textarea name="question_text" id="edit_question_text" class="form-control" rows="3" required></textarea>
                            </div>
                        </div>
                        
                        <div class="mt-3 p-3 bg-light rounded-3" id="edit_mcq_options">
                            <label class="form-label">MCQ Options <span class="text-danger">*</span></label>
                            <div class="row g-2">
                                <div class="col-md-6">
                                    <div class="input-group">
                                        <span class="input-group-text" style="background:#e3edf5;border-color:#ede8e0;color:#5b7c9e;font-weight:600;font-family:'Inter',sans-serif;">A</span>
                                        <input type="text" name="option_1" id="edit_option_1" class="form-control" placeholder="Option A">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="input-group">
                                        <span class="input-group-text" style="background:#e3edf5;border-color:#ede8e0;color:#5b7c9e;font-weight:600;font-family:'Inter',sans-serif;">B</span>
                                        <input type="text" name="option_2" id="edit_option_2" class="form-control" placeholder="Option B">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="input-group">
                                        <span class="input-group-text" style="background:#e3edf5;border-color:#ede8e0;color:#5b7c9e;font-weight:600;font-family:'Inter',sans-serif;">C</span>
                                        <input type="text" name="option_3" id="edit_option_3" class="form-control" placeholder="Option C">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="input-group">
                                        <span class="input-group-text" style="background:#e3edf5;border-color:#ede8e0;color:#5b7c9e;font-weight:600;font-family:'Inter',sans-serif;">D</span>
                                        <input type="text" name="option_4" id="edit_option_4" class="form-control" placeholder="Option D">
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row g-3 mt-2">
                            <div class="col-md-6">
                                <label class="form-label">Difficulty Level <span class="text-danger">*</span></label>
                                <select name="difficulty" id="edit_difficulty" class="form-select" required>
                                    <option value="easy">Easy</option>
                                    <option value="fair" selected>Fair</option>
                                    <option value="difficult">Difficult</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Correct Answer <span class="text-danger">*</span></label>
                                <input type="text" name="correct_answer" id="edit_correct_answer" class="form-control" placeholder="Enter the correct answer" required>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="edit_question" class="btn btn-warning-custom">
                            <i class="fas fa-save me-2"></i> Update Question
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Show/hide options based on question type
        document.getElementById('question_type').addEventListener('change', function() {
            const mcqOptions = document.getElementById('mcq_options');
            const diagramOptions = document.getElementById('diagram_options');
            const matchingOptions = document.getElementById('matching_options');
            
            mcqOptions.style.display = 'none';
            diagramOptions.style.display = 'none';
            matchingOptions.style.display = 'none';
            
            if (this.value === 'MCQ') mcqOptions.style.display = 'block';
            else if (this.value === 'DIAGRAM') diagramOptions.style.display = 'block';
            else if (this.value === 'MATCHING') matchingOptions.style.display = 'block';
        });
        
        // Edit Question Function
        function editQuestion(id) {
            fetch('get_question.php?id=' + id)
                .then(response => response.json())
                .then(data => {
                    document.getElementById('edit_question_id').value = data.id;
                    document.getElementById('edit_topic_id').value = data.topic_id;
                    document.getElementById('edit_question_type').value = data.question_type;
                    document.getElementById('edit_question_text').value = data.question_text;
                    document.getElementById('edit_difficulty').value = data.difficulty;
                    document.getElementById('edit_correct_answer').value = data.correct_answer;
                    
                    if (data.question_type === 'MCQ' && data.options) {
                        const opts = JSON.parse(data.options);
                        document.getElementById('edit_option_1').value = opts[0] || '';
                        document.getElementById('edit_option_2').value = opts[1] || '';
                        document.getElementById('edit_option_3').value = opts[2] || '';
                        document.getElementById('edit_option_4').value = opts[3] || '';
                        document.getElementById('edit_mcq_options').style.display = 'block';
                    } else {
                        document.getElementById('edit_mcq_options').style.display = 'none';
                    }
                    
                    new bootstrap.Modal(document.getElementById('editModal')).show();
                })
                .catch(error => {
                    alert('Error loading question data: ' + error);
                });
        }
    </script>
</body>
</html>
