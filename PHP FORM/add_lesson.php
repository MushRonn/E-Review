<?php
session_start();
require_once 'db_connect.php';
header('Content-Type: application/json');

if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized access.']);
    exit;
}

/* Input normalization and language aliases. */
function norm($s){ return trim((string)$s); }
function canon_lang($s){
  $m = strtolower(trim((string)$s));
  $m = preg_replace('/\s+/', ' ', $m);
  $aliases = [
    'photoshop' => 'Photoshop',
    'adobe photoshop' => 'Photoshop',
    'photoshop adobe' => 'Photoshop',
    'ps' => 'Photoshop',
    '3ds max' => '3ds Max',
    '3dsmax' => '3ds Max',
    '3d max' => '3ds Max',
    '3d s max' => '3ds Max',
  ];
  return $aliases[$m] ?? trim($s);
}

/* Read and normalize submitted values. */
$title           = norm($_POST['title'] ?? '');
$description     = norm($_POST['description'] ?? '');
$category        = norm($_POST['category'] ?? '');
$language        = norm($_POST['language'] ?? '');
$animation_tool  = norm($_POST['animation_tool'] ?? '');
$content         = norm($_POST['content'] ?? '');
$expected_output = norm($_POST['expected_output'] ?? '');
$created_by      = (int)($_SESSION['admin_id'] ?? 0);

/* Validate required fields. */
if ($title === '' || $description === '' || $category === '' || $content === '') {
    echo json_encode(['status' => 'error', 'message' => 'Please complete title, description, category and content.']);
    exit;
}

/* Normalize category labels. */
if (strcasecmp($category, 'Programming') === 0) $category = 'Programming';
elseif (strcasecmp($category, 'Animation') === 0) $category = 'Animation';

/* Resolve the selected language or animation tool. */
$final_language = $language !== '' ? $language : $animation_tool;
$final_language = canon_lang($final_language);

/* Programming and animation lessons require a language or tool. */
if (in_array($category, ['Programming', 'Animation'], true) && $final_language === '') {
    echo json_encode(['status' => 'error', 'message' => 'Please select a language/tool.']);
    exit;
}

/* Store an optional image or video as a data URL. */
$file_path = '';
if (isset($_FILES['file']) && is_uploaded_file($_FILES['file']['tmp_name'])) {
    if ($_FILES['file']['error'] !== UPLOAD_ERR_OK) {
        echo json_encode(['status' => 'error', 'message' => 'Upload failed.']);
        exit;
    }
    $tmp  = $_FILES['file']['tmp_name'];
    $size = (int)$_FILES['file']['size'];
    $mime = @mime_content_type($tmp) ?: '';
    if ($size > 10 * 1024 * 1024) { echo json_encode(['status'=>'error','message'=>'File is too large (max 10MB).']); exit; }
    if (!(str_starts_with($mime, 'image/') || str_starts_with($mime, 'video/'))) {
        echo json_encode(['status'=>'error','message'=>'Only images or videos are allowed.']); exit;
    }
    $data = base64_encode(file_get_contents($tmp));
    $file_path = "data:$mime;base64,$data";
}

/* Insert the lesson record. */
$stmt = $conn->prepare("
    INSERT INTO lessons
      (title, description, category, language, content, file_path, created_by, created_at, expected_output)
    VALUES
      (?, ?, ?, ?, ?, ?, ?, NOW(), ?)
");
if (!$stmt) {
    echo json_encode(['status' => 'error', 'message' => 'Prepare failed: ' . $conn->error]);
    exit;
}

$stmt->bind_param(
    'ssssssis',
    $title,
    $description,
    $category,
    $final_language,
    $content,
    $file_path,
    $created_by,
    $expected_output
);

if ($stmt->execute()) {
    echo json_encode(['status' => 'success', 'message' => 'Lesson added successfully.', 'lesson_id' => $stmt->insert_id]);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $stmt->error]);
}

$stmt->close();
$conn->close();
