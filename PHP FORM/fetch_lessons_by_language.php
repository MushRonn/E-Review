<?php
require_once 'db_connect.php';

header('Content-Type: application/json');

// Require a language filter.
if (!isset($_GET['language'])) {
    echo json_encode([]);
    exit();
}

$language = $_GET['language'];

$stmt = $conn->prepare("SELECT lesson_id, title, description, content, language FROM lessons WHERE language = ? ORDER BY created_at ASC");
$stmt->bind_param("s", $language);
$stmt->execute();
$result = $stmt->get_result();

$lessons = [];
while ($row = $result->fetch_assoc()) {
    $lessons[] = $row;
}

echo json_encode($lessons);
?>
