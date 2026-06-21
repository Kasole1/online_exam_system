<?php
session_start();

// Destroy any existing session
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

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = $_POST['email'];
    $password = $_POST['password'];
    
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    
    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['full_name'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['user_email'] = $user['email'];
        
        if ($user['role'] == 'admin') {
            header('Location: ../admin/dashboard.php');
        } elseif ($user['role'] == 'lecturer') {
            header('Location: ../lecturer/dashboard.php');
        } else {
            header('Location: ../student/dashboard.php');
        }
        exit;
    } else {
        $error = 'Email au password si sahihi. Tumia: password123';
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Login - TPSC</title>
    <style>
        body {
            background: linear-gradient(135deg, #667eea, #764ba2);
            font-family: Arial, sans-serif;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            margin: 0;
        }
        .box {
            background: white;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.3);
            width: 400px;
            text-align: center;
        }
        .box h2 { color: #333; margin-bottom: 5px; }
        .box .sub { color: #888; font-size: 13px; margin-top: 0; }
        .box input {
            width: 100%;
            padding: 12px;
            margin: 8px 0;
            border: 1px solid #ddd;
            border-radius: 8px;
            box-sizing: border-box;
            font-size: 14px;
        }
        .box button {
            width: 100%;
            padding: 12px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            cursor: pointer;
            font-weight: bold;
        }
        .box button:hover { opacity: 0.9; }
        .error {
            background: #ffebee;
            color: #c62828;
            padding: 10px;
            border-radius: 8px;
            margin-bottom: 15px;
        }
        .info {
            background: #e3f2fd;
            color: #0d47a1;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 15px;
            font-size: 14px;
            text-align: left;
        }
        .info strong { display: inline-block; width: 80px; }
        .footer { margin-top: 20px; font-size: 12px; color: #999; }
        hr { border: none; border-top: 1px solid #eee; margin: 15px 0; }
        .signup-link { margin-top: 15px; font-size: 14px; }
        .signup-link a { color: #667eea; font-weight: 600; text-decoration: none; }
        .signup-link a:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <div class="box">
        <h2>📚 TPSC Exam</h2>
        <p class="sub">TANZANIA PUBLIC SERVICE COLLEGE</p>
        <hr>
        
        <?php if($error): ?>
            <div class="error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <div class="info">
            <strong>📧 Email:</strong> admin@tpsc.ac.tz<br>
            <strong>🔑 Password:</strong> password123
        </div>
        
        <form method="POST">
            <input type="email" name="email" placeholder="Barua Pepe" required>
            <input type="password" name="password" placeholder="Nenosiri" required>
            <button type="submit">🔑 Ingia</button>
        </form>
        
        <!-- ===== SIGNUP LINK ===== -->
        <div class="signup-link">
            Don't have an account? <a href="../student/signup.php">Register here</a>
        </div>
        
        <div class="footer">
            Design by ICT Engineers - TPSC Tanga
        </div>
    </div>
</body>
</html>
