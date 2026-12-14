<?php
require_once 'db_connect.php';
header('Content-Type: application/json');

/* Normalize labels for case- and whitespace-insensitive matching. */
function norm($s) {
  $s = strtolower(trim((string)$s));
  $s = preg_replace('/\s+/', ' ', $s);
  return $s;
}

/* Read the requested category and language. */
$category    = isset($_GET['category']) ? trim($_GET['category']) : 'Animation';
$languageRaw = isset($_GET['language']) ? trim($_GET['language']) : '';

if ($languageRaw === '') {
  echo json_encode(['status' => 'error', 'message' => 'No language provided']);
  exit;
}

/* Map common aliases to canonical language or tool labels. */
$aliases = [
  'photoshop'         => 'Photoshop',
  'adobe photoshop'   => 'Photoshop',
  'photoshop adobe'   => 'Photoshop',
  'ps'                => 'Photoshop',
  '3ds max'           => '3ds Max',
  '3dsmax'            => '3ds Max',
  '3d max'            => '3ds Max',
  '3d s max'          => '3ds Max',
];

$langNorm  = norm($languageRaw);
$language  = $aliases[$langNorm] ?? $languageRaw;

/* Remove spaces from the normalized key for consistent comparisons. */
$language_key = preg_replace('/\s+/', '', strtolower($language));

/* Match the category case-insensitively and ignore spaces in the language. */
$sql = "
  SELECT lesson_id, title, description, content, file_path, category, language, created_at
  FROM lessons
  WHERE LOWER(category) = LOWER(?)
    AND REPLACE(LOWER(language), ' ', '') = ?
  ORDER BY created_at DESC
";

$stmt = $conn->prepare($sql);
if (!$stmt) {
  echo json_encode(['status' => 'error', 'message' => 'Prepare failed']);
  exit;
}
$stmt->bind_param('ss', $category, $language_key);
$stmt->execute();
$result = $stmt->get_result();

$lessons = [];
while ($row = $result->fetch_assoc()) {
  $lessons[] = $row;
}
$stmt->close();

/* Retry with a partial match if the canonical comparison finds no lessons. */
if (!$lessons) {
  $like = '%' . $language . '%';
  $sql2 = "
    SELECT lesson_id, title, description, content, file_path, category, language, created_at
    FROM lessons
    WHERE LOWER(category) = LOWER(?)
      AND LOWER(language) LIKE LOWER(?)
    ORDER BY created_at DESC
  ";
  $stmt2 = $conn->prepare($sql2);
  if ($stmt2) {
    $stmt2->bind_param('ss', $category, $like);
    $stmt2->execute();
    $res2 = $stmt2->get_result();
    while ($row = $res2->fetch_assoc()) {
      $lessons[] = $row;
    }
    $stmt2->close();
  }
}

echo json_encode(['status' => 'success', 'lessons' => $lessons]);
