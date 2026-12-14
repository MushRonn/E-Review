<?php
session_start();
require_once "../PHP FORM/db_connect.php";

// Require an authenticated user.
if (!isset($_SESSION['user_id'])) {
    header("Location: ../PHP FORM/login.php");
    exit();
}

$user_id = (int)$_SESSION['user_id'];

// Load the current user's profile.
$stmt = $conn->prepare("
    SELECT user_id, fullname, email, address, occupation, phone, about, profile_pic
    FROM users
    WHERE user_id = ?
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

// Resolve the profile image, falling back to the default asset.
$defaultPic   = '../imgs/profile.png';
$uploadDir    = realpath(__DIR__ . '/../imgs/uploads/');
$uploadedFile = $uploadDir . DIRECTORY_SEPARATOR . ($user['profile_pic'] ?? '');

if (!empty($user['profile_pic']) && file_exists($uploadedFile)) {
    $profilePicPath = '../imgs/uploads/' . rawurlencode($user['profile_pic']) . '?t=' . time();
} else {
    $profilePicPath = $defaultPic;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>E-Review | Profile</title>
  <link rel="stylesheet" href="../css/profile.css">
  <link href="https://fonts.googleapis.com/css2?family=Tenor+Sans&display=swap" rel="stylesheet">
  <style>
    /* Styles for the profile progress tracker. */
    .progress-section{margin-top:24px}
    .progress-row{display:grid;grid-template-columns:120px 1fr 40px;gap:12px;align-items:center;margin:10px 0}
    .progress-track{height:12px;background:rgba(255,255,255,.15);border-radius:999px;overflow:hidden}
    .progress-fill{display:block;height:100%;width:0;transition:width .35s ease;background:rgba(255,255,255,.35)}
    .progress-pct{color:#fff;text-align:right}
  </style>
</head>
<body>
  <!-- Site header. -->
  <header>
    <div class="bg"><img src="../imgs/image.png" alt="Background"></div>
    <div class="logo"><img src="../imgs/logo.png" alt="Website Logo"></div>
    <nav>
      <a href="../pages/home.php">Home</a>
      <a href="../pages/schedule.php">Schedule</a>
      <a href="../user/profile.php" class="active">Profile</a>
      <a href="../pages/about.php">About Us</a>
    </nav>
    <a href="../PHP FORM/logout.php" class="login-btn">Log Out</a>
  </header>

  <!-- Profile content. -->
  <main class="profile-container">
    <!-- Profile summary. -->
    <section class="profile-header">
      <div class="profile-pic-wrapper">
        <div class="profile-pic">
          <img id="profilePreview" src="<?= $profilePicPath ?>" alt="Profile Picture">
          <label for="profilePicInput" class="edit-icon">✎</label>
        </div>
        <div class="profile-info">
          <h2><?= htmlspecialchars($user['fullname']) ?></h2>
          <p class="occupation">
            <?= htmlspecialchars($user['occupation'] ?: 'No occupation listed') ?>
            <span class="divider">|</span>
            <span><?= htmlspecialchars($user['address'] ?: 'No address provided') ?></span>
          </p>
        </div>
      </div>
    </section>

    <hr class="divider-line">

    <!-- Editable profile details. -->
    <section class="profile-details">
      <form id="profileForm" method="POST" enctype="multipart/form-data" class="profile-form">
        <input type="file" id="profilePicInput" name="profile_pic" accept="image/*" style="display:none" onchange="previewImage(event)">
        <div class="about-section">
          <label>About me</label>
          <textarea name="about" placeholder="Write something about yourself..."><?= htmlspecialchars($user['about']) ?></textarea>
        </div>

        <div class="info-grid">
          <div class="form-group">
            <label>Full Name</label>
            <input type="text" id="fullname" name="fullname" value="<?= htmlspecialchars($user['fullname']) ?>" readonly>
          </div>
          <div class="form-group">
            <label>Address</label>
            <input type="text" name="address" value="<?= htmlspecialchars($user['address']) ?>">
          </div>
          <div class="form-group">
            <label>Email</label>
            <input type="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" readonly>
          </div>
          <div class="form-group">
            <label>Occupation</label>
            <input type="text" name="occupation" value="<?= htmlspecialchars($user['occupation']) ?>">
          </div>
          <div class="form-group">
            <label>Phone</label>
            <input type="text" name="phone" value="<?= htmlspecialchars($user['phone']) ?>">
          </div>
        </div>

        <div class="save-logout-container">
          <button type="submit" class="save-btn">Save Changes</button>
        </div>
      </form>
    </section>

    <!-- Profile section tabs. -->
    <section class="tabs">
      <button class="tab active" id="statusTab">Status</button>
      <button class="tab" id="certTab">Certificates</button>
    </section>

    <!-- Progress status by learning area. -->
    <section class="tab-content active" id="statusContent">
      <div class="skills-container">
        <div class="skill-section">
          <h2>PROGRAMMING</h2>
          <div class="skill-item"><label>HTML</label><div class="skill-bar"><span style="width:0%"></span></div></div>
          <div class="skill-item"><label>CSS</label><div class="skill-bar"><span style="width:0%"></span></div></div>
          <div class="skill-item"><label>C++</label><div class="skill-bar"><span style="width:0%"></span></div></div>
          <div class="skill-item"><label>JavaScript</label><div class="skill-bar"><span style="width:0%"></span></div></div>
        </div>
      </div>

      <div class="skill-section">
        <h2>ANIMATION</h2>
        <div class="skill-item"><label>Photoshop</label><div class="skill-bar"><span style="width:0%"></span></div></div>
        <div class="skill-item"><label>3ds Max</label><div class="skill-bar"><span style="width:0%"></span></div></div>
      </div>
    </section>

    <section class="tab-content" id="certContent">
      <div class="certificate-box">
        <p>No certificates yet.</p>
      </div>
    </section>
  </main>
  <script src="../JS/profile.js"></script>
<script>
  // Add a labeled progress row to the supplied container.
  function renderRow(container, label, idBase) {
    const row = document.createElement('div');
    row.className = 'progress-row';
    row.innerHTML = `
      <div class="progress-label">${label}</div>
      <div class="progress-track"><div id="${idBase}-bar" class="progress-fill"></div></div>
      <div id="${idBase}-pct" class="progress-pct">0%</div>
    `;
    container.appendChild(row);
  }

  function setBar(idBase, pct) {
    const bar = document.getElementById(idBase + '-bar');
    const pctEl = document.getElementById(idBase + '-pct');
    const n = Math.max(0, Math.min(100, Number(pct) || 0));
    if (bar)   bar.style.width = n + '%';
    if (pctEl) pctEl.textContent = Math.round(n) + '%';
  }

  async function loadProgressBars() {
    try {
      const res = await fetch('../PHP FORM/get_progress.php', { cache: 'no-store' });
      if (!res.ok) throw new Error('HTTP ' + res.status);
      const json = await res.json();

      if (json.status !== 'success') {
        console.error('Progress API error:', json.message || json);
        return;
      }

      const langProgress = json.languageProgress || {};
      const animProgress = json.animationProgress || {};

      // Calculate aggregate progress.
      const progVals = Object.values(langProgress);
      const progAvg  = progVals.length ? progVals.reduce((a,b)=>a+b,0) / progVals.length : 0;
      setBar('prog-total', progAvg);

      const animVals = Object.values(animProgress);
      const animAvg  = animVals.length ? animVals.reduce((a,b)=>a+b,0) / animVals.length : 0;
      setBar('anim-total', animAvg);

      // Update the visible per-item progress bars.
      document.querySelectorAll('.skill-section .skill-item').forEach(si => {
        const label = (si.querySelector('label')?.textContent || '').trim();
        const span  = si.querySelector('.skill-bar span');
        if (!span) return;

        let pct = 0;
        if (label in langProgress) pct = langProgress[label];
        if (label in animProgress) pct = animProgress[label];
        span.style.width = (Number(pct) || 0) + '%';
      });

      // Render detailed progress rows when their containers are present.
      const progLangsDiv = document.getElementById('prog-langs');
      if (progLangsDiv) {
        progLangsDiv.innerHTML = '';
        Object.keys(langProgress).forEach(lang => {
          const idBase = 'prog-' + lang.toLowerCase().replace(/\s+/g, '-');
          renderRow(progLangsDiv, lang, idBase);
          setBar(idBase, langProgress[lang]);
        });
      }

      const animToolsDiv = document.getElementById('anim-tools');
      if (animToolsDiv) {
        animToolsDiv.innerHTML = '';
        Object.keys(animProgress).forEach(tool => {
          const idBase = 'anim-' + tool.toLowerCase().replace(/\s+/g, '-');
          renderRow(animToolsDiv, tool, idBase);
          setBar(idBase, animProgress[tool]);
        });
      }

    } catch (err) {
      console.error('Failed to load progress:', err);
    }
  }

  // Configure the status and certificate tabs.
  function wireTabs() {
    const statusTab = document.getElementById('statusTab');
    const certTab   = document.getElementById('certTab');
    const statusCt  = document.getElementById('statusContent');
    const certCt    = document.getElementById('certContent');

    if (!statusTab || !certTab || !statusCt || !certCt) return;

    function activate(tab) {
      statusTab.classList.toggle('active', tab === 'status');
      certTab.classList.toggle('active',   tab === 'cert');
      statusCt.classList.toggle('active',  tab === 'status');
      certCt.classList.toggle('active',    tab === 'cert');
    }

    statusTab.addEventListener('click', () => activate('status'));
    certTab.addEventListener('click',   () => activate('cert'));
    activate('status');
  }

  document.addEventListener('DOMContentLoaded', () => {
    wireTabs();
    loadProgressBars();
  });

  // Preview the selected profile image.
  function previewImage(evt) {
    const file = evt.target.files?.[0];
    if (!file) return;
    const r = new FileReader();
    r.onload = e => {
      const img = document.getElementById('profilePreview');
      if (img) img.src = e.target.result;
    };
    r.readAsDataURL(file);
  }
  window.previewImage = previewImage;
</script>

</body>
</html>
