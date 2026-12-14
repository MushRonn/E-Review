<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>E-Review | Sign Up</title>
  <link rel="stylesheet" href="../css/signup.css">
  <link href="https://fonts.googleapis.com/css2?family=Tenor+Sans&display=swap" rel="stylesheet">
</head>

<body>
<header>
  <div class="logo">
    <img src="../imgs/logo.png" alt="Website Logo">
  </div>
</header>

<section class="signup-section">
  <div class="divider"></div>
  <h1>SIGN UP</h1>
  <p class="have-account">Already have an account? <a href="login.php">Log in</a></p>

  <div class="signup-box">
    <!-- The server validates the student allowlist in signup_process.php. -->
    <form id="signupForm" action="signup_process.php" method="POST" enctype="multipart/form-data" novalidate>
      <?php if (isset($_GET['error'])): ?>
        <p class="error-message"><?= htmlspecialchars($_GET['error']) ?></p>
      <?php endif; ?>
      <?php if (isset($_GET['success'])): ?>
        <p class="success-message"><?= htmlspecialchars($_GET['success']) ?></p>
      <?php endif; ?>

      <!-- Student ID must match an active allowlist record. -->
      <label>STUDENT ID NUMBER:</label>
      <div class="input-group">
        <input
          type="text"
          id="student_id"
          name="student_id"
          placeholder="e.g., 2025-00123"
          required
          autocomplete="off"
          inputmode="numeric"
        >
        <small class="status-text">Must match your school record exactly.</small>
      </div>

      <!-- Full name must match the allowlist record. -->
      <label>FULL NAME:</label>
      <div class="input-group">
        <input type="text" name="fullname" id="fullname" placeholder="Full name" required>
        <small class="status-text"></small>
      </div>

      <label>USERNAME:</label>
      <div class="input-group">
        <input type="text" id="username" name="username" placeholder="Username" required>
        <small id="usernameStatus" class="status-text"></small>
      </div>

      <label>E-MAIL:</label>
      <div class="input-group">
        <input type="email" id="email" name="email" placeholder="E-mail" required>
        <small id="emailStatus" class="status-text"></small>
      </div>

      <label>PASSWORD:</label>
      <div class="input-group password-wrapper">
        <input type="password" id="password" name="password" placeholder="Password" required>
        <span class="toggle-password"></span>
      </div>

      <label>CONFIRM PASSWORD:</label>
      <div class="input-group password-wrapper">
        <input type="password" id="confirm_password" name="confirm_password" placeholder="Confirm Password" required>
        <span class="toggle-password"></span>
        <p id="passwordError" class="error-text" style="display:none;">Passwords do not match</p>
      </div>

      <button type="submit" class="signup-submit">CREATE ACCOUNT</button>
    </form>
  </div>
</section>

<!-- Load shared form interactions. -->
<script src="../JS/form.js"></script>

<!-- Normalize the student ID before form submission. -->
<script>
  (function () {
    const form = document.getElementById('signupForm');
    const studentId = document.getElementById('student_id');
    const fullname = document.getElementById('fullname');

    if (studentId) {
      // Remove whitespace from the student ID on blur and before submission.
      const normalizeId = v => v.trim().replace(/\s+/g, '');
      studentId.addEventListener('blur', () => {
        studentId.value = normalizeId(studentId.value);
      });

      form.addEventListener('submit', (e) => {
        // Require a student ID and normalize it before submission.
        if (studentId.value.trim() === '') {
          e.preventDefault();
          studentId.focus();
        } else {
          studentId.value = normalizeId(studentId.value);
        }

        // Check for a name; the server verifies the allowlist match.
        if (fullname && fullname.value.trim() === '') {
          e.preventDefault();
          fullname.focus();
        }
      });
    }
  })();
</script>
</body>
</html>
