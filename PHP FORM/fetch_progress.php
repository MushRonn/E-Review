<?php
session_start();
require_once 'db_connect.php';

if (!isset($_SESSION['admin_id'])) {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

$sql = "SELECT user_progress.progress_id, user_progress.user_id, user_progress.lesson_id, 
               user_progress.semester, user_progress.progress_percent, user_progress.completed, 
               user_progress.date_updated, users.username AS user_name, lesson.title AS lesson_title
        FROM user_progress
        JOIN users ON user_progress.user_id = users.user_id
        JOIN lesson ON user_progress.lesson_id = lesson.lesson_id
        ORDER BY user_progress.date_updated DESC";

$result = $conn->query($sql);
$progress = [];

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $progress[] = $row;
    }
}

echo json_encode($progress);
$conn->close();
?>
