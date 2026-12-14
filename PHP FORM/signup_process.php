<?php
require 'db_connect.php';

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: signup.php?error=Invalid request");
    exit();
}

// Read submitted account details.
$student_id        = trim($_POST['student_id'] ?? '');
$fullname          = trim($_POST['fullname'] ?? '');
$username          = trim($_POST['username'] ?? '');
$email             = trim($_POST['email'] ?? '');
$password          = $_POST['password'] ?? '';
$confirm_password  = $_POST['confirm_password'] ?? '';

// Validate required fields and matching passwords.
if ($student_id === '' || $fullname === '' || $username === '' || $email === '' || $password === '' || $confirm_password === '') {
    header("Location: signup.php?error=All fields are required");
    exit();
}
if ($password !== $confirm_password) {
    header("Location: signup.php?error=Passwords do not match");
    exit();
}

// Check whether a column exists in the active database schema.
function col_exists(mysqli $conn, string $table, string $column): bool {
    $sql = "
        SELECT 1
        FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME   = ?
          AND COLUMN_NAME  = ?
        LIMIT 1
    ";
    $stmt = $conn->prepare($sql);
    if (!$stmt) return false;
    $stmt->bind_param('ss', $table, $column);
    $stmt->execute();
    $stmt->store_result();
    $ok = $stmt->num_rows > 0;
    $stmt->close();
    return $ok;
}

// Resolve allowlist column names supported by the active schema.
$allow_tbl        = 'allowed_students';
$has_student_id   = col_exists($conn, $allow_tbl, 'student_id');
$name_col         = col_exists($conn, $allow_tbl, 'full_name') ? 'full_name'
                  : (col_exists($conn, $allow_tbl, 'fullname') ? 'fullname' : null);
$active_col       = col_exists($conn, $allow_tbl, 'active') ? 'active'
                  : (col_exists($conn, $allow_tbl, 'is_active') ? 'is_active' : null);
$used_uid_col     = col_exists($conn, $allow_tbl, 'user_id') ? 'user_id'
                  : (col_exists($conn, $allow_tbl, 'used_by_user_id') ? 'used_by_user_id' : null);
$used_by_name_col = col_exists($conn, $allow_tbl, 'used_by') ? 'used_by' : null;
$used_at_col      = col_exists($conn, $allow_tbl, 'used_at') ? 'used_at' : null;
$expires_col      = col_exists($conn, $allow_tbl, 'expires_at') ? 'expires_at' : null;

// Require the student ID and full-name columns.
if (!$has_student_id || $name_col === null) {
    header("Location: signup.php?error=Server configuration error (allowlist columns missing)");
    exit();
}

// Build optional conditions for the allowlist lookup.
$cond_active    = $active_col    ? " AND {$active_col} = 1 " : "";
$cond_not_used  = $used_uid_col  ? " AND ({$used_uid_col} IS NULL OR {$used_uid_col} = 0) " : "";
// If no numeric user link exists, require the text link to be empty.
if (!$used_uid_col && $used_by_name_col) {
    $cond_not_used .= " AND ({$used_by_name_col} IS NULL OR {$used_by_name_col} = '') ";
}
$cond_not_exp   = $expires_col   ? " AND ({$expires_col} IS NULL OR {$expires_col} > NOW()) " : "";

// Verify the student ID and full name against the allowlist.
$allowSql = "
    SELECT id
    FROM {$allow_tbl}
    WHERE student_id = ?
      AND {$name_col} = ?
      {$cond_active}
      {$cond_not_used}
      {$cond_not_exp}
    LIMIT 1
";
$allowStmt = $conn->prepare($allowSql);
if (!$allowStmt) {
    header("Location: signup.php?error=Allowlist not configured");
    exit();
}
$allowStmt->bind_param("ss", $student_id, $fullname);
$allowStmt->execute();
$allowStmt->store_result();

if ($allowStmt->num_rows === 0) {
    $allowStmt->close();
    header("Location: signup.php?error=Student ID and name not found, inactive, expired, or already used");
    exit();
}
$allowStmt->bind_result($allowRowId);
$allowStmt->fetch();
$allowStmt->close();

