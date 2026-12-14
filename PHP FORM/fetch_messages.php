<?php
session_start();
require_once 'db_connect.php';

if (!isset($_SESSION['admin_id'])) {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

$sql = "SELECT message_id, user_id, name, email, subject, message, is_read, created_at 
        FROM messages 
        ORDER BY created_at DESC";

$result = $conn->query($sql);
$messages = [];

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $row['is_read'] = $row['is_read'] ? true : false;
        $messages[] = $row;
    }
}

echo json_encode($messages);
$conn->close();
?>
