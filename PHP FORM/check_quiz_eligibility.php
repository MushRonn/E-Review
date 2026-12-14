<?php
session_start();
require_once '../PHP FORM/db_connect.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Not logged in']);
    exit();
}

$user_id = $_SESSION['user_id'];
$category = $_GET['category'] ?? '';

if ($category === '') {
    echo json_encode(['status' => 'error', 'message' => 'Category not provided']);
    exit();
}

// Count all lessons in the requested category.
$stmt = $conn->prepare("SELECT COUNT(*) AS total FROM lessons WHERE category = ?");
$stmt->bind_param("s", $category);
$stmt->execute();
$result = $stmt->get_result()->fetch_assoc();
$total = (int) $result['total'];

// Count lessons the user has completed.
$stmt = $conn->prepare("
    SELECT COUNT(*) AS completed 
    FROM user_progress up
    INNER JOIN lessons l ON up.lesson_id = l.lesson_id
    WHERE up.user_id = ? AND l.category = ? AND up.progress_percent = 100
");
$stmt->bind_param("is", $user_id, $category);
$stmt->execute();
$result = $stmt->get_result()->fetch_assoc();
$completed = (int) $result['completed'];

if ($completed >= $total && $total > 0) {
    echo json_encode(['status' => 'ok', 'message' => 'Eligible for quiz']);
} else {
    echo json_encode(['status' => 'locked', 'message' => "Complete all lessons first ($completed / $total)"]);
}

$conn->close();
?>
