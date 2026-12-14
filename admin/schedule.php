<?php
session_start();
require_once '../PHP FORM/db_connect.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: admin_login.php');
    exit();
}

// Load all scheduled events.
$events = [];
$result = $conn->query("SELECT * FROM events ORDER BY event_date ASC");
while ($row = $result->fetch_assoc()) {
    $events[] = $row;
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Schedule Management | E-REVIEW Admin</title>
    <link rel="stylesheet" href="../css/admin.css">
    <link rel="stylesheet" href="../css/schedule_admin.css">
</head>
<body>
    <div class="admin-container">
        <!-- Admin navigation. -->
        <aside class="sidebar">
            <h2 class="logo">E-REVIEW Admin</h2>
            <ul class="nav">
                <li><a href="../admin/dashboard.php">Dashboard</a></li>
                <li><a href="../admin/lessons.php">Lessons</a></li>
                <li><a href="../admin/messages.php">Messages</a></li>
                <li><a href="../admin/schedule.php" class="active">Schedule</a></li>
                <li><a href="../PHP FORM/logout.php">Logout</a></li>
            </ul>
        </aside>

        <!-- Schedule management. -->
        <main class="content">
            <div class="header">
                <h2>Schedule Management</h2>
                <button id="addEventBtn" class="primary-btn">Add Event</button>
            </div>
            <section class="schedule-section">
                <table class="schedule-table" >
                    <thead>
                        <tr>
                            <th sty>Date</th>
                            <th>Title</th>
                            <th>Description</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($events)): ?>
                            <?php foreach ($events as $event): ?>
                                <tr>
                                    <td><?= htmlspecialchars($event['event_date']) ?></td>
                                    <td><?= htmlspecialchars($event['title']) ?></td>
                                    <td><?= htmlspecialchars($event['description']) ?></td>
                                    <td>
                                        <form method="POST" action="../PHP FORM/delete_event.php" style="display:inline;">
                                            <input type="hidden" name="id" value="<?= $event['id'] ?>">
                                            <button type="submit" class="secondary-btn">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="4" style="text-align:center;">No events found.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </section>
        </main>
    </div>

    <!-- Event creation dialog. -->
    <div id="eventModal" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <h3>Add Event</h3>
            <form id="addEventForm">
                <label for="event_date">Date</label>
                <input type="date" name="event_date" id="event_date" required>

                <label for="event_title">Title</label>
                <input type="text" name="event_title" id="event_title" required>

                <label for="event_description">Description</label>
                <textarea name="event_description" id="event_description" required></textarea>

                <button type="submit" class="primary-btn">Add Event</button>
            </form>
        </div>
    </div>

    <script>
        // Open and close the event dialog.
        const modal = document.getElementById("eventModal");
        const closeModal = document.querySelector(".close");
        const openBtn = document.getElementById("addEventBtn");

        openBtn.onclick = () => modal.style.display = "flex";
        closeModal.onclick = () => modal.style.display = "none";
        window.onclick = (e) => { if (e.target == modal) modal.style.display = "none"; };

        // Submit the new event asynchronously.
        document.getElementById("addEventForm").addEventListener("submit", async function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            const response = await fetch("../PHP FORM/add_event.php", {
                method: "POST",
                body: formData
            });
            const result = await response.json();
            if (result.success) {
                alert("Event added successfully!");
                location.reload();
            } else {
                alert(result.message || "Failed to add event.");
            }
        });
    </script>
</body>
</html>
