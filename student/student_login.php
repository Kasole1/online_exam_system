<?php
session_start();
if (!isset($_SESSION['exam_id'])) {
    header('Location: verify_exam.php');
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

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $full_name = trim($_POST['full_name']);
    $reg_no = trim($_POST['reg_no']);
    $email = trim($_POST['email']);
    
    if (empty($full_name) || empty($reg_no) || empty($email)) {
        $error = '❌ Please fill in all fields.';
    } else {
        // ===== FIX: Check if student exists by email OR reg_no =====
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? OR reg_no = ?");
        $stmt->execute([$email, $reg_no]);
        $student = $stmt->fetch();
        
        if ($student) {
            // Student exists - use existing account
            $student_id = $student['id'];
            $student_name = $student['full_name'];
            
            // Update name if different
            if ($student['full_name'] != $full_name) {
                $stmt = $pdo->prepare("UPDATE users SET full_name = ? WHERE id = ?");
                $stmt->execute([$full_name, $student_id]);
                $student_name = $full_name;
            }
            
            // Update reg_no if different
            if ($student['reg_no'] != $reg_no) {
                $stmt = $pdo->prepare("UPDATE users SET reg_no = ? WHERE id = ?");
                $stmt->execute([$reg_no, $student_id]);
            }
        } else {
            // Create new student account
            $stmt = $pdo->prepare("INSERT INTO users (full_name, email, reg_no, password, role) VALUES (?, ?, ?, ?, 'student')");
            $stmt->execute([$full_name, $email, $reg_no, password_hash('student123', PASSWORD_DEFAULT)]);
            $student_id = $pdo->lastInsertId();
            $student_name = $full_name;
        }
        
        $_SESSION['student_id'] = $student_id;
        $_SESSION['student_name'] = $student_name;
        $_SESSION['student_reg_no'] = $reg_no;
        $_SESSION['student_email'] = $email;
        
        header('Location: exam_instructions.php');
        exit;
    }
}

// Get exam info
$exam_id = $_SESSION['exam_id'];
$stmt = $pdo->prepare("SELECT title, exam_code FROM exams WHERE id = ?");
$stmt->execute([$exam_id]);
$exam = $stmt->fetch();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Login - TPSC</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { font-family: 'Times New Roman', Times, serif; }
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .login-box {
            background: rgba(255,255,255,0.95);
            border-radius: 24px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            padding: 40px 45px;
            max-width: 480px;
            width: 100%;
        }
        .login-box .logo { font-family: 'Inter', sans-serif; font-weight: 800; font-size: 24px; color: #1a2a3a; text-align:center; }
        .login-box .logo span { color: #667eea; }
        .login-box .institution { font-size: 12px; color: #a8b5c0; letter-spacing: 1px; text-align:center; }
        .login-box .form-control {
            padding: 14px 18px;
            border: 2px solid #ede8e0;
            border-radius: 12px;
            font-size: 15px;
            transition: all 0.3s ease;
        }
        .login-box .form-control:focus { border-color: #667eea; box-shadow: 0 0 0 4px rgba(102,126,234,0.12); }
        .login-box .btn-primary-custom {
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
        .login-box .btn-primary-custom:hover { transform: translateY(-2px); box-shadow: 0 8px 30px rgba(102,126,234,0.35); }
        .login-box .error { color: #e74c3c; background: #fdedec; padding: 12px; border-radius: 10px; margin-bottom: 15px; }
        .exam-info {
            background: #f8f6f2;
            padding: 12px 15px;
            border-radius: 10px;
            font-size: 13px;
            border-left: 4px solid #667eea;
        }
    </style>
</head>
<body>
    <div class="login-box">
        <div class="logo">TPSC<span>Exam</span></div>
        <p class="institution">TANZANIA PUBLIC SERVICE COLLEGE</p>
        <hr>
        <h5 style="font-family:'Inter',sans-serif;font-weight:700;color:#1a2a3a;text-align:center;">👤 Student Verification</h5>
        <p class="text-muted text-center" style="font-size:13px;">Enter your details to continue</p>
        
        <?php if($error): ?>
            <div class="error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="mb-3">
                <label class="form-label fw-semibold" style="font-family:'Inter',sans-serif;font-size:12px;">Full Name</label>
                <input type="text" name="full_name" class="form-control" placeholder="e.g., Anna Mwanafunzi" required>
            </div>
            <div class="mb-3">
                <label class="form-label fw-semibold" style="font-family:'Inter',sans-serif;font-size:12px;">Registration Number</label>
                <input type="text" name="reg_no" class="form-control" placeholder="e.g., TPSC/2025/001" required>
            </div>
            <div class="mb-3">
                <label class="form-label fw-semibold" style="font-family:'Inter',sans-serif;font-size:12px;">Email Address</label>
                <input type="email" name="email" class="form-control" placeholder="e.g., anna@tpsc.ac.tz" required>
            </div>
            
            <div class="exam-info mb-3">
                <strong>📝 Exam:</strong> <?php echo htmlspecialchars($exam['title'] ?? 'Unknown'); ?> (<?php echo htmlspecialchars($exam['exam_code'] ?? 'N/A'); ?>)
            </div>
            
            <button type="submit" class="btn-primary-custom">
                <i class="fas fa-arrow-right me-2"></i> Continue
            </button>
        </form>
    </div>
</body>
</html>
