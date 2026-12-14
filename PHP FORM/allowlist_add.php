<?php
session_start();
require_once 'db_connect.php';

if (!isset($_SESSION['admin_id'])) {
  header("Location: ../PHP FORM/login.php");
  exit;
}

$student_id = trim($_POST['student_id'] ?? '');
$fullname   = trim($_POST['fullname'] ?? '');
$cohort     = trim($_POST['cohort'] ?? '');

if ($student_id === '' || $fullname === '') {
  header("Location: ../admin/allowlist.php?err=Student ID and Full Name are required");
  exit;
}

// Update and reactivate an existing student record instead of inserting a duplicate.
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
  header("Location: ../admin/allowlist.php?msg=Allowlist updated and activated.");
  exit;
}

$ins = $conn->prepare("INSERT INTO allowed_students (student_id, fullname, cohort, is_active) VALUES (?,?,?,1)");
$ins->bind_param("sss", $student_id, $fullname, $cohort);
if ($ins->execute()) {
  header("Location: ../admin/allowlist.php?msg=Added to allowlist.");
} else {
  header("Location: ../admin/allowlist.php?err=Could not add (maybe duplicate Student ID).");
}
$ins->close();
