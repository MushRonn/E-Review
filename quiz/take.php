<?php
session_start();
require_once __DIR__ . '/../PHP FORM/db_connect.php';

if (!isset($_SESSION['user_id'])) {
  header('Location: ../PHP FORM/login.php');
  exit;
}

$userId  = (int)$_SESSION['user_id'];
$category = isset($_GET['category']) ? trim($_GET['category']) : '';
$quizId   = isset($_GET['quiz_id']) ? (int)$_GET['quiz_id'] : 0;

function clean($s) { return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8'); }

// List active quizzes when a category is provided without a quiz ID.
if ($quizId === 0 && $category !== '') {
  $stmt = $conn->prepare("
    SELECT q.quiz_id, q.title, q.quiz_type, q.time_limit, q.pass_score, q.created_at
    FROM quizzes q
    LEFT JOIN lessons l ON q.lesson_id = l.lesson_id
    WHERE LOWER(l.category) = LOWER(?) AND q.is_active = 1
    ORDER BY q.created_at DESC
  ");
  $stmt->bind_param('s', $category);
  $stmt->execute();
  $res = $stmt->get_result();
  $quizzes = $res->fetch_all(MYSQLI_ASSOC);
  $stmt->close();
  ?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title><?= clean($category) ?> Quizzes</title>
  <link rel="stylesheet" href="../css/style.css">
  <link href="https://fonts.googleapis.com/css2?family=Tenor+Sans&display=swap" rel="stylesheet">
  <style>
    body { font-family: 'Tenor Sans', sans-serif; color: #fff; }
    .quiz-list { max-width: 800px; margin: 60px auto; text-align: center; }
    .quiz-card { background: rgba(255,255,255,0.1); padding: 20px; border-radius: 8px; margin-bottom: 20px; }
    .quiz-card h3 { margin: 0 0 10px; color: #fff; }

    /* Styles for quiz navigation buttons. */
    .quiz-btn {
      display: inline-block;
      background: #4CAF50;
      color: #fff;
      padding: 10px 18px;
      border: none;
      border-radius: 8px;
      cursor: pointer;
      font-weight: 600;
      text-decoration: none;
      transition: background .25s ease, transform .06s ease;
    }
    .quiz-btn:hover { background: #45a049; }
    .quiz-btn:active { transform: translateY(1px); }
  </style>
</head>
<body>
  <div class="bg"><img src="../imgs/image.png" alt=""></div>
  <header>
    <div class="logo"><img src="../imgs/logo.png" alt="Logo"></div>
    <nav>
      <a href="../pages/home.php">Home</a>
      <a href="../pages/schedule.php">Schedule</a>
      <a href="../user/profile.php">Profile</a>
      <a href="../pages/about.php">About Us</a>
    </nav>
    <a href="../PHP FORM/logout.php" class="login-btn">Log Out</a>
  </header>

  <section class="quiz-list">
    <h2><?= clean($category) ?> Quizzes</h2>
    <?php if (empty($quizzes)): ?>
      <p>No quizzes available for this category yet.</p>
    <?php else: ?>
      <?php foreach ($quizzes as $q): ?>
        <div class="quiz-card">
          <h3><?= clean($q['title']) ?></h3>
          <p>
            Type: <?= clean($q['quiz_type']) ?> |
            Time Limit: <?= (int)$q['time_limit'] ?> mins |
            Passing Score: <?= (int)$q['pass_score'] ?>
          </p>
          <a href="take.php?quiz_id=<?= (int)$q['quiz_id'] ?>" class="quiz-btn" style="margin-top: 20px;">Take Quiz</a>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
    <a href="landing.php" class="quiz-btn" style="background:#666;">Back to Quizzes</a>
  </section>
</body>
</html>
<?php
  exit;
}

// Load and display the selected quiz when a quiz ID is provided.
if ($quizId > 0) {
  $stmt = $conn->prepare("
    SELECT qq.question_id, qq.question_text, qq.question_type, qq.points,
           qo.option_id, qo.option_text, qo.is_correct
    FROM quiz_questions qq
    LEFT JOIN quiz_options qo ON qq.question_id = qo.question_id
    WHERE qq.quiz_id = ?
    ORDER BY qq.sort_order ASC, qo.sort_order ASC
  ");
  $stmt->bind_param('i', $quizId);
  $stmt->execute();
  $res = $stmt->get_result();

  $questions = [];
  while ($row = $res->fetch_assoc()) {
    $qid = $row['question_id'];
    if (!isset($questions[$qid])) {
      $questions[$qid] = [
        'id' => $qid,
        'text' => $row['question_text'],
        'type' => $row['question_type'],
        'points' => $row['points'],
        'options' => []
      ];
    }
    if ($row['option_id']) {
      $questions[$qid]['options'][] = [
        'id' => $row['option_id'],
        'text' => $row['option_text']
      ];
    }
  }
  $stmt->close();
  ?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Take Quiz</title>
  <link rel="stylesheet" href="../css/style.css">
  <link href="https://fonts.googleapis.com/css2?family=Tenor+Sans&display=swap" rel="stylesheet">
  <style>
    body { font-family: 'Tenor Sans', sans-serif; color: #fff; }
    .quiz-container { max-width: 800px; margin: 50px auto; }
    .question { background: rgba(255,255,255,0.1); padding: 20px; border-radius: 8px; margin-bottom: 20px; }
    label { display: block; margin: 6px 0; }

    /* Styles for the quiz submission controls. */
    .quiz-btn {
      display: inline-block;
      background: #4CAF50;
      color: #fff;
      padding: 10px 18px;
      border: none;
      border-radius: 8px;
      cursor: pointer;
      font-weight: 600;
      text-decoration: none;
      transition: background .25s ease, transform .06s ease;
    }
    .quiz-btn:hover { background: #45a049; }
    .quiz-btn:active { transform: translateY(1px); }

    .quiz-actions { margin-top: 12px; text-align: center; }
  </style>
</head>
<body>
  <div class="bg"><img src="../imgs/image.png" alt=""></div>
  <header>
    <div class="logo"><img src="../imgs/logo.png" alt="Logo"></div>
    <nav>
      <a href="../pages/home.php">Home</a>
      <a href="../pages/schedule.php">Schedule</a>
      <a href="../user/profile.php">Profile</a>
      <a href="../pages/about.php">About Us</a>
    </nav>
    <a href="../PHP FORM/logout.php" class="login-btn">Log Out</a>
  </header>

  <section class="quiz-container">
    <?php if (empty($questions)): ?>
      <h2>No questions available for this quiz.</h2>
      <a href="landing.php" class="quiz-btn" style="background:#666;">Back to Quizzes</a>
    <?php else: ?>
      <form method="post" action="submit_quiz.php">
        <input type="hidden" name="quiz_id" value="<?= $quizId ?>">
        <?php foreach ($questions as $q): ?>
          <div class="question">
            <h3><?= clean($q['text']) ?></h3>
            <?php foreach ($q['options'] as $opt): ?>
              <label>
                <input type="radio" name="q<?= $q['id'] ?>" value="<?= $opt['id'] ?>">
                <?= clean($opt['text']) ?>
              </label>
            <?php endforeach; ?>
          </div>
        <?php endforeach; ?>
        <div class="quiz-actions">
          <button type="submit" class="quiz-btn">Submit Quiz</button>
        </div>
      </form>
    <?php endif; ?>
  </section>
</body>
</html>
<?php
  exit;
}
?>