// Ensure the username and email address are not already registered.
$checkStmt = $conn->prepare("SELECT 1 FROM users WHERE username = ? OR email = ? LIMIT 1");
if (!$checkStmt) {
    header("Location: signup.php?error=Server error (prepare uniqueness)");
    exit();
}
$checkStmt->bind_param("ss", $username, $email);
$checkStmt->execute();
$checkStmt->store_result();
if ($checkStmt->num_rows > 0) {
    $checkStmt->close();
    header("Location: signup.php?error=Username or email already exists");
    exit();
}
$checkStmt->close();

// Process an optional profile picture.
$profilePic = 'profile.png';
if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] === UPLOAD_ERR_OK) {
    $uploadDir = __DIR__ . '/../imgs/uploads/';
    if (!is_dir($uploadDir)) {
        @mkdir($uploadDir, 0755, true);
    }
    $fileTmp   = $_FILES['profile_pic']['tmp_name'];
    $fileName  = basename($_FILES['profile_pic']['name']);
    $fileExt   = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
    $allowed   = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

    if (in_array($fileExt, $allowed, true)) {
        $newFileName = 'profile_' . time() . '_' . mt_rand(1000, 9999) . '.' . $fileExt;
        $targetPath  = $uploadDir . $newFileName;
        if (move_uploaded_file($fileTmp, $targetPath)) {
            $profilePic = $newFileName;
        }
    }
}

// Hash the password before storing it.
$hashedPassword = password_hash($password, PASSWORD_DEFAULT);

// Insert the user, including the student ID when supported by the schema.
$hasStudentIdCol = false;
if ($colCheck = $conn->query("SHOW COLUMNS FROM users LIKE 'student_id'")) {
    $hasStudentIdCol = ($colCheck->num_rows > 0);
    $colCheck->close();
}

if ($hasStudentIdCol) {
    $insSql = "
        INSERT INTO users (student_id, fullname, username, email, password, role, profile_pic, date_created) 
        VALUES (?, ?, ?, ?, ?, 'user', ?, NOW())
    ";
    $insStmt = $conn->prepare($insSql);
    if (!$insStmt) {
        header("Location: signup.php?error=Server error (prepare user)");
        exit();
    }
    $insStmt->bind_param("ssssss", $student_id, $fullname, $username, $email, $hashedPassword, $profilePic);
} else {
    $insSql = "
        INSERT INTO users (fullname, username, email, password, role, profile_pic, date_created) 
        VALUES (?, ?, ?, ?, 'user', ?, NOW())
    ";
    $insStmt = $conn->prepare($insSql);
    if (!$insStmt) {
        header("Location: signup.php?error=Server error (prepare user)");
        exit();
    }
    $insStmt->bind_param("sssss", $fullname, $username, $email, $hashedPassword, $profilePic);
}

if (!$insStmt->execute()) {
    $insStmt->close();
    header("Location: signup.php?error=Error creating account");
    exit();
}
$newUserId = $conn->insert_id;
$insStmt->close();

// Link the allowlist record to the newly created user when supported.
$set_parts = [];
$types     = "";
$params    = [];

// Store the numeric user ID when that column is available.
if ($used_uid_col) {
    $set_parts[] = "{$used_uid_col} = ?";
    $types      .= "i";
    $params[]    = $newUserId;
}

// Store the student's name when a text column is available.
if ($used_by_name_col) {
    $set_parts[] = "{$used_by_name_col} = ?";
    $types      .= "s";
    $params[]    = $fullname;
}

// Record when the allowlist entry was used.
if ($used_at_col) {
    $set_parts[] = "{$used_at_col} = NOW()";
}

if (!empty($set_parts)) {
    $updSql = "UPDATE {$allow_tbl} SET " . implode(', ', $set_parts) . " WHERE id = ?";
    $types .= "i";
    $params[] = (int)$allowRowId;

    $updStmt = $conn->prepare($updSql);
    if ($types !== "") {
        $updStmt->bind_param($types, ...$params);
    }
    $updStmt->execute();
    $updStmt->close();
}

header("Location: login.php?success=Account created successfully. Please log in.");
$conn->close();
