<?php
session_start();
require_once 'db_connect.php';

if (!isset($_SESSION['admin_id'])) {
  header("Location: ../PHP FORM/login.php");
  exit;
}

$id = (int)($_POST['id'] ?? 0);
$to = (int)($_POST['to'] ?? 0);

if ($id <= 0) {
  header("Location: ../admin/allowlist.php?err=Invalid row");
  exit;
}

$stmt = $conn->prepare("UPDATE allowed_students SET is_active = ? WHERE id = ?");
$stmt->bind_param("ii", $to, $id);
$stmt->execute();
$stmt->close();

header("Location: ../admin/allowlist.php?msg=Status updated.");
