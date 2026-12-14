<?php
// Grade a submitted quiz and display the result.
session_start();
require_once __DIR__ . '/../PHP FORM/db_connect.php';

if (!isset($_SESSION['user_id'])) {
  header('Location: ../PHP FORM/login.php');
  exit;
}

function clean($s) { return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8'); }

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header('Location: landing.php');
  exit;
}

$userId = (int)$_SESSION['user_id'];
$quizId = isset($_POST['quiz_id']) ? (int)$_POST['quiz_id'] : 0;
if ($quizId <= 0) { die('Invalid quiz.'); }

/* Load the quiz title and passing score. */
$quizMeta = null;
if ($stmt = $conn->prepare("SELECT title, pass_score FROM quizzes WHERE quiz_id = ?")) {
  $stmt->bind_param('i', $quizId);
  $stmt->execute();
  $res = $stmt->get_result();
  $quizMeta = $res->fetch_assoc();
  $stmt->close();
}
if (!$quizMeta) { die('Quiz not found.'); }

/* Load questions, answer options, and correct answers. */
$sql = "
  SELECT
    qq.question_id, qq.points,
    qo.option_id, qo.option_text, qo.is_correct
  FROM quiz_questions qq
  LEFT JOIN quiz_options qo ON qo.question_id = qq.question_id
  WHERE qq.quiz_id = ?
  ORDER BY qq.sort_order ASC, qo.sort_order ASC
";
$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $quizId);
$stmt->execute();
$res = $stmt->get_result();

$questions   = [];
$totalPoints = 0;

while ($row = $res->fetch_assoc()) {
  $qid = (int)$row['question_id'];
  if (!isset($questions[$qid])) {
    $questions[$qid] = [
      'points'       => (int)$row['points'],
      'correct_id'   => null,
      'correct_text' => null,
      'options'      => []
    ];
    $totalPoints += (int)$row['points'];
  }
  if ($row['option_id'] !== null) {
    $optId  = (int)$row['option_id'];
    $optTxt = (string)$row['option_text'];
    $questions[$qid]['options'][$optId] = $optTxt;
    if ((int)$row['is_correct'] === 1) {
      $questions[$qid]['correct_id']   = $optId;
      $questions[$qid]['correct_text'] = $optTxt;
    }
  }
}
$stmt->close();

if (!$questions) { die('This quiz has no questions.'); }

/* Calculate the submitted score. */
$scorePoints = 0;
$answered    = 0;
$details     = [];

foreach ($questions as $qid => $meta) {
  $field      = 'q' . $qid;
  $selectedId = isset($_POST[$field]) ? (int)$_POST[$field] : 0;

  $selectedText = ($selectedId && isset($meta['options'][$selectedId]))
    ? $meta['options'][$selectedId]
    : null;

  $hasCorrect = ($meta['correct_id'] !== null);
  $isCorrect  = ($selectedId > 0 && $hasCorrect && $selectedId === (int)$meta['correct_id']);

  if ($selectedId > 0) $answered++;
  if ($isCorrect) { $scorePoints += (int)$meta['points']; }

  $details[] = [
    'qid'           => (int)$qid,
    'points'        => (int)$meta['points'],
    'selected_id'   => $selectedId,
    'selected_text' => $selectedText,
    'correct_id'    => $hasCorrect ? (int)$meta['correct_id'] : null,
    'correct_text'  => $meta['correct_text'],
    'isCorrect'     => $isCorrect,
    'hasCorrect'    => $hasCorrect
  ];
}

/* Determine the final percentage and pass status. */
$percent    = $totalPoints > 0 ? round(($scorePoints / $totalPoints) * 100) : 0;
$passPoints = (int)$quizMeta['pass_score'];
$passed     = ($scorePoints >= $passPoints);

/* Issue or reuse a certificate when the user passes. */
$certId   = null;
$certLink = null;

