<?php
require_once 'db_connect.php';

$query = "SELECT * FROM lessons ORDER BY created_at DESC";
$result = $conn->query($query);

$lessons = [];
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $lessons[] = $row;
    }
}
echo json_encode($lessons);
?>
