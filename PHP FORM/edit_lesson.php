<?php
session_start();
require_once 'db_connect.php';
header('Content-Type: application/json');

if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

$lesson_id = isset($_POST['lesson_id']) ? (int)$_POST['lesson_id'] : 0;
$title = trim($_POST['title'] ?? '');
$description = trim($_POST['description'] ?? '');
$category = trim($_POST['category'] ?? '');
$language = trim($_POST['language'] ?? '');
$animation_tool = trim($_POST['animation_tool'] ?? '');
$content = trim($_POST['content'] ?? '');
$expected_output = trim($_POST['expected_output'] ?? '');

if ($lesson_id <= 0 || $title === '' || $description === '' || $category === '' || $content === '') {
    echo json_encode(['status' => 'error', 'message' => 'Incomplete data']);
    exit;
}

// Process an optional file upload.
$file_path = null;
if (!empty($_FILES['file']['tmp_name']) && $_FILES['file']['error'] === 0) {
    $mimeType = mime_content_type($_FILES['file']['tmp_name']);
    $fileData = base64_encode(file_get_contents($_FILES['file']['tmp_name']));
    $file_path = "data:$mimeType;base64,$fileData";
}

// Resolve the language or animation tool for this lesson.
$final_language = '';
if ($category === 'Programming') {
    if ($language === '') {
        echo json_encode(['status' => 'error', 'message' => 'Select a programming language.']);
        exit;
    }
    $final_language = $language;
} elseif ($category === 'Animation') {
    $final_language = $animation_tool;
} else {
    $final_language = $language;
}

// Update the file path only when a replacement file was uploaded.
if ($file_path !== null) {
    $stmt = $conn->prepare("
        UPDATE lessons
        SET title=?, description=?, category=?, language=?, content=?, file_path=?, expected_output=?
        WHERE lesson_id=?
    ");
    $stmt->bind_param('sssssssi', $title, $description, $category, $final_language, $content, $file_path, $expected_output, $lesson_id);
} else {
    $stmt = $conn->prepare("
        UPDATE lessons
        SET title=?, description=?, category=?, language=?, content=?, expected_output=?
        WHERE lesson_id=?
    ");
    $stmt->bind_param('ssssssi', $title, $description, $category, $final_language, $content, $expected_output, $lesson_id);
}

if (!$stmt) {
    echo json_encode(['status' => 'error', 'message' => 'Prepare failed: ' . $conn->error]);
    exit;
}

if ($stmt->execute()) {
    echo json_encode(['status' => 'success']);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $stmt->error]);
}

$stmt->close();
$conn->close();
?>
