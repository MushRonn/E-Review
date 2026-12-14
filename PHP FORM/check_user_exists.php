<?php
require_once "db_connect.php";
header('Content-Type: application/json');

$response = ['exists' => false];

if (isset($_GET['username'])) {
    $username = $_GET['username'];
    $stmt = $conn->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    $response['exists'] = $result->num_rows > 0;
}

if (isset($_GET['email'])) {
    $email = $_GET['email'];
    $stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    $response['exists'] = $result->num_rows > 0;
}

echo json_encode($response);
