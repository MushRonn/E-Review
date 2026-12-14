<?php
require 'db_connect.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] === UPLOAD_ERR_OK) {
    $userId = $_SESSION['user_id'];

    // Create the upload directory when necessary.
    $uploadDir = __DIR__ . '/../imgs/uploads/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    $uploadDir = realpath($uploadDir);

    $fileTmp = $_FILES['profile_pic']['tmp_name'];
    $fileExt = strtolower(pathinfo($_FILES['profile_pic']['name'], PATHINFO_EXTENSION));

    // Restrict uploads to supported image formats.
    $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    if (!in_array($fileExt, $allowed)) {
        header("Location: ../user/profile.php?error=Invalid file type");
        exit();
    }

    // Enforce the 5 MB upload limit.
    if ($_FILES['profile_pic']['size'] > 5 * 1024 * 1024) {
        header("Location: ../user/profile.php?error=File too large (max 5MB)");
        exit();
    }

    // Generate a unique filename for the uploaded image.
    $newFileName = 'profile_' . $userId . '_' . time() . '.' . $fileExt;
    $targetPath = $uploadDir . DIRECTORY_SEPARATOR . $newFileName;

    // Remove the previous profile image when it is not the default.
    $oldPicQuery = $conn->prepare("SELECT profile_pic FROM users WHERE user_id = ?");
    $oldPicQuery->bind_param("i", $userId);
    $oldPicQuery->execute();
    $oldPicQuery->bind_result($oldPic);
    $oldPicQuery->fetch();
    $oldPicQuery->close();

    if ($oldPic && $oldPic !== 'profile.png') {
        $oldPath = $uploadDir . DIRECTORY_SEPARATOR . $oldPic;
        if (file_exists($oldPath)) unlink($oldPath);
    }

    // Move the uploaded image into its destination directory.
    if (move_uploaded_file($fileTmp, $targetPath)) {
        // Save the new filename to the user record.
        $stmt = $conn->prepare("UPDATE users SET profile_pic = ? WHERE user_id = ?");
        $stmt->bind_param("si", $newFileName, $userId);

        if ($stmt->execute()) {
            $_SESSION['profile_pic'] = $newFileName;
            $stmt->close();
            $conn->close();
            header("Location: ../user/profile.php?success=Profile picture updated&t=" . time());
            exit();
        } else {
            $stmt->close();
            $conn->close();
            header("Location: ../user/profile.php?error=Database update failed");
            exit();
        }

    } else {
        $conn->close();
        header("Location: ../user/profile.php?error=File upload failed");
        exit();
    }
} else {
    $conn->close();
    header("Location: ../user/profile.php?error=No file selected or upload error");
    exit();
}
?>
