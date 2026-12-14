<?php
// Return completed lesson IDs for the authenticated user.
session_start();
require_once __DIR__ . '/db_connect.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
  echo json_encode(['status' => 'error', 'message' => 'Not logged in']);
  exit;
}

$userId   = (int)($_GET['user_id'] ?? $_SESSION['user_id']);
$category = trim($_GET['category'] ?? '');
$language = trim($_GET['language'] ?? '');

$sql = "
  SELECT up.lesson_id
  FROM user_progress up
  JOIN lessons l ON l.lesson_id = up.lesson_id
  WHERE up.user_id = ?
    AND up.progress_percent >= 100
";

$params = [$userId];
$types  = 'i';

if ($category !== '') {
  $sql .= " AND LOWER(l.category) = LOWER(?)";
  $params[] = $category;
  $types   .= 's';
}
if ($language !== '') {
  // Apply the language filter when one is provided.
  $sql .= " AND LOWER(l.language) = LOWER(?)";
  $params[] = $language;
  $types   .= 's';
}

$stmt = $conn->prepare($sql);
if (!$stmt) {
  echo json_encode(['status' => 'error', 'message' => 'DB error']);
  exit;
}

$stmt->bind_param($types, ...$params);
$stmt->execute();
$res = $stmt->get_result();

$completed = [];
while ($row = $res->fetch_assoc()) {
  $completed[] = (int)$row['lesson_id'];
}
$stmt->close();

echo json_encode(['status' => 'success', 'completed' => $completed]);
