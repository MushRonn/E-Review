<?php
// Return events for the requested month and year.
require_once __DIR__ . '/db_connect.php';
header('Content-Type: application/json');

$year = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');
$month = isset($_GET['month']) ? (int)$_GET['month'] : (int)date('n');

if ($month < 1 || $month > 12) {
    echo json_encode([]);
    exit;
}

// Fetch events for the requested period.
$stmt = $conn->prepare("
    SELECT id, title, description, event_date, created_at
    FROM events
    WHERE MONTH(event_date) = ? AND YEAR(event_date) = ?
    ORDER BY event_date ASC
");
$stmt->bind_param("ii", $month, $year);
$stmt->execute();
$result = $stmt->get_result();

$events = [];
while ($row = $result->fetch_assoc()) {
    // Include the day number for client-side grouping.
    $day = (int)date('j', strtotime($row['event_date']));
    $events[] = [
        'id' => $row['id'],
        'title' => $row['title'],
        'description' => $row['description'],
        'event_date' => $row['event_date'],
        'day' => $day,
        'created_at' => $row['created_at']
    ];
}

$stmt->close();
$conn->close();

echo json_encode($events);
