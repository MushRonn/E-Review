<?php
// Administer quizzes and their questions.
session_start();
require_once __DIR__ . '/../PHP FORM/db_connect.php';

if (!isset($_SESSION['admin_id'])) {
  header('Location: ../PHP FORM/login.php');
  exit;
}

$adminId = (int)$_SESSION['admin_id'];

/* Input validation and redirect helpers. */
function clean($s) { return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8'); }
function redirect_self($qs = '') {
  $base = strtok($_SERVER['REQUEST_URI'], '?');
  header('Location: ' . $base . ($qs ? ('?' . $qs) : ''));
  exit;
}
function intv($v, $d = 0) { $n = filter_var($v, FILTER_VALIDATE_INT); return $n !== false ? $n : $d; }
function yn($v) { return (int)($v ? 1 : 0); }

/* Process quiz administration actions. */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $action = $_POST['action'] ?? '';

  // Create a quiz.
  if ($action === 'create_quiz') {
    $title      = trim($_POST['title'] ?? '');
    $quiz_type  = trim($_POST['quiz_type'] ?? 'Text');
    $lesson_id  = intv($_POST['lesson_id'] ?? 0);
    $time_limit = intv($_POST['time_limit'] ?? 0);
    $pass_score = intv($_POST['pass_score'] ?? 0);
    $is_active  = yn($_POST['is_active'] ?? 0);

    if ($title === '') redirect_self('error=' . urlencode('Quiz title is required.'));

    if ($lesson_id > 0) {
      $chk = $conn->prepare("SELECT 1 FROM lessons WHERE lesson_id=? LIMIT 1");
      $chk->bind_param('i', $lesson_id);
      $chk->execute(); $chk->store_result();
      if ($chk->num_rows === 0) { $chk->close(); redirect_self('error=' . urlencode('Selected lesson does not exist.')); }
      $chk->close();
    }

    $stmt = $conn->prepare("
      INSERT INTO quizzes (lesson_id, title, quiz_type, time_limit, pass_score, is_active, created_by, created_at)
      VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
    ");
    $stmt->bind_param('issiiii', $lesson_id, $title, $quiz_type, $time_limit, $pass_score, $is_active, $adminId);
    $ok = $stmt->execute();
    $stmt->close();

    redirect_self($ok ? 'success=' . urlencode('Quiz created.') : 'error=' . urlencode('Failed to create quiz.'));
  }

  // Add a question and its answer options.
  if ($action === 'add_q') {
    $quiz_id       = intv($_POST['quiz_id'] ?? 0);
    $question_text = trim($_POST['question_text'] ?? '');
    $question_type = ($_POST['question_type'] ?? 'mcq'); // Supported types: multiple choice and true/false.
    $points        = intv($_POST['points'] ?? 1);
    $sort_order    = intv($_POST['sort_order'] ?? 0);

    if ($quiz_id <= 0) redirect_self('error=' . urlencode('Please select a quiz.'));
    if ($question_text === '') redirect_self('error=' . urlencode('Question text is required.'));

    // Verify that the selected quiz exists.
    $chk = $conn->prepare("SELECT 1 FROM quizzes WHERE quiz_id=? LIMIT 1");
    $chk->bind_param('i', $quiz_id);
    $chk->execute(); $chk->store_result();
    if ($chk->num_rows === 0) { $chk->close(); redirect_self('error=' . urlencode('Selected quiz does not exist.')); }
    $chk->close();

    // Validate answer options before inserting the question.
    if ($question_type === 'mcq') {
      $optA = trim($_POST['opt_a'] ?? '');
      $optB = trim($_POST['opt_b'] ?? '');
      $optC = trim($_POST['opt_c'] ?? '');
      $optD = trim($_POST['opt_d'] ?? '');
      $correct_mcq = $_POST['correct_mcq'] ?? '';

      if ($optA === '' || $optB === '' || $optC === '' || $optD === '') {
        redirect_self('error=' . urlencode('Please provide text for all four choices (A, B, C, D).'));
      }
      if (!in_array($correct_mcq, ['A','B','C','D'], true)) {
        redirect_self('error=' . urlencode('Please select the correct MCQ answer (A, B, C, or D).'));
      }
    } elseif ($question_type === 'truefalse') {
      $correct_tf = $_POST['correct_tf'] ?? '';
      if (!in_array($correct_tf, ['T','F'], true)) {
        redirect_self('error=' . urlencode('Please select the correct answer for True/False (T or F).'));
      }
    }

    // Insert the question.
    $stmt = $conn->prepare("
      INSERT INTO quiz_questions (quiz_id, question_text, question_type, points, sort_order, created_at)
      VALUES (?, ?, ?, ?, ?, NOW())
    ");
    $stmt->bind_param('issii', $quiz_id, $question_text, $question_type, $points, $sort_order);
    $okQ = $stmt->execute();
    if (!$okQ) { $stmt->close(); redirect_self('error=' . urlencode('Failed to add question.')); }
    $question_id = $conn->insert_id;
    $stmt->close();

    // Insert the answer options.
    $optStmt = $conn->prepare("
      INSERT INTO quiz_options (question_id, option_text, is_correct, sort_order, created_at)
      VALUES (?, ?, ?, ?, NOW())
    ");
    if (!$optStmt) redirect_self('error=' . urlencode('Failed to prepare option insert.'));

    if ($question_type === 'mcq') {
      $map = [
        ['key' => 'A', 'text' => trim($_POST['opt_a'] ?? ''), 'sort' => 1],
        ['key' => 'B', 'text' => trim($_POST['opt_b'] ?? ''), 'sort' => 2],
        ['key' => 'C', 'text' => trim($_POST['opt_c'] ?? ''), 'sort' => 3],
        ['key' => 'D', 'text' => trim($_POST['opt_d'] ?? ''), 'sort' => 4],
      ];
      $correct_mcq = $_POST['correct_mcq'] ?? '';
      foreach ($map as $row) {
        $opt_text = $row['text'];
        $is_correct = ($row['key'] === $correct_mcq) ? 1 : 0;
        $sort = $row['sort'];
        $optStmt->bind_param('isii', $question_id, $opt_text, $is_correct, $sort);
        $okO = $optStmt->execute();
        if (!$okO) { $optStmt->close(); redirect_self('error=' . urlencode('Failed to add MCQ options.')); }
      }
    } elseif ($question_type === 'truefalse') {
     // Create the true/false answer options.
      $correct_tf = $_POST['correct_tf'] ?? '';
      $rows = [
        ['text' => 'TRUE', 'is_correct' => ($correct_tf === 'T') ? 1 : 0, 'sort' => 1],
        ['text' => 'FALSE', 'is_correct' => ($correct_tf === 'F') ? 1 : 0, 'sort' => 2],
      ];
      foreach ($rows as $r) {
        $optStmt->bind_param('isii', $question_id, $r['text'], $r['is_correct'], $r['sort']);
        $okO = $optStmt->execute();
        if (!$okO) { $optStmt->close(); redirect_self('error=' . urlencode('Failed to add True/False options.')); }
      }
    }

    $optStmt->close();
    redirect_self('success=' . urlencode('Question and options added.'));
  }

  // Delete a question.
  if ($action === 'del_q') {
    $qid = intv($_POST['question_id'] ?? 0);
    if ($qid <= 0) redirect_self('error=' . urlencode('Invalid question ID.'));
    $stmt = $conn->prepare("DELETE FROM quiz_questions WHERE question_id=?");
    $stmt->bind_param('i', $qid);
    $ok = $stmt->execute();
    $stmt->close();
    redirect_self($ok ? 'success=' . urlencode('Question deleted.') : 'error=' . urlencode('Delete failed.'));
  }

  // Change a quiz's active status.
  if ($action === 'toggle_quiz') {
    $qid = intv($_POST['quiz_id'] ?? 0);
    $val = yn($_POST['is_active'] ?? 0);
    $stmt = $conn->prepare("UPDATE quizzes SET is_active=? WHERE quiz_id=?");
    $stmt->bind_param('ii', $val, $qid);
    $ok = $stmt->execute();
    $stmt->close();
    redirect_self($ok ? 'success=' . urlencode('Quiz updated.') : 'error=' . urlencode('Update failed.'));
  }

  // Delete a quiz and its questions and options.
  if ($action === 'del_quiz') {
    $qid = intv($_POST['quiz_id'] ?? 0);
    if ($qid <= 0) redirect_self('error=' . urlencode('Invalid quiz ID.'));

    // Delete child records before deleting the quiz.
    $sql = "
      DELETE qo FROM quiz_options qo
      INNER JOIN quiz_questions qq ON qq.question_id = qo.question_id
      WHERE qq.quiz_id = ?
    ";
    if ($stmt = $conn->prepare($sql)) {
      $stmt->bind_param('i', $qid);
      $stmt->execute();
      $stmt->close();
    }

    if ($stmt = $conn->prepare("DELETE FROM quiz_questions WHERE quiz_id=?")) {
      $stmt->bind_param('i', $qid);
      $stmt->execute();
      $stmt->close();
    }

    $stmt = $conn->prepare("DELETE FROM quizzes WHERE quiz_id=?");
    $stmt->bind_param('i', $qid);
    $ok = $stmt->execute();
    $stmt->close();

    redirect_self($ok ? 'success=' . urlencode('Quiz deleted.') : 'error=' . urlencode('Failed to delete quiz.'));
  }
}

/* Load data for the administration page. */
// Include the associated lesson category with each quiz.
$quizzes = [];
$qRes = $conn->query("
  SELECT
    q.quiz_id, q.title, q.quiz_type, q.time_limit, q.pass_score, q.is_active,
    q.lesson_id, q.created_at,
    l.title AS lesson_title, l.category AS lesson_category
  FROM quizzes q
  LEFT JOIN lessons l ON l.lesson_id = q.lesson_id
  ORDER BY q.created_at DESC
");
if ($qRes) { while ($r = $qRes->fetch_assoc()) $quizzes[] = $r; $qRes->close(); }

// Load questions with their associated quiz titles.
$questions = [];
$q2 = $conn->query("
  SELECT qq.question_id, qq.quiz_id, qq.question_text, qq.question_type, qq.points, qq.sort_order, qq.created_at,
         q.title AS quiz_title
  FROM quiz_questions qq
  JOIN quizzes q ON q.quiz_id = qq.quiz_id
  ORDER BY qq.created_at DESC
");
if ($q2) { while ($r = $q2->fetch_assoc()) $questions[] = $r; $q2->close(); }

// Load lessons for the quiz form.
$lessons = [];
$lq = $conn->query("SELECT lesson_id, title FROM lessons ORDER BY created_at DESC");
if ($lq) { while ($r = $lq->fetch_assoc()) $lessons[] = $r; $lq->close(); }
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Admin · Quizzes</title>
  <link rel="stylesheet" href="../css/style.css">
  <link href="https://fonts.googleapis.com/css2?family=Tenor+Sans&display=swap" rel="stylesheet">
  <style>
    :root {
      --bg:#f6f7fb;--card:#fff;--text:#111827;--muted:#6b7280;
      --border:#e5e7eb;--green:#10b981;--red:#ef4444;
      --blue:#2563eb;--amber:#f59e0b;
    }
    body { margin:0;padding:24px;background:var(--bg);font-family:'Tenor Sans',sans-serif;color:var(--text); }
    .wrap { max-width:1100px;margin:0 auto;background:#fff;border-radius:12px;
            box-shadow:0 8px 24px rgba(0,0,0,.05);padding:22px 24px; }
    h1 { margin:0 0 14px;font-size:28px; }
    h3 { margin-top:28px; }
    .msg { margin:8px 0 14px; }
    .ok { color:var(--green); }
    .err { color:var(--red); }
    .row { display:flex;gap:10px;flex-wrap:wrap; }
    input,select,textarea { width:100%;padding:10px;border:1px solid var(--border);
      border-radius:8px;font-size:14px; }
    textarea { min-height:90px; }
    .btn { height:40px;padding:0 14px;border:none;border-radius:8px;
      color:#fff;background:var(--blue);cursor:pointer;font-weight:600; }
    .btn-amber { background:var(--amber);color:#111; }
    .btn-red { background:var(--red); }
    table { width:100%;border-collapse:collapse;margin-top:10px; }
    th,td { padding:10px;border-bottom:1px solid var(--border);text-align:left;vertical-align:top;font-size:14px; }
    th { background:#fafafa; }
    .tiny { font-size:12px;color:var(--muted); }
    .actions { display:flex; gap:8px; }
    .btn-muted { background:#6b7280; }
    .opt-grid { display:grid; grid-template-columns: 1fr 80px; gap:8px; align-items:center; }
    .label-inline { display:flex; align-items:center; gap:6px; }
    .fieldset { margin-top:10px; padding:10px; border:1px solid var(--border); border-radius:8px; background:#fafafa; }
    .fieldset h4 { margin:0 0 8px; font-size:14px; color:#374151; }
  </style>
</head>
<body>
<div class="wrap">
  <h1>Quizzes</h1>

  <?php if (isset($_GET['success'])): ?>
    <div class="msg ok"><?= clean($_GET['success']) ?></div>
  <?php elseif (isset($_GET['error'])): ?>
    <div class="msg err"><?= clean($_GET['error']) ?></div>
  <?php endif; ?>

  <!-- Create a quiz. -->
  <h3>Create Quiz</h3>
  <form method="post" class="row" style="margin-bottom:12px">
    <input type="hidden" name="action" value="create_quiz">
    <div style="flex:2"><label>Title</label><input type="text" name="title" required></div>
    <div><label>Type</label>
      <select name="quiz_type">
        <option value="Text">Text</option>
        <option value="Animation">Animation</option>
        <option value="Programming">Programming</option>
      </select>
    </div>
    <div><label>Lesson</label>
      <select name="lesson_id">
        <option value="0">— None —</option>
        <?php foreach ($lessons as $ls): ?>
          <option value="<?= (int)$ls['lesson_id'] ?>"><?= clean($ls['title']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div><label>Time (min)</label><input type="number" name="time_limit" min="0" value="0"></div>
    <div><label>Pass score</label><input type="number" name="pass_score" min="0" value="0"></div>
    <div><label>Active?</label>
      <select name="is_active">
        <option value="1">Yes</option>
        <option value="0" selected>No</option>
      </select>
    </div>
    <div style="align-self:end"><button class="btn" type="submit">Create</button></div>
  </form>

  <!-- Existing quizzes and available actions. -->
  <h3>Existing Quizzes</h3>
  <table>
    <thead>
      <tr>
        <th>ID</th>
        <th>Title</th>
        <th>Lesson</th>
        <th>Category</th>
        <th>Type</th>
        <th>Time</th>    
        <th>Pass</th>      
        <th>Active</th>
        <th>Created</th>
        <th>Actions</th>
      </tr>
    </thead>
    <tbody>
      <?php if (!$quizzes): ?>
        <tr><td colspan="10">No quizzes found.</td></tr>
      <?php else: foreach ($quizzes as $qz): ?>
        <?php
          $ps = (int)$qz['pass_score'];
          $passLabel = ($ps <= 100) ? ($ps . '%') : ($ps . ' pts');
        ?>
        <tr>
          <td><?= (int)$qz['quiz_id'] ?></td>
          <td><?= clean($qz['title']) ?></td>
          <td><?= $qz['lesson_id'] ? clean($qz['lesson_title']) : '—' ?></td>
          <td><?= isset($qz['lesson_category']) ? clean($qz['lesson_category']) : '—' ?></td>
          <td><?= clean($qz['quiz_type']) ?></td>
          <td><?= (int)$qz['time_limit'] ?> min</td>   
          <td><?= (int)$qz['pass_score'] ?></td>        
          <td><?= (int)$qz['is_active'] === 1 ? 'Yes' : 'No' ?></td>
          <td><?= clean($qz['created_at']) ?></td>
          <td>
            <div class="actions">
              <!-- Toggle the quiz's active status. -->
              <form method="post" style="display:inline">
                <input type="hidden" name="action" value="toggle_quiz">
                <input type="hidden" name="quiz_id" value="<?= (int)$qz['quiz_id'] ?>">
                <input type="hidden" name="is_active" value="<?= (int)$qz['is_active'] === 1 ? 0 : 1 ?>">
                <button class="btn btn-amber" type="submit">
                  <?= (int)$qz['is_active'] === 1 ? 'Deactivate' : 'Activate' ?>
                </button>
              </form>

              <!-- Delete the quiz. -->
              <form method="post" style="display:inline" onsubmit="return confirm('Delete this quiz and all its questions/options?');">
                <input type="hidden" name="action" value="del_quiz">
                <input type="hidden" name="quiz_id" value="<?= (int)$qz['quiz_id'] ?>">
                <button class="btn btn-red" type="submit">Delete</button>
              </form>
            </div>
          </td>
        </tr>
      <?php endforeach; endif; ?>
    </tbody>
  </table>

  <!-- Add a question to a quiz. -->
  <h3>Add Question to Quiz</h3>
  <form method="post" id="addQuestionForm">
    <input type="hidden" name="action" value="add_q">
    <div class="row">
      <div style="flex:2">
        <label>Quiz</label>
        <select name="quiz_id" required>
          <option value="">— Select —</option>
          <?php foreach ($quizzes as $qz): ?>
            <option value="<?= (int)$qz['quiz_id'] ?>"><?= clean($qz['title']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label>Type</label>
        <select name="question_type" id="question_type">
          <option value="mcq">Multiple Choice</option>
          <option value="truefalse">True / False</option>
        </select>
      </div>
      <div><label>Points</label><input type="number" name="points" min="1" value="1"></div>
      <div><label>Sort</label><input type="number" name="sort_order" min="0" value="0"></div>
    </div>

    <div style="margin-top:10px">
      <label>Question</label>
      <textarea name="question_text" required></textarea>
    </div>

    <!-- Multiple-choice options. -->
    <div class="fieldset" id="mcq_fields">
      <h4>Choices (A-D) & Correct Answer</h4>
      <div class="opt-grid">
        <input type="text" name="opt_a" placeholder="Choice A" required>
        <label class="label-inline"><input type="radio" name="correct_mcq" value="A"> Correct</label>
      </div>
      <div class="opt-grid">
        <input type="text" name="opt_b" placeholder="Choice B" required>
        <label class="label-inline"><input type="radio" name="correct_mcq" value="B"> Correct</label>
      </div>
      <div class="opt-grid">
        <input type="text" name="opt_c" placeholder="Choice C" required>
        <label class="label-inline"><input type="radio" name="correct_mcq" value="C"> Correct</label>
      </div>
      <div class="opt-grid">
        <input type="text" name="opt_d" placeholder="Choice D" required>
        <label class="label-inline"><input type="radio" name="correct_mcq" value="D"> Correct</label>
      </div>
    </div>

    <!-- True/false options. -->
    <div class="fieldset" id="tf_fields" style="display:none">
      <h4>True / False — select the correct answer</h4>
      <div class="opt-grid">
        <input type="text" value="TRUE" disabled>
        <label class="label-inline"><input type="radio" name="correct_tf" value="T"> Correct</label>
      </div>
      <div class="opt-grid">
        <input type="text" value="FALSE" disabled>
        <label class="label-inline"><input type="radio" name="correct_tf" value="F"> Correct</label>
      </div>
      <div class="tiny">Note: Options will be saved as literal "T" and "F".</div>
    </div>

    <button class="btn" type="submit">Add Question</button>
  </form>

  <hr style="margin:18px 0;border:none;border-top:1px solid #e5e7eb">

  <!-- Existing questions. -->
  <h3>Existing Questions</h3>
  <table>
    <thead>
      <tr>
        <th>Question ID</th>
        <th>Quiz ID</th>
        <th>Question</th>
        <th>Type</th>
        <th>Points</th>
        <th>Sort</th>
        <th>Actions</th>
      </tr>
    </thead>
    <tbody>
      <?php if (!$questions): ?>
        <tr><td colspan="7">No questions found.</td></tr>
      <?php else: foreach ($questions as $qq): ?>
        <tr>
          <td><?= (int)$qq['question_id'] ?></td>
          <td><?= (int)$qq['quiz_id'] ?></td>
          <td>
            <?= clean($qq['question_text']) ?><br>
            <span class="tiny"><?= clean($qq['quiz_title']) ?> · Added: <?= clean($qq['created_at']) ?></span>
          </td>
          <td><?= clean($qq['question_type']) ?></td>
          <td><?= (int)$qq['points'] ?></td>
          <td><?= (int)$qq['sort_order'] ?></td>
          <td>
            <form method="post" onsubmit="return confirm('Delete this question?');" style="display:inline">
              <input type="hidden" name="action" value="del_q">
              <input type="hidden" name="question_id" value="<?= (int)$qq['question_id'] ?>">
              <button class="btn btn-red" type="submit">Delete</button>
            </form>
          </td>
        </tr>
      <?php endforeach; endif; ?>
    </tbody>
  </table>

  <a href="../admin/dashboard.php" style="display:inline-block;margin-top:12px;color:#1e40af;text-decoration:none">← Back to Dashboard</a>
</div>

<script>
  // Show fields for the selected question type.
  const typeSel = document.getElementById('question_type');
  const mcq = document.getElementById('mcq_fields');
  const tf  = document.getElementById('tf_fields');

  function syncFields() {
    const v = typeSel.value;
    if (v === 'mcq') {
      mcq.style.display = '';
      tf.style.display = 'none';
      document.querySelectorAll('#mcq_fields input[type="text"]').forEach(i => i.required = true);
    } else {
      mcq.style.display = 'none';
      tf.style.display = '';
      document.querySelectorAll('#mcq_fields input[type="text"]').forEach(i => i.required = false);
    }
  }
  typeSel.addEventListener('change', syncFields);
  syncFields();
</script>
</body>
</html>
