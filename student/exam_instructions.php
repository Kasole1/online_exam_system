<?php
session_start();
if (!isset($_SESSION['exam_id']) || !isset($_SESSION['student_id'])) {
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

$exam_id = $_SESSION['exam_id'];
$stmt = $pdo->prepare("SELECT * FROM exams WHERE id = ?");
$stmt->execute([$exam_id]);
$exam = $stmt->fetch();

if (!$exam) {
    header('Location: verify_exam.php');
    exit;
}

// Get lecturer name
$stmt = $pdo->prepare("SELECT full_name FROM users WHERE id = ?");
$stmt->execute([$exam['created_by']]);
$lecturer = $stmt->fetch();

// Check if student already took this exam
$stmt = $pdo->prepare("SELECT * FROM results WHERE student_id = ? AND exam_id = ?");
$stmt->execute([$_SESSION['student_id'], $exam_id]);
if ($stmt->fetch()) {
    header('Location: ../auth/login.php?msg=already_taken');
    exit;
}

// Instruction reading time - 30 seconds
$instruction_time = 30;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Exam Instructions - TPSC</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        * { font-family: 'Times New Roman', Times, serif; }
        body { background: #f5f0eb; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 20px; }
        .instructions-box {
            background: #fff;
            border-radius: 24px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.1);
            padding: 40px 45px;
            max-width: 750px;
            width: 100%;
            border: 1px solid #ede8e0;
        }
        .instructions-box .timer-countdown {
            font-family: 'Inter', sans-serif;
            font-weight: 800;
            font-size: 48px;
            color: #667eea;
            text-align: center;
        }
        .instructions-box .timer-countdown.warning { color: #e74c3c; animation: blink 1s infinite; }
        @keyframes blink {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.3; }
        }
        .exam-details-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            background: #f8f6f2;
            padding: 15px 20px;
            border-radius: 12px;
            margin: 15px 0;
        }
        .exam-details-grid .item { font-size: 14px; }
        .exam-details-grid .item strong { font-family: 'Inter', sans-serif; font-weight: 600; color: #4a5a6a; }
        .btn-start-exam {
            background: linear-gradient(135deg, #2d8f5c, #3daf7c);
            border: none;
            padding: 14px 40px;
            border-radius: 12px;
            font-weight: 600;
            color: #fff;
            font-family: 'Inter', sans-serif;
            font-size: 16px;
            transition: all 0.3s ease;
            opacity: 0.5;
            pointer-events: none;
            text-decoration: none;
            display: inline-block;
        }
        .btn-start-exam.active { opacity: 1; pointer-events: auto; cursor: pointer; }
        .btn-start-exam:hover { transform: translateY(-2px); box-shadow: 0 8px 30px rgba(45,143,92,0.35); color: #fff; }
        .instructions-text {
            background: #fcfaf8;
            padding: 15px 20px;
            border-radius: 12px;
            margin: 15px 0;
            border: 1px solid #ede8e0;
            white-space: pre-wrap;
        }
        .auto-start-info {
            font-size: 14px;
            color: #8aa9c9;
            font-weight: 500;
            font-family: 'Inter', sans-serif;
            margin-top: 8px;
        }
    </style>
</head>
<body>
    <div class="instructions-box" id="instructionsBox">
        <div class="text-center mb-3">
            <h3 style="font-family:'Inter',sans-serif;font-weight:800;color:#1a2a3a;">📋 Exam Instructions</h3>
            <p class="text-muted" style="font-size:14px;">Please read the instructions carefully before starting</p>
        </div>
        
        <!-- Timer -->
        <div class="text-center mb-3">
            <div class="timer-countdown" id="countdownTimer"><?php echo $instruction_time; ?></div>
            <small class="text-muted">Reading time remaining</small>
        </div>
        
        <!-- Exam Details -->
        <div class="exam-details-grid">
            <div class="item"><strong>Campus:</strong> <?php echo htmlspecialchars($exam['campus'] ?? 'Tanga'); ?></div>
            <div class="item"><strong>Exam Type:</strong> <?php echo htmlspecialchars($exam['exam_type'] ?? 'Quiz'); ?></div>
            <div class="item"><strong>Subject:</strong> <?php echo htmlspecialchars($exam['subject_name']); ?></div>
            <div class="item"><strong>Code:</strong> <?php echo htmlspecialchars($exam['subject_code']); ?></div>
            <div class="item"><strong>Course:</strong> <?php echo htmlspecialchars($exam['course_name']); ?></div>
            <div class="item"><strong>Duration:</strong> <?php echo $exam['duration_minutes']; ?> minutes</div>
            <div class="item"><strong>Total Questions:</strong> <?php echo $exam['total_questions']; ?></div>
            <div class="item"><strong>Passing Score:</strong> <?php echo $exam['passing_score']; ?>%</div>
        </div>
        
        <!-- Instructions -->
        <div class="instructions-text">
            <h6 style="font-family:'Inter',sans-serif;font-weight:700;color:#1a2a3a;">📌 General Instructions</h6>
            <?php if($exam['description']): ?>
                <p style="font-size:15px;margin:0;"><?php echo nl2br(htmlspecialchars($exam['description'])); ?></p>
            <?php else: ?>
                <p class="text-muted">No specific instructions provided.</p>
            <?php endif; ?>
        </div>
        
        <!-- Lecturer Info -->
        <div class="text-center text-muted small mb-3">
            <i class="fas fa-user"></i> Lecturer: <?php echo htmlspecialchars($lecturer['full_name'] ?? 'Unknown'); ?>
        </div>
        
        <!-- Start Button -->
        <div class="text-center">
            <a href="take_exam.php" class="btn-start-exam" id="startExamBtn">
                <i class="fas fa-play me-2"></i> Start Exam
            </a>
            <div class="auto-start-info" id="startInfo">⏳ Please wait for the reading time to finish...</div>
        </div>
    </div>
    
    <script>
        let timeLeft = <?php echo $instruction_time; ?>;
        const timerElement = document.getElementById('countdownTimer');
        const startBtn = document.getElementById('startExamBtn');
        const startInfo = document.getElementById('startInfo');
        let autoStartTimer = null;
        
        const timerInterval = setInterval(function() {
            timeLeft--;
            timerElement.textContent = timeLeft;
            
            if (timeLeft < 10) {
                timerElement.classList.add('warning');
            }
            
            if (timeLeft <= 0) {
                clearInterval(timerInterval);
                timerElement.textContent = '0';
                
                // Enable button
                startBtn.classList.add('active');
                startBtn.style.opacity = '1';
                startBtn.style.pointerEvents = 'auto';
                startInfo.textContent = '✅ You can now start the exam!';
                startInfo.style.color = '#2d8f5c';
                
                // Auto start after 3 seconds
                startInfo.textContent = '⏳ Starting exam automatically in 3 seconds...';
                startInfo.style.color = '#667eea';
                
                let countdown = 3;
                autoStartTimer = setInterval(function() {
                    countdown--;
                    if (countdown > 0) {
                        startInfo.textContent = '⏳ Starting exam automatically in ' + countdown + ' seconds...';
                    } else {
                        clearInterval(autoStartTimer);
                        startInfo.textContent = '🚀 Starting exam now...';
                        window.location.href = 'take_exam.php';
                    }
                }, 1000);
            }
        }, 1000);
    </script>
</body>
</html>
