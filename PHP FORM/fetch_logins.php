<?php
session_start();
require_once 'db_connect.php';

if (!isset($_SESSION['admin_id'])) {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

$sql = "SELECT login_activity.id, login_activity.user_id, login_activity.role, 
               login_activity.login_time, login_activity.ip_address,
               users.username AS user_name
        FROM login_activity
        LEFT JOIN users ON login_activity.user_id = users.user_id
        ORDER BY login_activity.login_time DESC
        LIMIT 20";

$result = $conn->query($sql);
$logins = [];

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $logins[] = $row;
    }
}

echo json_encode($logins);
$conn->close();
?>
