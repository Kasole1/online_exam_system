<?php
session_start();
session_unset();
session_destroy();
session_start();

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

$error = '';

// DEBUG: Show all exams
$debug_exams = $pdo->query("SELECT id, exam_code, title, status FROM exams")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $exam_code = trim($_POST['exam_code']);
    
    // FIXED: Remove status check for testing
    $stmt = $pdo->prepare("SELECT * FROM exams WHERE exam_code = ?");
    $stmt->execute([$exam_code]);
    $exam = $stmt->fetch();
    
    if ($exam) {
        $_SESSION['exam_id'] = $exam['id'];
        $_SESSION['exam_code'] = $exam['exam_code'];
        header('Location: student_login.php');
        exit;
    } else {
        $error = '❌ Invalid Exam Code. Please check with your lecturer.';
    }
}

// Get available exam codes for display
$exams = $pdo->query("SELECT exam_code, title, status FROM exams ORDER BY id DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Exam - TPSC</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        * { font-family: 'Times New Roman', Times, serif; }
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .verify-box {
            background: rgba(255,255,255,0.95);
            border-radius: 24px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            padding: 45px;
            max-width: 500px;
            width: 100%;
            backdrop-filter: blur(10px);
        }
        .verify-box .logo { font-family: 'Inter', sans-serif; font-weight: 800; font-size: 28px; color: #1a2a3a; text-align:center; }
        .verify-box .logo span { color: #667eea; }
        .verify-box .sub { color: #a8b5c0; font-size: 14px; text-align:center; }
        .verify-box input {
            width: 100%;
            padding: 14px 18px;
            border: 2px solid #ede8e0;
            border-radius: 12px;
            font-size: 16px;
            text-align: center;
            letter-spacing: 2px;
            font-weight: 600;
            font-family: 'Inter', sans-serif;
            transition: all 0.3s ease;
        }
        .verify-box input:focus { border-color: #667eea; box-shadow: 0 0 0 4px rgba(102,126,234,0.12); outline: none; }
        .verify-box .btn-primary-custom {
            background: linear-gradient(135deg, #667eea, #764ba2);
            border: none;
            padding: 14px;
            border-radius: 12px;
            font-weight: 600;
            color: #fff;
            width: 100%;
            font-family: 'Inter', sans-serif;
            font-size: 16px;
            transition: all 0.3s ease;
        }
        .verify-box .btn-primary-custom:hover { transform: translateY(-2px); box-shadow: 0 8px 30px rgba(102,126,234,0.35); }
        .verify-box .error { color: #e74c3c; background: #fdedec; padding: 12px; border-radius: 10px; margin-bottom: 15px; font-family: 'Inter', sans-serif; }
        .verify-box .institution { font-size: 12px; color: #a8b5c0; letter-spacing: 1px; text-align:center; }
        
        .exam-list {
            background: #f8f6f2;
            border-radius: 10px;
            padding: 10px 15px;
            margin-top: 15px;
            font-size: 13px;
        }
        .exam-list .exam-item {
            display: flex;
            justify-content: space-between;
            padding: 4px 0;
            border-bottom: 1px solid #ede8e0;
        }
        .exam-list .exam-item:last-child { border-bottom: none; }
        .exam-list .status-badge { font-size: 11px; padding: 2px 10px; border-radius: 12px; }
        .status-draft { background: #fef9e7; color: #c9b85a; }
        .status-published { background: #eafaf1; color: #2d8f5c; }
    </style>
</head>
<body>
    <div class="verify-box">
        <div class="logo">TPSC<span>Exam</span></div>
        <p class="institution">TANZANIA PUBLIC SERVICE COLLEGE</p>
        <hr>
        <h5 style="font-family:'Inter',sans-serif;font-weight:700;color:#1a2a3a;text-align:center;">🔑 Enter Exam Code</h5>
        <p class="sub">Enter the exam code provided by your lecturer</p>
        
        <?php if($error): ?>
            <div class="error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <input type="text" name="exam_code" placeholder="e.g., EXAM-20250621-AB12" required>
            <button type="submit" class="btn-primary-custom mt-3">
                <i class="fas fa-check-circle me-2"></i> Verify Exam
            </button>
        </form>
        
        <!-- Available Exams (Debug) -->
        <div class="exam-list">
            <strong style="font-family:'Inter',sans-serif;font-size:12px;">📋 Available Exams:</strong>
            <?php if(count($exams) > 0): ?>
                <?php foreach($exams as $e): ?>
                    <div class="exam-item">
                        <span><code><?php echo htmlspecialchars($e['exam_code']); ?></code> - <?php echo htmlspecialchars($e['title']); ?></span>
                        <span class="status-badge status-<?php echo $e['status']; ?>"><?php echo ucfirst($e['status']); ?></span>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p class="text-muted text-center mt-2">No exams found. Please create and publish an exam first.</p>
            <?php endif; ?>
        </div>
        
        <p class="mt-3 text-muted text-center" style="font-size:12px;">Contact your lecturer if you don't have an exam code</p>
    </div>
</body>
</html>
