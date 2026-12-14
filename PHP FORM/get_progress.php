<?php
// Return progress summaries and completed lesson IDs for the authenticated user.
session_start();
require_once 'db_connect.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Not authenticated']);
    exit();
}

$userId = (int)$_SESSION['user_id'];

try {
    /* Programming progress grouped by language. */
    $sqlProg = "
        SELECT COALESCE(l.language, '') AS language,
               COALESCE(AVG(up.progress_percent), 0) AS avg_progress
        FROM lessons l
        LEFT JOIN user_progress up
               ON up.lesson_id = l.lesson_id
              AND up.user_id   = ?
        WHERE LOWER(l.category) = LOWER(?)
        GROUP BY COALESCE(l.language, '')
    ";
    $stmt = $conn->prepare($sqlProg);
    if (!$stmt) { throw new Exception('prepare failed (programming)'); }
    $catProgramming = 'Programming';
    $stmt->bind_param('is', $userId, $catProgramming);
    $stmt->execute();
    $res = $stmt->get_result();

    $languageProgress = [];
    while ($r = $res->fetch_assoc()) {
        $lang = trim((string)$r['language']);
        if ($lang === '') { continue; }
        $languageProgress[$lang] = (int)round((float)$r['avg_progress']);
    }
    $stmt->close();

    /* Animation progress grouped by tool. */
    $sqlAnim = "
        SELECT COALESCE(l.language, '') AS tool,
               COALESCE(AVG(up.progress_percent), 0) AS avg_progress
        FROM lessons l
        LEFT JOIN user_progress up
               ON up.lesson_id = l.lesson_id
              AND up.user_id   = ?
        WHERE LOWER(l.category) = LOWER(?)
        GROUP BY COALESCE(l.language, '')
    ";
    $stmt2 = $conn->prepare($sqlAnim);
    if (!$stmt2) { throw new Exception('prepare failed (animation)'); }
    $catAnimation = 'Animation';
    $stmt2->bind_param('is', $userId, $catAnimation);
    $stmt2->execute();
    $res2 = $stmt2->get_result();

    $animationProgress = [];
    while ($r = $res2->fetch_assoc()) {
        $tool = trim((string)$r['tool']);
        if ($tool === '') { continue; }
        $animationProgress[$tool] = (int)round((float)$r['avg_progress']);
    }
    $stmt2->close();

    // Include supported animation tools even when they have no progress.
    foreach (['Photoshop', '3ds Max'] as $toolKey) {
        if (!array_key_exists($toolKey, $animationProgress)) {
            $animationProgress[$toolKey] = 0;
        }
    }

    /* Completed lesson IDs. */
    $completedLessons = [];
    $stmt3 = $conn->prepare("
        SELECT lesson_id
        FROM user_progress
        WHERE user_id = ? AND progress_percent >= 100
    ");
    if (!$stmt3) { throw new Exception('prepare failed (completed)'); }
    $stmt3->bind_param('i', $userId);
    $stmt3->execute();
    $res3 = $stmt3->get_result();
    while ($row = $res3->fetch_assoc()) {
        $completedLessons[] = (int)$row['lesson_id'];
    }
    $stmt3->close();

    echo json_encode([
        'status'            => 'success',
        'languageProgress'  => $languageProgress,
        'animationProgress' => $animationProgress,
        'completedLessons'  => $completedLessons,
    ]);
} catch (Throwable $e) {
    echo json_encode([
        'status'  => 'error',
        'message' => 'Server error'
        // Keep internal exception details out of the client response.
    ]);
} finally {
    if (isset($conn) && $conn instanceof mysqli) {
        $conn->close();
    }
}
