<?php
// Validate a programming lesson response using its configured expected output.
// The substring comparison is a heuristic, not a secure code evaluator.
session_start();
require_once 'db_connect.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit();
}

$lessonId = isset($_POST['lesson_id']) ? (int)$_POST['lesson_id'] : 0;
$userCode = isset($_POST['user_code']) ? trim($_POST['user_code']) : '';

if ($lessonId <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid lesson ID']);
    exit();
}

// Read the expected output when the column is available.
$expected = '';
$colExistsRes = $conn->query("SHOW COLUMNS FROM lessons LIKE 'expected_output'");
if ($colExistsRes && $colExistsRes->num_rows > 0) {
    $stmt = $conn->prepare("SELECT expected_output FROM lessons WHERE lesson_id = ?");
    $stmt->bind_param("i", $lessonId);
    $stmt->execute();
    $r = $stmt->get_result()->fetch_assoc();
    if ($r && isset($r['expected_output'])) $expected = trim((string)$r['expected_output']);
    $stmt->close();
}

// Do not block progress when no expected output is configured.
if ($expected === '') {
    echo json_encode(['status' => 'ok', 'message' => 'No expected output set; auto-approved', 'approved' => true]);
    $conn->close();
    exit();
}

// Compare the submitted code and expected output without regard to case.
$approved = false;
if ($expected !== '') {
    $userLower = mb_strtolower($userCode);
    $expectedLower = mb_strtolower($expected);

    if ($expectedLower === $userLower) {
        $approved = true;
    } elseif (mb_strpos($userLower, $expectedLower) !== false) {
        $approved = true;
    }
}

echo json_encode(['status' => 'ok', 'approved' => $approved, 'expected' => $expected]);
$conn->close();
