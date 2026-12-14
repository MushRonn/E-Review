<?php
// Render the current month's schedule.
require_once __DIR__ . '/../PHP FORM/db_connect.php';

$year = date("Y");
$currentMonth = (int)date("n"); // Calendar month number, from 1 to 12.
$monthName = date("F", mktime(0,0,0,$currentMonth,1,$year));

// Load events for the current month.
$stmt = $conn->prepare("
    SELECT id, title, description, event_date
    FROM events
    WHERE MONTH(event_date) = ? AND YEAR(event_date) = ?
    ORDER BY event_date ASC
");
$stmt->bind_param("ii", $currentMonth, $year);
$stmt->execute();
$result = $stmt->get_result();

$eventsByDay = [];
while ($row = $result->fetch_assoc()) {
    $day = (int)date('j', strtotime($row['event_date']));
    if (!isset($eventsByDay[$day])) $eventsByDay[$day] = [];
    $eventsByDay[$day][] = $row;
}

$stmt->close();
$conn->close();

// Calculate the number and weekday position of the month's days.
$firstDayTimestamp = mktime(0, 0, 0, $currentMonth, 1, $year);
$daysInMonth = date("t", $firstDayTimestamp);
$startDay = date("N", $firstDayTimestamp);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>E-Review | Schedule</title>
  <link rel="stylesheet" href="../css/style.css">
  <link rel="stylesheet" href="../css/schedule_user.css">
  <link href="https://fonts.googleapis.com/css2?family=Tenor+Sans&display=swap" rel="stylesheet">
</head>
<body>
  <div class="bg">
    <img src="../imgs/image.png" alt="Background">
  </div>

  <header>
    <div class="logo">
      <img src="../imgs/logo.png" alt="Website Logo">
    </div>
    <nav>
      <a href="../pages/home.php">Home</a>
      <a href="../pages/schedule.php" class="active">Schedule</a>
      <a href="../user/profile.php">Profile</a>
      <a href="../pages/about.php">About us</a>
    </nav>
    <a href="../PHP FORM/logout.php" class="login-btn">Log Out</a>
  </header>

  <section class="schedule-container">
    <div class="schedule-header">
      <h1>ICT LESSON SCHEDULE - <?php echo $year; ?></h1>
      <div class="grade-select">
        <button>GRADE 12</button>
      </div>
    </div>

    <div class="calendar current-month">
      <div class="month-header">
        <h2><?php echo $monthName . " " . $year; ?></h2>
      </div>

      <div class="weekdays">
        <div>Mon</div><div>Tue</div><div>Wed</div>
        <div>Thu</div><div>Fri</div><div>Sat</div><div>Sun</div>
      </div>

      <div class="days">
        <?php
        // Render empty cells before the first day of the month.
        for ($i = 1; $i < $startDay; $i++) {
            echo '<div class="day empty"></div>';
        }

        // Render each day of the month.
        for ($day = 1; $day <= $daysInMonth; $day++) {
            echo '<div class="day">';
            echo '<span class="day-number">' . $day . '</span>';

            if (isset($eventsByDay[$day])) {
                echo '<span class="dot" aria-hidden="true"></span>';
                echo '<div class="popup">';
                foreach ($eventsByDay[$day] as $ev) {
                    $title = htmlspecialchars($ev['title']);
                    $desc = htmlspecialchars($ev['description']);
                    $dateStr = htmlspecialchars(date('F j, Y', strtotime($ev['event_date'])));
                    echo "<p><strong>{$dateStr}</strong></p>";
                    echo "<p><strong>{$title}</strong></p>";
                    if (!empty($desc)) echo "<p>{$desc}</p>";
                    echo "<hr>";
                }
                echo '</div>';
            }

            echo '</div>';
        }

        // Complete the final calendar row with empty cells.
        $cellsUsed = ($startDay - 1) + $daysInMonth;
        $trailing = (7 - ($cellsUsed % 7)) % 7;
        for ($i = 0; $i < $trailing; $i++) echo '<div class="day empty"></div>';
        ?>
      </div>
    </div>
  </section>
</body>
</html>
