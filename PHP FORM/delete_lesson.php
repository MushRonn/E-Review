<?php
session_start();
require_once 'db_connect.php';

if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

$lesson_id = $_POST['lesson_id'] ?? '';

if ($lesson_id) {
    $stmt = $conn->prepare("DELETE FROM lessons WHERE lesson_id = ?");
    $stmt->bind_param('i', $lesson_id);
    $stmt->execute();

    echo json_encode(['status' => 'success']);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid lesson ID']);
}
?>
