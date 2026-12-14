<?php
require 'db_connect.php';
session_start();
header('Content-Type: application/json');

if ($_SERVER["REQUEST_METHOD"] !== "POST" || !isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized request.']);
    exit();
}

$userId = $_SESSION['user_id'];

// Load the current account details.
$stmt = $conn->prepare("SELECT password, fullname, username, email, address, occupation, phone, about, profile_pic FROM users WHERE user_id = ?");
$stmt->bind_param("i", $userId);
$stmt->execute();
$current = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$current) {
    echo json_encode(['status' => 'error', 'message' => 'User not found.']);
    exit();
}

// Keep the full name read-only and accept editable profile fields.
$fullname    = $current['fullname'];
$address     = trim($_POST['address'] ?? $current['address']);
$occupation  = trim($_POST['occupation'] ?? $current['occupation']);
$phone       = trim($_POST['phone'] ?? $current['phone']);
$about       = trim($_POST['about'] ?? $current['about']);
$oldPassword = trim($_POST['old_password'] ?? '');
$newPassword = trim($_POST['new_password'] ?? '');
$confirmPassword = trim($_POST['confirm_password'] ?? '');

// Process an optional profile-picture upload.
$profilePic = $current['profile_pic'] ?? 'profile.png';

if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] === UPLOAD_ERR_OK) {
    $uploadDir = __DIR__ . '/../imgs/uploads/';
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

    $fileTmp = $_FILES['profile_pic']['tmp_name'];
    $fileExt = strtolower(pathinfo($_FILES['profile_pic']['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

    if (!in_array($fileExt, $allowed)) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid image format.']);
        exit();
    }

    $newFileName = 'profile_' . $userId . '_' . time() . '.' . $fileExt;
    $targetPath = $uploadDir . $newFileName;

    if (move_uploaded_file($fileTmp, $targetPath)) {
        if ($profilePic !== 'profile.png' && file_exists($uploadDir . $profilePic)) {
            unlink($uploadDir . $profilePic);
        }
        $profilePic = $newFileName;
    }
}

// Update the password when password fields are submitted.
if (!empty($oldPassword) || !empty($newPassword) || !empty($confirmPassword)) {
    if (empty($oldPassword) || empty($newPassword) || empty($confirmPassword)) {
        echo json_encode(['status' => 'error', 'message' => 'Please fill out all password fields.']);
        exit();
    }

    if (!password_verify($oldPassword, $current['password'])) {
        echo json_encode(['status' => 'error', 'message' => 'Old password is incorrect.']);
        exit();
    }

    if ($newPassword !== $confirmPassword) {
        echo json_encode(['status' => 'error', 'message' => 'New passwords do not match.']);
        exit();
    }

    $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
    $passwordSql = ", password=?";
} else {
    $hashedPassword = null;
    $passwordSql = "";
}

// Persist the profile changes.
$sql = "UPDATE users 
        SET fullname=?, address=?, occupation=?, phone=?, about=?, profile_pic=? {$passwordSql}
        WHERE user_id=?";

if ($hashedPassword) {
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sssssssi", $fullname, $address, $occupation, $phone, $about, $profilePic, $hashedPassword, $userId);
} else {
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssssssi", $fullname, $address, $occupation, $phone, $about, $profilePic, $userId);
}

$stmt->execute();
$stmt->close();

// Refresh the session with the updated profile values.
$_SESSION['fullname']    = $fullname;
$_SESSION['address']     = $address;
$_SESSION['occupation']  = $occupation;
$_SESSION['phone']       = $phone;
$_SESSION['about']       = $about;
$_SESSION['profile_pic'] = $profilePic;

$conn->close();

echo json_encode(['status' => 'success', 'message' => 'Profile updated successfully!']);
exit();
