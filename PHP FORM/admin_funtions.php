<?php
require 'db_connect.php';

function countUsers($conn) {
    return $conn->query("SELECT COUNT(*) AS total FROM users WHERE role='user'")->fetch_assoc()['total'];
}

function countLessons($conn) {
    return $conn->query("SELECT COUNT(*) AS total FROM lessons")->fetch_assoc()['total'];
}

function countMessages($conn) {
    return $conn->query("SELECT COUNT(*) AS total FROM messages")->fetch_assoc()['total'];
}
?>
