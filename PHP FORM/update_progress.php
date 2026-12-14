<?php
session_start();
require_once 'db_connect.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Not authenticated']);
    exit();
}

$data = json_decode(file_get_contents("php://input"), true);
$userId = (int)$_SESSION['user_id'];
$lessonId = (int)($data['lesson_id'] ?? 0);
$progressPercent = (int)($data['progress_percent'] ?? 0);

if (!$lessonId) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid lesson ID']);
    exit();
}

// Check whether a progress record already exists.
$stmt = $conn->prepare("SELECT progress_id FROM user_progress WHERE user_id=? AND lesson_id=?");
$stmt->bind_param("ii", $userId, $lessonId);
$stmt->execute();
$res = $stmt->get_result();

if ($res->num_rows > 0) {
    // Update the existing progress record.
    $update = $conn->prepare("UPDATE user_progress SET progress_percent=?, last_accessed=NOW() WHERE user_id=? AND lesson_id=?");
    $update->bind_param("iii", $progressPercent, $userId, $lessonId);
    $update->execute();
    $update->close();
} else {
    // Create a progress record.
    $insert = $conn->prepare("INSERT INTO user_progress (user_id, lesson_id, progress_percent, last_accessed) VALUES (?, ?, ?, NOW())");
    $insert->bind_param("iii", $userId, $lessonId, $progressPercent);
    $insert->execute();
    $insert->close();
}

$stmt->close();
$conn->close();

echo json_encode(['status' => 'success']);
