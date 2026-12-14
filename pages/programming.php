<?php
session_start();
require_once '../PHP FORM/db_connect.php';

if (!isset($_SESSION['user_id'])) {
  header('Location: ../PHP FORM/login.php');
  exit;
}
$userId = (int)$_SESSION['user_id'];

// Load programming lessons grouped by language.
$lessonQuery = $conn->query("SELECT * FROM lessons WHERE category='Programming' ORDER BY language, lesson_id ASC");
$lessons = [];
while ($row = $lessonQuery->fetch_assoc()) {
    $lang = $row['language'];
    if (!isset($lessons[$lang])) $lessons[$lang] = [];
    $lessons[$lang][] = [
        'lesson_id'   => $row['lesson_id'],
        'title'       => $row['title'],
        'description' => $row['description'],
        'content'     => $row['content']
    ];
}
$jsonLessons = json_encode($lessons);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>E-Review | Programming</title>
  <link rel="stylesheet" href="../css/style.css">
  <link href="https://fonts.googleapis.com/css2?family=Tenor+Sans&display=swap" rel="stylesheet">
</head>
<body>
  <!-- Page background. -->
  <div class="bg"><img src="../imgs/image.png" alt="Background"></div>

  <!-- Site header. -->
  <header>
    <div class="logo"><img src="../imgs/logo.png" alt="Website Logo"></div>
    <nav>
      <a href="../pages/home.php">Home</a>
      <a href="../pages/schedule.php">Schedule</a>
      <a href="../user/profile.php">Profile</a>
      <a href="../pages/about.php">About Us</a>
    </nav>
    <a href="../PHP FORM/logout.php" class="login-btn">Log Out</a>
  </header>

  <!-- Programming lesson navigation and content. -->
  <section class="lesson-section">
    <div class="lesson-lang">
      <button class="active" data-lang="HTML">HTML</button>
      <button data-lang="CSS">CSS</button>
      <button data-lang="C++">C++</button>
      <button data-lang="JavaScript">JavaScript</button>
    </div>

    <div class="lesson-wrapper">
      <div class="lesson-nav-column">
        <div class="sidebar"></div>
      </div>

      <div class="content">
        <p>Choose a lesson to begin.</p>
        <div id="quizContainer" style="margin-top:12px;display:none;">
          <a id="takeQuizBtn" class="next-lesson-btn" href="#">Take Quiz</a>
        </div>
      </div>
    </div>
  </section>

  <!-- Code practice area. -->
  <section class="practice">
    <h3>Try it Yourself!</h3>
    <p>Write your code below and press 'Run' to see the result.</p>

    <div class="code-runner-container">
      <div class="editor-area">
        <h4>Code Editor</h4>
        <textarea id="code-editor" spellcheck="false"></textarea>
        <button id="run-btn" class="run-btn">Run Code</button>
      </div>
      <div class="output-area">
        <h4>Output Result</h4>
        <iframe id="code-output" title="Code Output"></iframe>
      </div>
    </div>

    <div class="next-lesson-container">
      <button id="nextLessonBtn" class="next-lesson-btn" disabled>Next Lesson</button>
    </div>

    <div id="nextLessonModal" class="modal-overlay" style="display:none;">
      <div class="modal-box">
        <h2>Lesson Complete!</h2>
        <p>Proceed to the next lesson?</p>
        <div class="modal-actions">
          <button id="proceedBtn" class="confirm-btn">Yes</button>
          <button id="closeModalBtn" class="cancel-btn">Cancel</button>
        </div>
      </div>
    </div>
  </section>

  <script>
    // Expose the lesson data and authenticated user ID to the page script.
    const lessonData = <?= $jsonLessons ?>;
    const USER_ID    = <?= $userId ?>;
  </script>

  <script src="../JS/script.js"></script>


</body>
</html>
