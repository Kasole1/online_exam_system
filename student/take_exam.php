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

$student_id = $_SESSION['student_id'];
$exam_id = $_SESSION['exam_id'];
$student_name = $_SESSION['student_name'];

// Get exam details
$stmt = $pdo->prepare("SELECT * FROM exams WHERE id = ?");
$stmt->execute([$exam_id]);
$exam = $stmt->fetch();

if (!$exam) {
    header('Location: verify_exam.php');
    exit;
}

// Check if student already took this exam
$stmt = $pdo->prepare("SELECT * FROM results WHERE student_id = ? AND exam_id = ?");
$stmt->execute([$student_id, $exam_id]);
if ($stmt->fetch()) {
    header('Location: ../auth/login.php?msg=already_taken');
    exit;
}

// Get exam questions with question_bank_id
$questions = $pdo->prepare("
    SELECT q.*, eq.question_order, eq.id as exam_question_id, es.section_name, es.marks as section_marks 
    FROM exam_questions eq 
    JOIN question_bank q ON eq.question_bank_id = q.id 
    LEFT JOIN exam_sections es ON eq.section_id = es.id
    WHERE eq.exam_id = ? 
    ORDER BY eq.section_id, eq.question_order
");
$questions->execute([$exam_id]);
$questions = $questions->fetchAll();

// Handle exam submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_exam'])) {
    $answers = $_POST['answers'] ?? [];
    $time_spent = (int)$_POST['time_spent'];
    
    $correct = 0;
    $wrong = 0;
    $skipped = 0;
    $total = count($questions);
    
    foreach ($questions as $q) {
        $qid = $q['id']; // question_bank id
        $user_answer = trim($answers[$qid] ?? '');
        $correct_answer = trim($q['correct_answer']);
        $exam_question_id = $q['exam_question_id'];
        
        if (empty($user_answer)) {
            $skipped++;
            $is_correct = 0;
        } else {
            // FIX: Case-insensitive comparison
            if (strcasecmp(trim($user_answer), trim($correct_answer)) == 0) {
                $correct++;
                $is_correct = 1;
            } else {
                // Try to match if user selected option letter (A, B, C, D) or option text
                $found = false;
                
                if ($q['question_type'] == 'MCQ' && $q['options']) {
                    $opts = json_decode($q['options'], true);
                    if (is_array($opts)) {
                        foreach ($opts as $opt) {
                            if (strcasecmp(trim($user_answer), trim($opt)) == 0) {
                                $found = true;
                                $is_correct = 1;
                                $correct++;
                                break;
                            }
                        }
                        if (!$found) {
                            $letter = strtoupper(trim($user_answer));
                            if (strlen($letter) == 1 && $letter >= 'A' && $letter <= 'D') {
                                $index = ord($letter) - ord('A');
                                if (isset($opts[$index]) && strcasecmp(trim($opts[$index]), trim($correct_answer)) == 0) {
                                    $found = true;
                                    $is_correct = 1;
                                    $correct++;
                                }
                            }
                        }
                    }
                }
                
                if (!$found) {
                    $wrong++;
                    $is_correct = 0;
                }
            }
        }
        
        // FIX: Save using question_bank_id (q['id']) not exam_question_id
        $stmt = $pdo->prepare("INSERT INTO student_answers (student_id, exam_id, question_id, answer, is_correct) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$student_id, $exam_id, $qid, $user_answer, $is_correct]);
    }
    
    $score = round(($correct / $total) * 100, 2);
    $status = $score >= $exam['passing_score'] ? 'passed' : 'failed';
    
    // Save result
    $stmt = $pdo->prepare("INSERT INTO results (student_id, exam_id, score, total_questions, correct_answers, wrong_answers, skipped, status, time_submitted) 
                           VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())");
    $stmt->execute([$student_id, $exam_id, $score, $total, $correct, $wrong, $skipped, $status]);
    
    // Get lecturer name
    $stmt = $pdo->prepare("SELECT full_name FROM users WHERE id = ?");
    $stmt->execute([$exam['created_by']]);
    $lecturer = $stmt->fetch();
    
    $_SESSION['result'] = [
        'score' => $score,
        'status' => $status,
        'correct' => $correct,
        'wrong' => $wrong,
        'skipped' => $skipped,
        'total' => $total,
        'passing_score' => $exam['passing_score'],
        'lecturer' => $lecturer['full_name'] ?? 'Unknown'
    ];
    
    header("Location: exam_results.php?submitted=1");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Take Exam - TPSC</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        * { font-family: 'Times New Roman', Times, serif; }
        body { background: #f0ece6; margin: 0; padding: 0; }
        .exam-container { max-width: 900px; margin: 20px auto; padding: 0 20px; }
        
        .exam-header {
            background: #fff;
            border-radius: 16px;
            padding: 20px 25px;
            margin-bottom: 20px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.06);
            border: 1px solid #ede8e0;
            position: sticky;
            top: 0;
            z-index: 100;
        }
        .exam-header .timer {
            font-family: 'Inter', sans-serif;
            font-weight: 800;
            font-size: 28px;
            color: #1a2a3a;
        }
        .exam-header .timer.warning { color: #e74c3c; animation: blink 1s infinite; }
        
        @keyframes blink { 0%, 100% { opacity: 1; } 50% { opacity: 0.3; } }
        
        .question-nav {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            margin: 15px 0;
        }
        .question-nav .q-btn {
            width: 40px;
            height: 40px;
            border-radius: 8px;
            border: 2px solid #ede8e0;
            background: #fff;
            font-weight: 600;
            font-family: 'Inter', sans-serif;
            font-size: 14px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .question-nav .q-btn:hover { border-color: #8aa9c9; transform: scale(1.05); }
        .question-nav .q-btn.answered { background: #2d8f5c; color: #fff; border-color: #2d8f5c; }
        .question-nav .q-btn.current { border-color: #8aa9c9; box-shadow: 0 0 0 3px rgba(138,169,201,0.3); }
        .question-nav .q-btn.skipped { background: #c9b85a; color: #fff; border-color: #c9b85a; }
        .question-nav .q-btn.flagged { background: #e74c3c; color: #fff; border-color: #e74c3c; }
        
        .question-card {
            background: #fff;
            border-radius: 16px;
            padding: 25px 30px;
            margin-bottom: 20px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.06);
            border: 1px solid #ede8e0;
            display: none;
        }
        .question-card.active { display: block; }
        .question-card .q-header {
            font-family: 'Inter', sans-serif;
            font-weight: 700;
            color: #8aa9c9;
            font-size: 14px;
        }
        .question-card .q-text { font-size: 18px; margin: 15px 0; }
        .question-card .q-options label {
            display: block;
            padding: 10px 15px;
            border: 2px solid #ede8e0;
            border-radius: 10px;
            margin-bottom: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .question-card .q-options label:hover { border-color: #8aa9c9; background: #fcfaf8; }
        .question-card .q-options input[type="radio"] { margin-right: 10px; }
        .q-options .option-letter {
            display: inline-block;
            font-weight: 700;
            color: #5b7c9e;
            min-width: 28px;
            font-family: 'Inter', sans-serif;
            font-size: 15px;
        }
        .question-card .q-options textarea {
            width: 100%;
            padding: 12px;
            border: 2px solid #ede8e0;
            border-radius: 10px;
            font-family: 'Times New Roman', Times, serif;
            font-size: 15px;
            transition: all 0.3s ease;
        }
        .question-card .q-options textarea:focus { border-color: #8aa9c9; box-shadow: 0 0 0 4px rgba(138,169,201,0.12); }
        
        .diagram-image {
            max-width: 300px;
            max-height: 200px;
            border: 1px solid #ede8e0;
            border-radius: 10px;
            margin: 10px 0;
        }
        
        .btn-submit {
            background: linear-gradient(135deg, #2d8f5c, #3daf7c);
            border: none;
            padding: 14px 40px;
            border-radius: 12px;
            font-weight: 600;
            color: #fff;
            transition: all 0.3s ease;
            font-size: 16px;
            font-family: 'Inter', sans-serif;
        }
        .btn-submit:hover { transform: translateY(-2px); box-shadow: 0 8px 30px rgba(45,143,92,0.35); color: #fff; }
        
        .btn-prev, .btn-next {
            background: transparent;
            border: 2px solid #ede8e0;
            padding: 10px 25px;
            border-radius: 10px;
            font-weight: 600;
            font-family: 'Inter', sans-serif;
            transition: all 0.3s ease;
        }
        .btn-prev:hover, .btn-next:hover { border-color: #8aa9c9; background: #fcfaf8; }
        .btn-flag {
            background: transparent;
            border: 2px solid #ede8e0;
            padding: 10px 20px;
            border-radius: 10px;
            font-weight: 600;
            font-family: 'Inter', sans-serif;
            transition: all 0.3s ease;
            color: #a8b5c0;
        }
        .btn-flag.active { border-color: #e74c3c; color: #e74c3c; }
        .btn-flag:hover { border-color: #e74c3c; }
        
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
        
        @media (max-width: 768px) {
            .exam-container { padding: 0 10px; }
            .question-card { padding: 15px; }
        }
    </style>
</head>
<body>
    <!-- SMART ALERT -->
    <div class="smart-alert" id="smartAlert">
        <div class="alert-box">
            <div class="alert-icon" id="alertIcon">⏰</div>
            <div class="alert-title" id="alertTitle">Time is Up!</div>
            <div class="alert-message" id="alertMessage">Your exam time has expired. Your answers will be submitted automatically.</div>
            <button class="btn-alert" id="alertBtn" onclick="closeAlertAndSubmit()">OK, Submit</button>
        </div>
    </div>
    
    <div class="exam-container">
        <!-- Header -->
        <div class="exam-header">
            <div class="d-flex justify-content-between align-items-center flex-wrap">
                <div>
                    <h5 class="mb-0" style="font-family:'Inter',sans-serif;font-weight:700;color:#1a2a3a;">
                        <?php echo htmlspecialchars($exam['title']); ?>
                    </h5>
                    <small class="text-muted"><?php echo htmlspecialchars($exam['exam_code']); ?></small>
                </div>
                <div class="text-end">
                    <div class="timer" id="timer"><?php echo $exam['duration_minutes']; ?>:00</div>
                    <small class="text-muted">Time Remaining</small>
                </div>
            </div>
            
            <div class="question-nav" id="questionNav">
                <?php $q_num = 1; foreach($questions as $q): ?>
                    <button class="q-btn" data-index="<?php echo $q_num - 1; ?>" onclick="goToQuestion(<?php echo $q_num - 1; ?>)">
                        <?php echo $q_num++; ?>
                    </button>
                <?php endforeach; ?>
            </div>
            
            <div class="d-flex justify-content-between align-items-center mt-2 flex-wrap">
                <div>
                    <span class="badge bg-success me-2">Answered</span>
                    <span class="badge bg-warning text-dark me-2">Skipped</span>
                    <span class="badge bg-secondary me-2">Unanswered</span>
                    <span class="badge bg-danger">Flagged</span>
                </div>
                <div><span id="answeredCount">0</span> / <?php echo count($questions); ?> answered</div>
            </div>
        </div>
        
        <form method="POST" id="examForm">
            <input type="hidden" name="time_spent" id="timeSpent" value="0">
            
            <?php 
            $q_num = 1;
            $current_section = '';
            $letters = ['A', 'B', 'C', 'D', 'E', 'F'];
            foreach($questions as $index => $q): 
                $section_name = $q['section_name'] ?? 'General';
            ?>
                <?php if($section_name != $current_section): ?>
                    <?php if($current_section != ''): ?>
                        </div>
                    <?php endif; ?>
                    <div style="margin-top:20px;">
                        <h6 style="font-family:'Inter',sans-serif;font-weight:700;color:#1a2a3a;border-bottom:2px solid #8aa9c9;padding-bottom:10px;">
                            <?php echo htmlspecialchars($section_name); ?>
                            <span class="badge bg-light text-dark ms-2" style="font-size:12px;"><?php echo $q['section_marks'] ?? 1; ?> mark(s) each</span>
                        </h6>
                    </div>
                    <div id="section_<?php echo $section_name; ?>">
                    <?php $current_section = $section_name; ?>
                <?php endif; ?>
                
                <div class="question-card <?php echo $index == 0 ? 'active' : ''; ?>" id="question_<?php echo $index; ?>">
                    <div class="q-header">
                        Question <?php echo $q_num; ?> of <?php echo count($questions); ?>
                        <span class="badge bg-light text-dark ms-2"><?php echo $q['question_type']; ?></span>
                        <span class="badge bg-light text-dark ms-2"><?php echo $q['section_marks'] ?? 1; ?> mark(s)</span>
                    </div>
                    
                    <?php if($q['diagram_image'] && file_exists('../' . $q['diagram_image'])): ?>
                        <div class="mt-2">
                            <img src="../<?php echo htmlspecialchars($q['diagram_image']); ?>" alt="Diagram" class="diagram-image">
                        </div>
                    <?php endif; ?>
                    
                    <div class="q-text"><?php echo htmlspecialchars($q['question_text']); ?></div>
                    
                    <div class="q-options">
                        <?php if($q['question_type'] == 'MCQ'): 
                            $opts = json_decode($q['options'], true);
                            if(is_array($opts)):
                                $letter_index = 0;
                        ?>
                            <?php foreach($opts as $opt): ?>
                                <label>
                                    <input type="radio" name="answers[<?php echo $q['id']; ?>]" value="<?php echo htmlspecialchars($opt); ?>" onchange="markAnswered(<?php echo $index; ?>)">
                                    <span class="option-letter"><?php echo $letters[$letter_index]; ?>.</span>
                                    <?php echo htmlspecialchars($opt); ?>
                                </label>
                                <?php $letter_index++; ?>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        
                        <?php elseif($q['question_type'] == 'TRUE_FALSE'): ?>
                            <label><input type="radio" name="answers[<?php echo $q['id']; ?>]" value="True" onchange="markAnswered(<?php echo $index; ?>)"><span class="option-letter">✓</span> True</label>
                            <label><input type="radio" name="answers[<?php echo $q['id']; ?>]" value="False" onchange="markAnswered(<?php echo $index; ?>)"><span class="option-letter">✗</span> False</label>
                        
                        <?php elseif($q['question_type'] == 'FILL_BLANK' || $q['question_type'] == 'SHORT_ANSWER'): ?>
                            <textarea name="answers[<?php echo $q['id']; ?>]" rows="3" placeholder="Type your answer here..." oninput="markAnswered(<?php echo $index; ?>)"></textarea>
                        
                        <?php elseif($q['question_type'] == 'DIAGRAM'): ?>
                            <textarea name="answers[<?php echo $q['id']; ?>]" rows="3" placeholder="Describe the diagram or label..." oninput="markAnswered(<?php echo $index; ?>)"></textarea>
                        
                        <?php elseif($q['question_type'] == 'MATCHING'):
                            $pairs = json_decode($q['options'], true);
                            if(isset($pairs['pairs']) && is_array($pairs['pairs'])):
                        ?>
                            <div class="text-muted small mb-2">Match the items from left column to right column:</div>
                            <?php foreach($pairs['pairs'] as $pair): ?>
                                <div class="match-pair">
                                    <span style="min-width:100px;"><?php echo htmlspecialchars($pair['left']); ?></span>
                                    <span>↔</span>
                                    <input type="text" name="answers[<?php echo $q['id']; ?>]" placeholder="Type matching answer..." oninput="markAnswered(<?php echo $index; ?>)">
                                </div>
                            <?php endforeach; ?>
                        <?php endif; endif; ?>
                    </div>
                    
                    <div class="mt-3 d-flex justify-content-between flex-wrap gap-2">
                        <button type="button" class="btn-prev" onclick="prevQuestion(<?php echo $index; ?>)"><i class="fas fa-chevron-left"></i> Previous</button>
                        <div>
                            <button type="button" class="btn-flag" onclick="toggleFlag(<?php echo $index; ?>)"><i class="fas fa-flag"></i> Flag</button>
                            <button type="button" class="btn-prev" onclick="skipQuestion(<?php echo $index; ?>)"><i class="fas fa-forward"></i> Skip</button>
                        </div>
                        <button type="button" class="btn-next" onclick="nextQuestion(<?php echo $index; ?>)">Next <i class="fas fa-chevron-right"></i></button>
                    </div>
                </div>
                
            <?php $q_num++; endforeach; ?>
            </div>
            
            <div class="text-center mt-4">
                <button type="submit" name="submit_exam" class="btn-submit" id="submitBtn">
                    <i class="fas fa-paper-plane me-2"></i> Submit Exam
                </button>
            </div>
        </form>
    </div>
    
    <script>
        let currentQuestion = 0;
        const totalQuestions = <?php echo count($questions); ?>;
        let timerSeconds = <?php echo $exam['duration_minutes'] * 60; ?>;
        let timerInterval = null;
        const answered = new Array(totalQuestions).fill(false);
        const skipped = new Array(totalQuestions).fill(false);
        const flagged = new Array(totalQuestions).fill(false);
        let alertShown = false;
        let isSubmitted = false;
        
        function showSmartAlert(title, message, icon = '⏰', btnText = 'OK') {
            document.getElementById('alertTitle').textContent = title;
            document.getElementById('alertMessage').textContent = message;
            document.getElementById('alertIcon').textContent = icon;
            document.getElementById('alertBtn').textContent = btnText;
            document.getElementById('smartAlert').classList.add('active');
        }
        
        function closeAlertAndSubmit() {
            document.getElementById('smartAlert').classList.remove('active');
            if (!isSubmitted) {
                isSubmitted = true;
                document.getElementById('examForm').submit();
            }
        }
        
        function startTimer() {
            timerInterval = setInterval(function() {
                timerSeconds--;
                const mins = Math.floor(timerSeconds / 60);
                const secs = timerSeconds % 60;
                document.getElementById('timer').textContent = mins + ':' + String(secs).padStart(2, '0');
                document.getElementById('timeSpent').value = <?php echo $exam['duration_minutes']; ?> * 60 - timerSeconds;
                
                if (timerSeconds < 60) {
                    document.getElementById('timer').classList.add('warning');
                }
                
                if (timerSeconds <= 0 && !alertShown && !isSubmitted) {
                    clearInterval(timerInterval);
                    alertShown = true;
                    showSmartAlert('⏰ Time is Up!', 'Your exam time has expired. Your answers will be submitted automatically.', '⏰', 'OK, Submit');
                    setTimeout(function() {
                        if (!isSubmitted) {
                            closeAlertAndSubmit();
                        }
                    }, 3000);
                }
            }, 1000);
        }
        
        function goToQuestion(index) {
            document.querySelectorAll('.question-card').forEach(el => el.classList.remove('active'));
            document.getElementById('question_' + index).classList.add('active');
            currentQuestion = index;
            updateNav();
        }
        
        function nextQuestion(index) { if (index < totalQuestions - 1) goToQuestion(index + 1); }
        function prevQuestion(index) { if (index > 0) goToQuestion(index - 1); }
        
        function markAnswered(index) {
            answered[index] = true;
            skipped[index] = false;
            updateNav();
            updateCount();
        }
        
        function skipQuestion(index) {
            skipped[index] = true;
            answered[index] = false;
            updateNav();
            updateCount();
            if (index < totalQuestions - 1) goToQuestion(index + 1);
        }
        
        function toggleFlag(index) {
            flagged[index] = !flagged[index];
            updateNav();
        }
        
        function updateNav() {
            document.querySelectorAll('.q-btn').forEach((btn, i) => {
                btn.classList.remove('current', 'answered', 'skipped', 'flagged');
                if (i === currentQuestion) btn.classList.add('current');
                if (answered[i]) btn.classList.add('answered');
                else if (skipped[i]) btn.classList.add('skipped');
                if (flagged[i]) btn.classList.add('flagged');
            });
        }
        
        function updateCount() {
            document.getElementById('answeredCount').textContent = answered.filter(a => a).length;
        }
        
        document.getElementById('submitBtn').addEventListener('click', function(e) {
            const unanswered = answered.filter(a => !a).length;
            if (unanswered > 0 && !isSubmitted) {
                e.preventDefault();
                showSmartAlert('⚠️ Unanswered Questions', 'You have ' + unanswered + ' unanswered questions. Are you sure you want to submit?', '⚠️', 'Yes, Submit');
                document.getElementById('alertBtn').onclick = function() {
                    document.getElementById('smartAlert').classList.remove('active');
                    if (!isSubmitted) {
                        isSubmitted = true;
                        document.getElementById('examForm').submit();
                    }
                };
            }
        });
        
        document.addEventListener('DOMContentLoaded', function() {
            startTimer();
            updateNav();
            updateCount();
        });
    </script>
</body>
</html>
