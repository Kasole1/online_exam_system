<?php
session_start();
header('Content-Type: application/json');

if (!isset($_GET['exam_id'])) {
    echo json_encode(['error' => 'No exam ID provided']);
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
    echo json_encode(['error' => $e->getMessage()]);
    exit;
}

$stmt = $pdo->prepare("SELECT title, exam_code FROM exams WHERE id = ?");
$stmt->execute([$_GET['exam_id']]);
$exam = $stmt->fetch();

if ($exam) {
    echo json_encode($exam);
} else {
    echo json_encode(['error' => 'Exam not found']);
}
?>