if ($passed) {
  try {
    // Reuse an existing certificate when one has already been issued.
    if ($chk = $conn->prepare("
        SELECT certificate_id
        FROM certificates
        WHERE user_id = ? AND quiz_id = ? AND status IN ('issued','valid')
        LIMIT 1
    ")) {
      $chk->bind_param('ii', $userId, $quizId);
      $chk->execute();
      $chk->bind_result($existingId);
      if ($chk->fetch()) $certId = (int)$existingId;
      $chk->close();
    }

    // Create a certificate record when none exists.
    if (!$certId) {
      if ($ins = $conn->prepare("
          INSERT INTO certificates (user_id, quiz_id, score, pass_score, file_path, issued_at, status)
          VALUES (?, ?, ?, ?, NULL, NOW(), 'issued')
      ")) {
        $ins->bind_param('iiii', $userId, $quizId, $scorePoints, $passPoints);
        if ($ins->execute()) $certId = (int)$conn->insert_id;
        $ins->close();
      }
    }

    if ($certId) {
      // The certificate endpoint renders and caches the image when opened.
      $certLink = "../user/generate_certificate.php?cid=" . $certId . "&download=1";
      // Attempt to generate the image before the user requests a download.
      @file_get_contents("../user/generate_certificate.php?cid=" . $certId);
    }
  } catch (Throwable $e) {
    // Certificate generation must not prevent the quiz result from displaying.
  }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Quiz Result</title>
  <link rel="stylesheet" href="../css/style.css">
  <link href="https://fonts.googleapis.com/css2?family=Tenor+Sans&display=swap" rel="stylesheet">
  <style>
    body { font-family: 'Tenor Sans', sans-serif; color:#fff; }
    .result-wrap { max-width: 900px; margin: 60px auto; background: rgba(255,255,255,0.08); padding: 24px; border-radius: 10px; }
    .result-wrap h2 { margin-top: 0; }
    .stat { margin: 8px 0; }
    .pass { color: #10b981; font-weight: 700; }
    .fail { color: #ef4444; font-weight: 700; }
    .btn { display:inline-block; padding:10px 18px; border:none; border-radius:8px; cursor:pointer; font-weight:600; text-decoration:none; transition:background .2s, transform .06s; }
    .btn:hover { transform: translateY(1px); }
    .btn-green { background:#4CAF50; color:#fff; }
    .btn-green:hover { background:#45a049; }
    .btn-amber { background:#f59e0b; color:#111; }
    .actions { margin-top: 16px; display:flex; gap:10px; flex-wrap:wrap; }

    table { width:100%; border-collapse: collapse; margin-top: 16px; }
    th, td { padding: 8px 10px; border-bottom: 1px solid rgba(255,255,255,0.12); text-align:left; vertical-align: top; }
    th { background: rgba(255,255,255,0.06); }
    .muted { opacity:.85; }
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

  <section class="result-wrap">
    <h2><?= clean($quizMeta['title']) ?> — Result</h2>

    <div class="stat">Score:
      <strong><?= $scorePoints ?></strong> / <?= $totalPoints ?> points (<?= $percent ?>%)
    </div>

    <div class="stat">
      Passing score: <strong><?= $passPoints ?></strong> points —
      <span class="<?= $passed ? 'pass' : 'fail' ?>"><?= $passed ? 'PASSED' : 'FAILED' ?></span>
    </div>

    <div class="stat">Answered: <?= $answered ?> / <?= count($questions) ?> questions</div>

    <?php if ($passed && $certLink): ?>
      <div class="actions" style="margin-top:12px;">
        <a class="btn btn-amber" href="<?= clean($certLink) ?>">Download Certificate</a>
      </div>
    <?php endif; ?>

    <table>
      <thead>
        <tr>
          <th>Question</th>
          <th>Your Answer</th>
          <th>Correct Answer</th>
          <th>Points</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($details as $d): ?>
          <tr>
            <td>#<?= (int)$d['qid'] ?></td>
            <td class="muted">
              <?php
                if ($d['selected_id']) {
                  echo clean($d['selected_text'] ?? ('(option #' . (int)$d['selected_id'] . ')'));
                } else {
                  echo '—';
                }
              ?>
            </td>
            <td>
              <?php
                if ($d['hasCorrect']) {
                  echo clean($d['correct_text'] ?? ('(option #' . (int)$d['correct_id'] . ')'));
                } else {
                  echo '<span class="muted">No correct answer set</span>';
                }
              ?>
            </td>
            <td><?= (int)$d['points'] ?></td>
            <td><?= $d['isCorrect'] ? '✓' : '✗' ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>

    <div class="actions">
      <a class="btn btn-green" href="landing.php">Back to Quizzes</a>
      <a class="btn btn-green" href="take.php?quiz_id=<?= $quizId ?>">Retake</a>
    </div>
  </section>
</body>
</html>
