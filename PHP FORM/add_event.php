<?php
require_once 'db_connect.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $date = $_POST['event_date'] ?? '';
    $title = $_POST['event_title'] ?? '';
    $description = $_POST['event_description'] ?? '';

    if (empty($date) || empty($title) || empty($description)) {
        echo json_encode(['success' => false, 'message' => 'Please fill in all required fields.']);
        exit;
    }

    $stmt = $conn->prepare("INSERT INTO events (event_date, title, description) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $date, $title, $description);

    if ($stmt->execute()) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $stmt->error]);
    }

    $stmt->close();
    $conn->close();
}
?>
