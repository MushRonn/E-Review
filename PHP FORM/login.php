<?php
session_start();
require_once 'db_connect.php';

// Redirect authenticated users to the appropriate page.
if (isset($_SESSION['user_id'])) {
    header("Location: ../pages/home.php");
    exit();
}

if (isset($_SESSION['admin_id'])) {
    header("Location: ../admin/dashboard.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    if (empty($username) || empty($password)) {
        header("Location: login.php?error=Please fill in all fields.");
        exit();
    }

    // Find the account by username or email address.
    $stmt = $conn->prepare("SELECT * FROM users WHERE username = ? OR email = ?");
    $stmt->bind_param("ss", $username, $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        header("Location: login.php?error=Account not found.");
        exit();
    }

    $user = $result->fetch_assoc();

    if (!password_verify($password, $user['password'])) {
        header("Location: login.php?error=Incorrect password.");
        exit();
    }

    // Set the session and destination according to the account role.
    if ($user['role'] === 'admin') {
        $_SESSION['admin_id'] = $user['user_id'];
        $_SESSION['admin_name'] = $user['username'];
        $role = 'admin';
        $redirect = '../admin/dashboard.php';
    } else {
        $_SESSION['user_id'] = $user['user_id'];
        $_SESSION['username'] = $user['username'];
        $role = 'user';
        $redirect = '../pages/home.php';
    }

    // Record the login activity.
    $user_id = $user['user_id'];
    $ip = $_SERVER['REMOTE_ADDR'];

    $log_stmt = $conn->prepare("
        INSERT INTO login_activity (user_id, role, login_time, ip_address)
        VALUES (?, ?, NOW(), ?)
    ");
    $log_stmt->bind_param("iss", $user_id, $role, $ip);
    $log_stmt->execute();

    header("Location: $redirect");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>E-Review | Log In</title>
  <link rel="stylesheet" href="../css/login.css">
  <link href="https://fonts.googleapis.com/css2?family=Tenor+Sans&display=swap" rel="stylesheet">
</head>

<body>
<header>
  <div class="logo">
    <img src="../imgs/logo.png" alt="Website Logo">
  </div>
</header>

<section class="login-section">
  <h1>LOG IN</h1>
  <p class="create-account">Create a new account <a href="signup.php">Sign up</a></p>

  <div class="login-box">
    <h2>Profile</h2>

    <form action="login.php" method="POST">
      <?php if (isset($_GET['error'])): ?>
        <p class="error-message"><?= htmlspecialchars($_GET['error']) ?></p>
      <?php endif; ?>
      <?php if (isset($_GET['success'])): ?>
        <p class="success-message"><?= htmlspecialchars($_GET['success']) ?></p>
      <?php endif; ?>

      <label for="username">E-MAIL OR USERNAME:</label>
      <div class="input-group">
        <input type="text" id="username" name="username" placeholder="E-MAIL OR USERNAME:" required>
      </div>

      <label for="password">PASSWORD:</label>
      <div class="input-group password-wrapper">
        <input type="password" id="password" name="password" placeholder="PASSWORD:" required>
        <span class="toggle-password"></span>
      </div>

      <a href="#" class="forgot">Forgot Password?</a>
      <button type="submit" class="login-submit">LOG IN</button>
    </form>
  </div>
</section>

<script src="../JS/form.js"></script>
</body>
</html>
