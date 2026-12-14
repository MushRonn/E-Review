<?php
// Display quiz options based on the user's lesson progress.
session_start();
require_once __DIR__ . '/../PHP FORM/db_connect.php';

if (!isset($_SESSION['user_id'])) {
  header('Location: ../PHP FORM/login.php');
  exit;
}

$userId = (int)$_SESSION['user_id'];

/**
 * Determine whether the user completed every lesson in a category.
 * Category matching is case-insensitive.
 */
function can_take(mysqli $conn, int $userId, string $category): array {
  $sql = "
    SELECT
      COUNT(*) AS total_lessons,
      SUM(CASE WHEN COALESCE(up.progress_percent, 0) >= 100 THEN 1 ELSE 0 END) AS done_lessons
    FROM lessons l
    LEFT JOIN user_progress up
      ON up.lesson_id = l.lesson_id
     AND up.user_id   = ?
    WHERE LOWER(l.category) = LOWER(?)
  ";
  $stmt = $conn->prepare($sql);
  if (!$stmt) return ['ok' => false, 'error' => 'DB prepare failed'];
  $stmt->bind_param('is', $userId, $category);
  $stmt->execute();
  $res  = $stmt->get_result();
  $row  = $res ? $res->fetch_assoc() : null;
  $stmt->close();

  if (!$row) return ['ok' => false, 'error' => 'No data'];

  $total = (int)$row['total_lessons'];
  $done  = (int)$row['done_lessons'];
  $ok    = ($total > 0 && $done >= $total);

  return [
    'ok'        => $ok,
    'total'     => $total,
    'done'      => $done,
    'category'  => $category
  ];
}

// Check eligibility for each learning area.
$prog = can_take($conn, $userId, 'Programming');
$anim = can_take($conn, $userId, 'Animation');

// Display eligibility details when the debug query parameter is enabled.
if (!empty($_GET['debug'])) {
  echo "<pre style='color:#fff;background:#111;padding:15px;border-radius:8px'>";
  echo "USER ID: {$userId}\n";
  foreach ([$prog, $anim] as $r) {
    echo "{$r['category']}: done {$r['done']} / total {$r['total']} (ok: " . ($r['ok'] ? 'yes' : 'no') . ")\n";
  }
  echo "</pre>";
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Quiz</title>
  <link rel="stylesheet" href="../css/style.css">
  <link href="https://fonts.googleapis.com/css2?family=Tenor+Sans&display=swap" rel="stylesheet" />
  <style>
    body { color: #fff; font-family: 'Tenor Sans', sans-serif; }
    .quiz-hero {
      max-width: 900px;
      margin: 40px auto;
    }
    .quiz-hero h2 {
      color: #fff;
      margin-bottom: 25px;
      text-align: center;
      font-size: 42px;
    }
    .quiz-button-container {
      display: flex;
      flex-direction: column;
      justify-content: center;
      align-items: center;
      gap: 18px;
      margin-top: 30px;
    }
    .quiz-btn {
      text-decoration: none;
      display: inline-block;
      min-width: 240px;
      padding: 10px 20px;
      border-radius: 8px;
      color: #fff;
      background-color: #4CAF50;
      transition: background .25s ease;
    }
    .quiz-btn:hover { background-color: #45a049; }
    .quiz-btn.disabled {
      opacity: .5;
      pointer-events: none;
      background-color: #555;
    }
    small.status {
      display: block;
      font-size: 14px;
      opacity: .8;
    }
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

  <section class="quiz-hero">
    <h2>Choose a Quiz</h2>

    <div class="quiz-button-container">
      <a
        href="<?= $prog['ok'] ? 'take.php?category=Programming' : 'javascript:void(0)'; ?>"
        class="quiz-btn <?= $prog['ok'] ? '' : 'disabled'; ?>"
        title="<?= $prog['ok'] ? '' : 'Finish all Programming lessons to unlock'; ?>"
      >
        Programming Quiz
        <small class="status">
          <?= "{$prog['done']} / {$prog['total']} lessons completed"; ?>
        </small>
      </a>

      <a
        href="<?= $anim['ok'] ? 'take.php?category=Animation' : 'javascript:void(0)'; ?>"
        class="quiz-btn <?= $anim['ok'] ? '' : 'disabled'; ?>"
        title="<?= $anim['ok'] ? '' : 'Finish all Animation lessons to unlock'; ?>"
      >
        Animation Quiz
        <small class="status">
          <?= "{$anim['done']} / {$anim['total']} lessons completed"; ?>
        </small>
      </a>
    </div>
  </section>
</body>
</html>
