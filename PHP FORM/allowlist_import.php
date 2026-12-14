<?php
session_start();
require_once 'db_connect.php';

if (!isset($_SESSION['admin_id'])) {
  header("Location: ../PHP FORM/login.php");
  exit;
}

if (!isset($_FILES['csv']) || $_FILES['csv']['error'] !== UPLOAD_ERR_OK) {
  header("Location: ../admin/allowlist.php?err=Upload a CSV file");
  exit;
}

$fp = fopen($_FILES['csv']['tmp_name'], 'r');
if (!$fp) {
  header("Location: ../admin/allowlist.php?err=Cannot read CSV");
  exit;
}

$added = 0; $updated = 0; $skipped = 0;
while (($row = fgetcsv($fp)) !== false) {
  // Expected CSV columns: student ID, full name, and optional cohort.
  $student_id = trim($row[0] ?? '');
  $fullname   = trim($row[1] ?? '');
  $cohort     = trim($row[2] ?? '');

  if ($student_id === '' || $fullname === '') { $skipped++; continue; }

  // Update an existing record or insert a new one.
  $check = $conn->prepare("SELECT id FROM allowed_students WHERE student_id = ? LIMIT 1");
  $check->bind_param("s", $student_id);
  $check->execute();
  $exists = $check->get_result()->fetch_assoc();
  $check->close();

  if ($exists) {
    $upd = $conn->prepare("UPDATE allowed_students SET fullname = ?, cohort = ?, is_active = 1 WHERE id = ?");
    $upd->bind_param("ssi", $fullname, $cohort, $exists['id']);
    $upd->execute();
    $upd->close();
    $updated++;
  } else {
    $ins = $conn->prepare("INSERT INTO allowed_students (student_id, fullname, cohort, is_active) VALUES (?,?,?,1)");
    $ins->bind_param("sss", $student_id, $fullname, $cohort);
    if ($ins->execute()) $added++; else $skipped++;
    $ins->close();
  }
}
fclose($fp);

header("Location: ../admin/allowlist.php?msg=Import done. Added: $added, Updated: $updated, Skipped: $skipped");
