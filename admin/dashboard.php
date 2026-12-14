<?php
session_start();
require_once '../PHP FORM/db_connect.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: admin_login.php');
    exit();
}

// Load scheduled events for the dashboard.
$events = [];
$result = $conn->query("SELECT * FROM events ORDER BY event_date ASC");
while ($row = $result->fetch_assoc()) {
    $events[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | E-REVIEW</title>
    <link rel="stylesheet" href="../css/admin.css">
    <link rel="stylesheet" href="../css/schedule_admin.css">

</head>
<body>
    <div class="admin-container">
        <!-- Dashboard navigation. -->
        <aside class="sidebar">
            <h2 class="logo">E-REVIEW Admin</h2>
            <ul class="nav">
                <li class="active" data-tab="lessons">Lessons</li>
                <li data-tab="progress">User Progress</li>
                <li data-tab="messages">Messages</li>
                <li data-tab="logins">Recent Logins</li>
                <li data-tab="schedule">Schedule</li>
                <li><a href="../admin/quiz.php">Quizzes</a></li>
                <li><a href="../admin/allowlist.php">Allowlist</a></li>
                <li><a href="../PHP FORM/logout.php">Logout</a></li>
            </ul>
        </aside>

        <!-- Dashboard sections. -->
        <main class="content">
            <!-- Lesson management. -->
            <section id="lessons" class="tab-content active">
                <div class="header">
                    <h2>Lesson Management</h2>
                    <button id="addLessonBtn" class="primary-btn">Add Lesson</button>
                </div>
                <table id="lessonsTable">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Title</th>
                            <th>Category</th>
                            <th>Language</th>
                            <th>Created By</th>
                            <th>Created At</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </section>

            <!-- User progress. -->
            <section id="progress" class="tab-content">
                <h2>User Progress</h2>
                <table id="progressTable">
                    <thead>
                        <tr>
                            <th>User ID</th>
                            <th>Lesson ID</th>
                            <th>Semester</th>
                            <th>Progress (%)</th>
                            <th>Completed</th>
                            <th>Date Updated</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </section>

            <!-- User messages. -->
            <section id="messages" class="tab-content">
                <h2>User Messages</h2>
                <table id="messagesTable">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Subject</th>
                            <th>Message</th>
                            <th>Date Sent</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </section>

            <!-- Recent login activity. -->
            <section id="logins" class="tab-content">
                <h2>Recent Logins</h2>
                <table id="loginsTable">
                    <thead>
                        <tr>
                            <th>User ID</th>
                            <th>Role</th>
                            <th>Login Time</th>
                            <th>IP Address</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </section>

            <!-- Schedule management. -->
            <section id="schedule" class="tab-content">
                <div class="header">
                    <h2>Schedule Management</h2>
                    <button id="addScheduleBtn" class="primary-btn">Add Event</button>
                </div>

                <table class="schedule-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Title</th>
                            <th>Description</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="eventTableBody">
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
                            <tr><td colspan="4" style="text-align:center;">No events scheduled yet.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </section>
        </main>
    </div>

    <!-- Lesson editor dialog. -->
    <div id="lessonModal" class="modal hidden">
        <div class="modal-content">
            <h3 id="modalTitle">Add Lesson</h3>
            <form id="lessonForm" enctype="multipart/form-data">
                <input type="hidden" name="lesson_id" id="lesson_id">

                <label>Title</label>
                <input type="text" name="title" id="title" required>

                <label>Description</label>
                <textarea name="description" id="description" required></textarea>

                <label for="category">Category</label>
                <select name="category" id="category" required>
                    <option value="">-- Select Category --</option>
                    <option value="Programming">Programming</option>
                    <option value="Animation">Animation</option>
                    <option value="Quiz">Quiz</option>
                </select>

                <div id="languageSection" style="display:none;">
                    <label for="language">Language</label>
                    <select name="language" id="language">
                        <option value="">-- Select Language --</option>
                        <option value="HTML">HTML</option>
                        <option value="CSS">CSS</option>
                        <option value="JavaScript">JavaScript</option>
                        <option value="C++">C++</option>
                    </select>
                </div>

                <div id="fileSection" style="display:none;">
                    <label for="animation_tool">Animation Tool</label>
                    <select name="animation_tool" id="animation_tool">
                        <option value="">-- Select Tool --</option>
                        <option value="Photoshop">Photoshop</option>
                        <option value="3ds Max">3ds Max</option>
                    </select>

                    <label>Upload File</label>
                    <input type="file" name="file" id="file" accept="image/*,video/*">
                </div>

                <label>Content</label>
                <textarea name="content" id="content" required></textarea>

                <button type="submit" class="primary-btn">Save</button>
                <button type="button" class="secondary-btn" id="closeModal">Cancel</button>
            </form>
        </div>
    </div>

    <!-- Schedule event dialog. -->
    <div id="scheduleModal" class="modal">
        <div class="modal-content">
            <span class="close" id="closeScheduleModal">&times;</span>
            <h3>Add Event</h3>
            <form id="addEventForm">
                <label>Date</label>
                <input type="date" name="event_date" required>

                <label>Title</label>
                <input type="text" name="event_title" required>

                <label>Description</label>
                <textarea name="event_description" required></textarea>

                <button type="submit" class="primary-btn">Add Event</button>
            </form>
        </div>
    </div>

    <script src="../JS/admin.js"></script>
</body>
</html>
