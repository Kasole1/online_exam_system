<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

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

$message = '';
$messageType = '';

// Get courses for dropdown
$courses = $pdo->query("SELECT DISTINCT course_name FROM exams WHERE course_name IS NOT NULL")->fetchAll(PDO::FETCH_ASSOC);

if (empty($courses)) {
    $courses = [
        ['course_name' => 'DHRM (Diploma in Human Resource Management)'],
        ['course_name' => 'DIT (Diploma in Information Technology)'],
        ['course_name' => 'DBA (Diploma in Business Administration)'],
        ['course_name' => 'DCM (Diploma in Computer Management)'],
        ['course_name' => 'Other']
    ];
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $course = trim($_POST['course'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $confirm_password = trim($_POST['confirm_password'] ?? '');
    
    $errors = [];
    if (empty($first_name)) $errors[] = "First name is required";
    if (empty($last_name)) $errors[] = "Last name is required";
    if (empty($username)) $errors[] = "Username is required";
    if (empty($email)) $errors[] = "Email is required";
    if (empty($phone)) $errors[] = "Phone number is required";
    if (empty($course)) $errors[] = "Course is required";
    if (empty($password)) $errors[] = "Password is required";
    if ($password != $confirm_password) $errors[] = "Passwords do not match";
    if (strlen($password) < 6) $errors[] = "Password must be at least 6 characters";
    
    // Check if username exists
    if (!empty($username)) {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$username]);
        if ($stmt->fetch()) {
            $errors[] = "Username already exists. Please choose another.";
        }
    }
    
    // Check if email exists
    if (!empty($email)) {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $errors[] = "Email already registered. Please <a href='../auth/login.php'>login here</a> instead.";
        }
    }
    
    if (empty($errors)) {
        $full_name = $first_name . ' ' . $last_name;
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        $reg_no = 'STU-' . date('Y') . '-' . strtoupper(substr(uniqid(), -6));
        
        try {
            $stmt = $pdo->prepare("INSERT INTO users (full_name, email, password, role, reg_no, phone, course) VALUES (?, ?, ?, 'student', ?, ?, ?)");
            $stmt->execute([$full_name, $email, $hashed, $reg_no, $phone, $course]);
            
            header('Location: ../auth/login.php?signup=success');
            exit;
        } catch(PDOException $e) {
            $message = '❌ Error: ' . $e->getMessage();
            $messageType = 'danger';
        }
    } else {
        $message = implode('<br>', $errors);
        $messageType = 'danger';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Signup - TPSC</title>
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
            padding: 20px;
        }
        .signup-box {
            background: rgba(255,255,255,0.95);
            border-radius: 24px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            padding: 35px 40px;
            max-width: 520px;
            width: 100%;
        }
        .signup-box .logo { font-family: 'Inter', sans-serif; font-weight: 800; font-size: 26px; color: #1a2a3a; text-align:center; }
        .signup-box .logo span { color: #667eea; }
        .signup-box .institution { font-size: 12px; color: #a8b5c0; letter-spacing: 1px; text-align:center; }
        .signup-box .form-control, .signup-box .form-select {
            padding: 10px 14px;
            border: 2px solid #ede8e0;
            border-radius: 10px;
            font-size: 14px;
            transition: all 0.3s ease;
        }
        .signup-box .form-control:focus, .signup-box .form-select:focus { border-color: #667eea; box-shadow: 0 0 0 4px rgba(102,126,234,0.12); }
        .signup-box .form-label { font-family: 'Inter', sans-serif; font-weight: 600; font-size: 11px; color: #4a5a6a; text-transform: uppercase; letter-spacing: 0.5px; }
        .signup-box .btn-primary-custom {
            background: linear-gradient(135deg, #667eea, #764ba2);
            border: none;
            padding: 12px;
            border-radius: 12px;
            font-weight: 600;
            color: #fff;
            width: 100%;
            font-family: 'Inter', sans-serif;
            font-size: 15px;
            transition: all 0.3s ease;
        }
        .signup-box .btn-primary-custom:hover { transform: translateY(-2px); box-shadow: 0 8px 30px rgba(102,126,234,0.35); }
        .signup-box .error { color: #e74c3c; background: #fdedec; padding: 10px; border-radius: 8px; margin-bottom: 12px; font-family: 'Inter', sans-serif; font-size: 14px; }
        .signup-box .error a { color: #667eea; font-weight: 600; }
        .signup-box .login-link { text-align:center; font-size:14px; margin-top:12px; }
        .signup-box .login-link a { color: #667eea; text-decoration:none; font-weight:600; }
        .row-custom { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
        @media (max-width: 576px) { .row-custom { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
    <div class="signup-box">
        <div class="logo">TPSC<span>Exam</span></div>
        <p class="institution">TANZANIA PUBLIC SERVICE COLLEGE</p>
        <hr>
        <h5 style="font-family:'Inter',sans-serif;font-weight:700;color:#1a2a3a;text-align:center;">📝 Student Registration</h5>
        <p class="text-muted text-center" style="font-size:13px;">Create your account to access exams</p>
        
        <?php if($message): ?>
            <div class="error"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="row-custom">
                <div>
                    <label class="form-label">First Name <span class="text-danger">*</span></label>
                    <input type="text" name="first_name" class="form-control" placeholder="First Name" required>
                </div>
                <div>
                    <label class="form-label">Last Name <span class="text-danger">*</span></label>
                    <input type="text" name="last_name" class="form-control" placeholder="Last Name" required>
                </div>
            </div>
            
            <div class="mb-3">
                <label class="form-label">Username <span class="text-danger">*</span></label>
                <input type="text" name="username" class="form-control" placeholder="e.g., john.doe" required>
                <small class="text-muted">This will be your login ID</small>
            </div>
            
            <div class="mb-3">
                <label class="form-label">Email Address <span class="text-danger">*</span></label>
                <input type="email" name="email" class="form-control" placeholder="you@example.com" required>
            </div>
            
            <div class="mb-3">
                <label class="form-label">Phone Number <span class="text-danger">*</span></label>
                <input type="tel" name="phone" class="form-control" placeholder="+255 123 456 789" required>
            </div>
            
            <div class="mb-3">
                <label class="form-label">Course <span class="text-danger">*</span></label>
                <select name="course" class="form-select" required>
                    <option value="">-- Select Course --</option>
                    <?php foreach($courses as $c): ?>
                        <option value="<?php echo htmlspecialchars($c['course_name']); ?>"><?php echo htmlspecialchars($c['course_name']); ?></option>
                    <?php endforeach; ?>
                    <option value="Other">Other</option>
                </select>
            </div>
            
            <div class="row-custom">
                <div>
                    <label class="form-label">Password <span class="text-danger">*</span></label>
                    <input type="password" name="password" class="form-control" placeholder="Min 6 characters" required>
                </div>
                <div>
                    <label class="form-label">Confirm Password <span class="text-danger">*</span></label>
                    <input type="password" name="confirm_password" class="form-control" placeholder="Confirm" required>
                </div>
            </div>
            
            <button type="submit" class="btn-primary-custom mt-3">
                <i class="fas fa-user-plus me-2"></i> Create Account
            </button>
        </form>
        
        <div class="login-link">
            Already have an account? <a href="../auth/login.php">Login here</a>
        </div>
    </div>
</body>
</html>
