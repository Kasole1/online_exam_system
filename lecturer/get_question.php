<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'lecturer') {
    exit(json_encode(['error' => 'Unauthorized']));
}

$host = 'localhost';
$dbname = 'exam_system_db';
$user = 'root';
$pass = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    exit(json_encode(['error' => $e->getMessage()]));
}

$question_id = (int)$_GET['id'];
$lecturer_id = $_SESSION['user_id'];

$stmt = $pdo->prepare("SELECT * FROM question_bank WHERE id = ? AND created_by = ?");
$stmt->execute([$question_id, $lecturer_id]);
$question = $stmt->fetch();

if ($question) {
    echo json_encode($question);
} else {
    echo json_encode(['error' => 'Question not found']);
}
?>
