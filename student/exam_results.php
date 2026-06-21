<?php
session_start();
if (!isset($_SESSION['result']) || !isset($_SESSION['exam_id']) || !isset($_SESSION['student_id'])) {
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

$result = $_SESSION['result'];
$exam_id = $_SESSION['exam_id'];
$student_id = $_SESSION['student_id'];
$student_name = $_SESSION['student_name'];
$student_reg_no = $_SESSION['student_reg_no'];

// Get exam details
$stmt = $pdo->prepare("SELECT * FROM exams WHERE id = ?");
$stmt->execute([$exam_id]);
$exam = $stmt->fetch();

// Get student answers with correct answers for preview
$stmt = $pdo->prepare("
    SELECT sa.*, q.question_text, q.correct_answer, q.question_type, q.options, q.diagram_image
    FROM student_answers sa
    JOIN question_bank q ON sa.question_id = q.id
    WHERE sa.student_id = ? AND sa.exam_id = ?
    ORDER BY sa.id
");
$stmt->execute([$student_id, $exam_id]);
$student_answers = $stmt->fetchAll();

// Check if feedback already submitted
$stmt = $pdo->prepare("SELECT * FROM results WHERE student_id = ? AND exam_id = ?");
$stmt->execute([$student_id, $exam_id]);
$result_data = $stmt->fetch();
$feedback_submitted = !empty($result_data['feedback']) || !empty($result_data['comment']);

// Handle feedback submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_feedback'])) {
    $feedback = $_POST['feedback'] ?? null;
    $comment = trim($_POST['comment'] ?? '');
    
    $stmt = $pdo->prepare("UPDATE results SET feedback = ?, comment = ? WHERE student_id = ? AND exam_id = ?");
    $stmt->execute([$feedback, $comment, $student_id, $exam_id]);
    
    $feedback_submitted = true;
    $_SESSION['feedback_message'] = "✅ Thank you for your feedback!";
}

// Get lecturer name
$stmt = $pdo->prepare("SELECT full_name FROM users WHERE id = ?");
$stmt->execute([$exam['created_by']]);
$lecturer = $stmt->fetch();

$letters = ['A', 'B', 'C', 'D', 'E', 'F'];
$feedback_message = $_SESSION['feedback_message'] ?? '';
unset($_SESSION['feedback_message']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Exam Results - TPSC</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        * { font-family: 'Times New Roman', Times, serif; }
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        .result-card {
            background: #fff;
            border-radius: 24px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            padding: 35px 40px;
            max-width: 650px;
            width: 100%;
            margin: 0 auto;
        }
        .result-card .score-circle {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 15px;
            font-family: 'Inter', sans-serif;
            font-weight: 800;
            font-size: 36px;
            color: #fff;
        }
        .score-circle.passed { background: linear-gradient(135deg, #2d8f5c, #3daf7c); }
        .score-circle.failed { background: linear-gradient(135deg, #c0392b, #e74c3c); }
        .result-card .status-badge {
            font-family: 'Inter', sans-serif;
            font-weight: 700;
            font-size: 16px;
            padding: 4px 20px;
            border-radius: 20px;
            display: inline-block;
        }
        .status-badge.passed { background: #eafaf1; color: #2d8f5c; }
        .status-badge.failed { background: #fdedec; color: #c0392b; }
        .result-card .detail-row {
            display: flex;
            justify-content: space-between;
            padding: 6px 0;
            border-bottom: 1px solid #f0ece6;
        }
        .result-card .detail-label { font-weight: 600; color: #4a5a6a; font-family: 'Inter', sans-serif; font-size: 13px; }
        .result-card .detail-value { font-weight: 600; color: #1a2a3a; font-size: 14px; }
        .result-card .remark {
            font-size: 15px;
            font-style: italic;
            padding: 12px 18px;
            background: #f8f6f2;
            border-radius: 12px;
            margin: 12px 0;
            border-left: 4px solid #667eea;
        }
        .student-info {
            background: #f8f6f2;
            padding: 12px 18px;
            border-radius: 12px;
            margin-bottom: 15px;
            border: 1px solid #ede8e0;
        }
        .student-info .info-row {
            display: flex;
            justify-content: space-between;
            padding: 3px 0;
            font-size: 14px;
        }
        .preview-question {
            background: #fcfaf8;
            border-radius: 10px;
            padding: 12px 16px;
            margin-bottom: 8px;
            border: 1px solid #ede8e0;
        }
        .preview-question .q-text { font-size: 14px; font-weight: 500; }
        .preview-question .q-answer-correct { color: #2d8f5c; font-weight: 600; }
        .preview-question .q-answer-wrong { color: #c0392b; font-weight: 600; }
        .preview-question .option-letter { font-weight: 700; color: #5b7c9e; font-family: 'Inter', sans-serif; }
        
        .btn-primary-custom {
            background: linear-gradient(135deg, #667eea, #764ba2);
            border: none;
            padding: 10px 24px;
            border-radius: 12px;
            font-weight: 600;
            color: #fff;
            font-family: 'Inter', sans-serif;
            transition: all 0.3s ease;
        }
        .btn-primary-custom:hover { transform: translateY(-2px); box-shadow: 0 8px 30px rgba(102,126,234,0.35); color: #fff; }
        .btn-outline-custom {
            background: transparent;
            border: 2px solid #ede8e0;
            padding: 10px 24px;
            border-radius: 12px;
            font-weight: 600;
            color: #4a5a6a;
            font-family: 'Inter', sans-serif;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
        }
        .btn-outline-custom:hover { border-color: #8aa9c9; background: #fcfaf8; color: #4a5a6a; }
        
        .rating-options {
            display: flex;
            gap: 12px;
            justify-content: center;
            flex-wrap: wrap;
            margin: 12px 0;
        }
        .rating-options .rating-option {
            padding: 10px 18px;
            border: 2px solid #ede8e0;
            border-radius: 12px;
            cursor: pointer;
            transition: all 0.3s ease;
            background: #fcfaf8;
            text-align: center;
            min-width: 80px;
            font-weight: 500;
            font-size: 14px;
            font-family: 'Inter', sans-serif;
        }
        .rating-options .rating-option:hover { border-color: #8aa9c9; transform: translateY(-2px); }
        .rating-options .rating-option.selected { border-color: #667eea; background: #e8f0fe; box-shadow: 0 4px 15px rgba(102,126,234,0.2); }
        .rating-options .rating-option .emoji { display: block; font-size: 28px; margin-bottom: 4px; }
        .rating-options input[type="radio"] { display: none; }
        
        .diagram-preview {
            max-width: 200px;
            max-height: 150px;
            border-radius: 8px;
            border: 1px solid #ede8e0;
            margin: 5px 0;
        }
        .preview-section { display: none; margin-top: 20px; }
        .preview-section.active { display: block; }
        
        /* ===== SMART ALERT ===== */
        .smart-alert {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            backdrop-filter: blur(8px);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 9999;
            opacity: 0;
            pointer-events: none;
            transition: all 0.5s ease;
        }
        .smart-alert.active { opacity: 1; pointer-events: auto; }
        .smart-alert .alert-box {
            background: #fff;
            border-radius: 24px;
            padding: 35px 40px;
            max-width: 420px;
            width: 100%;
            text-align: center;
            box-shadow: 0 30px 80px rgba(0,0,0,0.3);
            transform: scale(0.9);
            transition: all 0.4s ease;
        }
        .smart-alert.active .alert-box { transform: scale(1); }
        .smart-alert .alert-box .alert-icon { font-size: 56px; margin-bottom: 12px; }
        .smart-alert .alert-box .alert-title {
            font-family: 'Inter', sans-serif;
            font-weight: 700;
            font-size: 22px;
            color: #1a2a3a;
        }
        .smart-alert .alert-box .alert-message {
            font-size: 15px;
            color: #4a5a6a;
            margin: 10px 0 20px;
        }
        .smart-alert .alert-box .btn-alert {
            background: linear-gradient(135deg, #667eea, #764ba2);
            border: none;
            padding: 12px 35px;
            border-radius: 12px;
            font-weight: 600;
            color: #fff;
            font-family: 'Inter', sans-serif;
            font-size: 15px;
            transition: all 0.3s ease;
        }
        .smart-alert .alert-box .btn-alert:hover { transform: scale(1.05); box-shadow: 0 8px 25px rgba(102,126,234,0.35); }
    </style>
</head>
<body>
    <!-- ===== SMART ALERT ===== -->
    <div class="smart-alert" id="smartAlert">
        <div class="alert-box">
            <div class="alert-icon" id="alertIcon">✅</div>
            <div class="alert-title" id="alertTitle">Success!</div>
            <div class="alert-message" id="alertMessage">Action completed successfully.</div>
            <button class="btn-alert" id="alertBtn" onclick="closeSmartAlert()">OK</button>
        </div>
    </div>
    
    <div class="result-card">
        <!-- ... rest of result card content ... -->
        <div class="text-center">
            <div style="font-family:'Inter',sans-serif;font-weight:800;font-size:22px;color:#1a2a3a;">TPSC<span style="color:#667eea;">Exam</span></div>
            <p style="font-size:11px;color:#a8b5c0;letter-spacing:1px;">TANZANIA PUBLIC SERVICE COLLEGE</p>
            <hr>
        </div>
        
        <!-- Student Info -->
        <div class="student-info">
            <div class="info-row"><span style="font-weight:600;">Student:</span> <span><?php echo htmlspecialchars($student_name); ?></span></div>
            <div class="info-row"><span style="font-weight:600;">Registration No:</span> <span><?php echo htmlspecialchars($student_reg_no); ?></span></div>
            <div class="info-row"><span style="font-weight:600;">Exam:</span> <span><?php echo htmlspecialchars($exam['title']); ?></span></div>
            <div class="info-row"><span style="font-weight:600;">Code:</span> <span><?php echo htmlspecialchars($exam['exam_code']); ?></span></div>
            <div class="info-row"><span style="font-weight:600;">Subject:</span> <span><?php echo htmlspecialchars($exam['subject_name']); ?> (<?php echo htmlspecialchars($exam['subject_code']); ?>)</span></div>
        </div>
        
        <!-- Score -->
        <div class="text-center">
            <div class="score-circle <?php echo $result['status']; ?>"><?php echo $result['score']; ?>%</div>
            <div class="status-badge <?php echo $result['status']; ?>">
                <?php echo $result['status'] == 'passed' ? '✅ PASSED' : '❌ FAILED'; ?>
            </div>
        </div>
        
        <!-- Results Details -->
        <div style="margin:15px 0;">
            <div class="detail-row"><span class="detail-label">Total Questions</span><span class="detail-value"><?php echo $result['total']; ?></span></div>
            <div class="detail-row"><span class="detail-label">Correct Answers</span><span class="detail-value" style="color:#2d8f5c;"><?php echo $result['correct']; ?></span></div>
            <div class="detail-row"><span class="detail-label">Wrong Answers</span><span class="detail-value" style="color:#c0392b;"><?php echo $result['wrong']; ?></span></div>
            <div class="detail-row"><span class="detail-label">Skipped</span><span class="detail-value" style="color:#c9b85a;"><?php echo $result['skipped']; ?></span></div>
            <div class="detail-row"><span class="detail-label">Passing Score</span><span class="detail-value"><?php echo $result['passing_score']; ?>%</span></div>
        </div>
        
        <!-- Remark -->
        <div class="remark">
            <?php if($result['status'] == 'passed'): ?>
                🎉 <strong>Excellent work, <?php echo htmlspecialchars($student_name); ?>!</strong> You have successfully passed this exam. Keep up the great effort!
            <?php else: ?>
                💪 <strong>Keep going, <?php echo htmlspecialchars($student_name); ?>!</strong> Review the topics you struggled with and try again. Success comes with persistence!
            <?php endif; ?>
        </div>
        
        <!-- Buttons -->
        <div class="d-flex gap-2 justify-content-center flex-wrap">
            <button class="btn-primary-custom" onclick="togglePreview()"><i class="fas fa-eye me-2"></i> Review Answers</button>
            <button class="btn-outline-custom" onclick="window.print()"><i class="fas fa-print me-2"></i> Print</button>
            <a href="../auth/logout.php" class="btn-outline-custom"><i class="fas fa-sign-out-alt me-2"></i> Logout</a>
        </div>
        
        <!-- Preview -->
        <div class="preview-section" id="previewSection">
            <hr>
            <h6 style="font-family:'Inter',sans-serif;font-weight:700;color:#1a2a3a;text-align:center;">📋 Review Your Answers</h6>
            <?php foreach($student_answers as $index => $sa): 
                $opts = json_decode($sa['options'], true);
            ?>
                <div class="preview-question">
                    <div class="d-flex justify-content-between">
                        <span class="q-text">Q<?php echo $index + 1; ?>. <?php echo htmlspecialchars($sa['question_text']); ?></span>
                        <span class="badge bg-light text-dark"><?php echo $sa['question_type']; ?></span>
                    </div>
                    
                    <?php if($sa['diagram_image'] && file_exists('../' . $sa['diagram_image'])): ?>
                        <div class="mt-1">
                            <img src="../<?php echo htmlspecialchars($sa['diagram_image']); ?>" alt="Diagram" class="diagram-preview">
                        </div>
                    <?php endif; ?>
                    
                    <div class="mt-1" style="font-size:13px;">
                        <div>
                            <strong>Your Answer:</strong> 
                            <span class="<?php echo $sa['is_correct'] ? 'q-answer-correct' : 'q-answer-wrong'; ?>">
                                <?php 
                                    if (!empty($sa['answer'])) {
                                        if ($sa['question_type'] == 'MCQ' && is_array($opts)) {
                                            $found = false;
                                            foreach ($opts as $i => $opt) {
                                                if (strcasecmp(trim($opt), trim($sa['answer'])) == 0) {
                                                    echo $letters[$i] . '. ' . htmlspecialchars($sa['answer']);
                                                    $found = true;
                                                    break;
                                                }
                                            }
                                            if (!$found) echo htmlspecialchars($sa['answer']);
                                        } else {
                                            echo htmlspecialchars($sa['answer']);
                                        }
                                    } else {
                                        echo '(Skipped)';
                                    }
                                ?>
                            </span>
                            <?php if(!$sa['is_correct']): ?>
                                <span class="ms-2 text-muted">| <strong>Correct:</strong> 
                                    <?php 
                                        if ($sa['question_type'] == 'MCQ' && is_array($opts)) {
                                            foreach ($opts as $i => $opt) {
                                                if (strcasecmp(trim($opt), trim($sa['correct_answer'])) == 0) {
                                                    echo $letters[$i] . '. ' . htmlspecialchars($sa['correct_answer']);
                                                    break;
                                                }
                                            }
                                        } else {
                                            echo htmlspecialchars($sa['correct_answer']);
                                        }
                                    ?>
                                </span>
                            <?php else: ?>
                                <span class="ms-2 text-muted">✅ Correct</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
            <div class="text-center mt-2">
                <p class="text-muted small">Results submitted to <?php echo htmlspecialchars($lecturer['full_name'] ?? 'lecturer'); ?> for review.</p>
            </div>
        </div>
        
        <!-- Feedback -->
        <?php if(!$feedback_submitted): ?>
        <hr>
        <form method="POST" style="margin-top:10px;" id="feedbackForm">
            <h6 style="font-family:'Inter',sans-serif;font-weight:600;color:#4a5a6a;font-size:14px;">📝 How would you rate this exam?</h6>
            <div class="rating-options">
                <label class="rating-option"><input type="radio" name="feedback" value="easy"><span class="emoji">😊</span>Easy</label>
                <label class="rating-option"><input type="radio" name="feedback" value="fair"><span class="emoji">🙂</span>Fair</label>
                <label class="rating-option"><input type="radio" name="feedback" value="difficult"><span class="emoji">😐</span>Difficult</label>
                <label class="rating-option"><input type="radio" name="feedback" value="very_difficult"><span class="emoji">😰</span>Very Difficult</label>
            </div>
            <textarea name="comment" class="form-control" placeholder="Any comments about this exam?" rows="2" style="border-radius:12px;border:2px solid #ede8e0;padding:10px;font-size:14px;width:100%;"></textarea>
            <div class="text-center mt-2">
                <button type="submit" name="submit_feedback" class="btn-primary-custom"><i class="fas fa-paper-plane me-2"></i> Submit Feedback</button>
            </div>
        </form>
        <?php else: ?>
            <div class="text-center text-muted small mt-2">
                <i class="fas fa-check-circle me-1" style="color:#2d8f5c;"></i>
                Feedback already submitted. Thank you!
            </div>
        <?php endif; ?>
    </div>
    
    <script>
        // Rating selector
        document.querySelectorAll('.rating-option').forEach(option => {
            option.addEventListener('click', function() {
                document.querySelectorAll('.rating-option').forEach(o => o.classList.remove('selected'));
                this.classList.add('selected');
                this.querySelector('input[type="radio"]').checked = true;
            });
        });
        
        function togglePreview() {
            document.getElementById('previewSection').classList.toggle('active');
        }
        
        // Smart Alert
        function showSmartAlert(title, message, icon = '✅') {
            document.getElementById('alertTitle').textContent = title;
            document.getElementById('alertMessage').textContent = message;
            document.getElementById('alertIcon').textContent = icon;
            document.getElementById('smartAlert').classList.add('active');
        }
        
        function closeSmartAlert() {
            document.getElementById('smartAlert').classList.remove('active');
        }
        
        // Show alert on page load if submitted
        document.addEventListener('DOMContentLoaded', function() {
            <?php if(isset($_GET['submitted'])): ?>
                showSmartAlert('✅ Exam Submitted!', 'Your exam has been submitted successfully. Results are ready below.');
            <?php endif; ?>
            
            <?php if(!empty($feedback_message)): ?>
                showSmartAlert('📝 Feedback Received!', '<?php echo addslashes($feedback_message); ?>');
            <?php endif; ?>
        });
    </script>
</body>
</html>
