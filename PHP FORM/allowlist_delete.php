<?php
session_start();
require_once 'db_connect.php';

if (!isset($_SESSION['admin_id'])) {
  header("Location: ../PHP FORM/login.php");
  exit;
}

$id = (int)($_POST['id'] ?? 0);
if ($id <= 0) {
  header("Location: ../admin/allowlist.php?err=Invalid row");
  exit;
}

// Prevent deletion of records already linked to a registered user.
$chk = $conn->prepare("SELECT used_by_user_id FROM allowed_students WHERE id = ? LIMIT 1");
$chk->bind_param("i", $id);
$chk->execute();
$res = $chk->get_result()->fetch_assoc();
$chk->close();

if (!empty($res['used_by_user_id'])) {
  header("Location: ../admin/allowlist.php?err=Cannot delete: already used by a user.");
  exit;
}

$del = $conn->prepare("DELETE FROM allowed_students WHERE id = ?");
$del->bind_param("i", $id);
$del->execute();
$del->close();

header("Location: ../admin/allowlist.php?msg=Deleted.");
