<?php
session_start();
require_once 'db_connect.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
  echo json_encode(['status' => 'error', 'message' => 'Not logged in']);
  exit();
}

$userId = (int)$_SESSION['user_id'];
$lessonId = isset($_POST['lesson_id']) ? (int)$_POST['lesson_id'] : 0;
$progress = isset($_POST['progress_percent']) ? (int)$_POST['progress_percent'] : 0;

if ($lessonId <= 0) {
  echo json_encode(['status' => 'error', 'message' => 'Invalid lesson ID']);
  exit();
}

try {
  // Check whether a progress record already exists.
  $check = $conn->prepare("SELECT progress_id FROM user_progress WHERE user_id=? AND lesson_id=?");
  $check->bind_param("ii", $userId, $lessonId);
  $check->execute();
  $result = $check->get_result();

  if ($result->num_rows > 0) {
    // Update the existing progress record.
    $update = $conn->prepare("UPDATE user_progress SET progress_percent=?, last_accessed=NOW() WHERE user_id=? AND lesson_id=?");
    $update->bind_param("iii", $progress, $userId, $lessonId);
    $update->execute();
    $update->close();
  } else {
    // Create a progress record.
    $insert = $conn->prepare("INSERT INTO user_progress (user_id, lesson_id, progress_percent, last_accessed) VALUES (?,?,?,NOW())");
    $insert->bind_param("iii", $userId, $lessonId, $progress);
    $insert->execute();
    $insert->close();
  }

  echo json_encode(['status' => 'success', 'message' => 'Progress saved']);
} catch (Exception $e) {
  echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}

$conn->close();
