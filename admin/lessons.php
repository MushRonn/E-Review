<?php
session_start();
require_once '../PHP FORM/db_connect.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../PHP FORM/login.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Lessons - Admin Panel</title>
    <link rel="stylesheet" href="../css/admin.css">
    <!-- Load the dashboard script once. -->
    <script src="../JS/admin.js" defer></script>
</head>
<body>
    <div class="admin-container">
        <h1>Manage Lessons</h1>
        <button id="addLessonBtn" class="add-btn">+ Add Lesson</button>

        <!-- Keep the table header and lesson rows at seven columns. -->
        <table id="lessonsTable" class="lesson-table">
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
            <tbody>
                <?php
                $query = "SELECT * FROM lessons ORDER BY created_at DESC";
                $result = $conn->query($query);
                if ($result && $result->num_rows > 0) {
                    while ($row = $result->fetch_assoc()) {
                        echo "<tr>
                            <td>{$row['lesson_id']}</td>
                            <td>{$row['title']}</td>
                            <td>{$row['category']}</td>
                            <td>{$row['language']}</td>
                            <td>" . htmlspecialchars($row['created_by'] ?? '', ENT_QUOTES) . "</td>
                            <td>{$row['created_at']}</td>
                            <td>
                                <a href='../PHP FORM/edit_lesson.php?id={$row['lesson_id']}' class='edit-btn'>Edit</a>
                                <a href='../PHP FORM/delete_lesson.php?id={$row['lesson_id']}' class='delete-btn' onclick='return confirm(\"Delete this lesson?\")'>Delete</a>
                            </td>
                        </tr>";
                    }
                } else {
                    echo "<tr><td colspan='7'>No lessons found</td></tr>";
                }
                ?>
            </tbody>
        </table>
    </div>

    <!-- Lesson editor dialog. -->
    <div id="lessonModal" class="modal hidden">
        <div class="modal-content">
            <span class="close-btn" id="closeModal">&times;</span>
            <h2 id="modalTitle">Add Lesson</h2>

            <form id="lessonForm" action="../PHP FORM/add_lesson.php" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="lesson_id" id="lesson_id">

                <label for="title">Title:</label>
                <input type="text" name="title" id="title" required>

                <label for="description">Description:</label>
                <textarea name="description" id="description" required></textarea>

                <label for="category">Category:</label>
                <select name="category" id="category" required>
                    <option value="">-- Select Category --</option>
                    <option value="Programming">Programming</option>
                    <option value="Animation">Animation</option>
                </select>

                <div id="languageSection" style="display:none;">
                    <label for="language">Language / Tool</label>
                    <select name="language" id="language">
                        <option value="">-- Select Language/Tool --</option>
                    </select>
                </div>
                 <!-- Animation lesson upload controls. -->
                <div id="uploadSection" style="display:none;">
                       <label for="file">Upload File:</label>
                         <input type="file" name="file" id="file" accept="image/*,video/*">
                        <img id="imagePreview" style="display:none; max-width:200px; margin-top:10px;">
                        </div>

                <label for="content">Content:</label>
                <textarea name="content" id="content" rows="5" required></textarea>

                <label for="expected_output">Expected Output (for Programming):</label>
                <textarea name="expected_output" id="expected_output" rows="3"></textarea>
                <button type="submit" class="save-btn">Save Lesson</button>
            </form>
        </div>
    </div>
</body>
</html>
