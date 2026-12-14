<?php
session_start();
require_once "../PHP FORM/db_connect.php";

// Require an authenticated user.
if (!isset($_SESSION['user_id'])) {
  header("Location: ../PHP FORM/login.php");
  exit();
}
$user_id = (int)$_SESSION['user_id'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>E-Review | Animation Lessons</title>
  <link rel="stylesheet" href="../css/style.css" />
  <link href="https://fonts.googleapis.com/css2?family=Tenor+Sans&display=swap" rel="stylesheet" />
  <style>
    .lesson-section {
      width: 90%;
      margin: 40px auto;
      background: rgba(0, 0, 0, 0.55);
      border-radius: 16px;
      padding: 25px;
      box-shadow: inset 0 0 15px rgba(255, 255, 255, 0.1);
    }
    .lesson-lang {
      display: flex;
      justify-content: center;
      gap: 20px;
      margin-bottom: 20px;
    }
    .lesson-lang button {
      background: rgba(255, 255, 255, 0.1);
      border: none;
      color: #fff;
      padding: 10px 20px;
      border-radius: 10px;
      font-family: 'Tenor Sans';
      cursor: pointer;
      transition: 0.3s;
    }
    .lesson-lang button.active { background: #a184ff; }

    .lesson-wrapper {
      display: flex;
      gap: 20px;
      flex-wrap: wrap;
      justify-content: center;
    }
    .lesson-card {
      width: 260px;
      background: rgba(255, 255, 255, 0.07);
      border-radius: 12px;
      overflow: hidden;
      text-align: center;
      transition: 0.3s;
      cursor: pointer;
      position: relative;
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
    }
    .lesson-card.locked {
      opacity: 0.4;
      cursor: not-allowed;
    }
    .lesson-card.locked::after {
      content: "🔒 Locked";
      position: absolute;
      top: 45%;
      left: 50%;
      transform: translate(-50%, -50%);
      color: #fff;
      background: rgba(0, 0, 0, 0.6);
      padding: 4px 10px;
      border-radius: 8px;
      font-size: 14px;
    }
    .lesson-card:hover:not(.locked) {
      transform: translateY(-5px);
      background: rgba(255, 255, 255, 0.15);
    }
    .lesson-card img {
      width: 100%;
      height: 150px;
      object-fit: cover;
    }
    .lesson-card h3 {
      font-size: 16px;
      color: white;
      padding: 10px;
      margin: 0;
    }
    .lesson-card p {
      color: #cfcfcf;
      font-size: 13px;
      padding: 0 10px 15px;
    }
    .lesson-content {
      margin-top: 30px;
      padding: 20px;
      background: rgba(255, 255, 255, 0.1);
      border-radius: 12px;
      color: white;
      line-height: 1.5;
    }
    .lesson-content img {
      max-width: 100%;
      border-radius: 10px;
      margin-top: 15px;
    }
    .content-actions {
      margin-top: 14px;
      display: flex;
      gap: 10px;
      flex-wrap: wrap;
      align-items: center;
    }
    .btn {
      border: none;
      border-radius: 8px;
      padding: 10px 14px;
      cursor: pointer;
      font-family: 'Tenor Sans';
    }
    .btn-primary { background: #7b6cff; color: #fff; }
    .btn-secondary { background: rgba(255,255,255,.18); color: #fff; }
    .btn[disabled] { opacity: .6; cursor: not-allowed; }
    .no-lessons { color: #ff5e5e; text-align: center; margin-top: 30px; }
  </style>
</head>
<body>
  <div class="bg">
    <img src="../imgs/image.png" alt="Background">
  </div>

  <header>
    <div class="logo">
      <img src="../imgs/logo.png" alt="Website Logo" />
    </div>
    <nav>
      <a href="../pages/home.php">Home</a>
      <a href="../pages/schedule.php">Schedule</a>
      <a href="../user/profile.php">Profile</a>
      <a href="../pages/about.php">About us</a>
    </nav>
    <a href="../PHP FORM/logout.php" class="login-btn">Log Out</a>
  </header>

  <section class="download-section">
    <h2>Download Our Animation Practice App</h2>
    <p>Get the mobile version of our animation app for offline use.</p>
    <div class="download-container">
      <img src="../imgs/icon.png" alt="App Icon" class="app-icon" />
      <a href="https://drive.google.com/uc?export=download&id=1NtsWGWgEAzDiSHFEnIhQxQgY9HSDvSNC" class="download-btn" download>
        Download App
      </a>
    </div>
  </section>

  <section class="lesson-section">
    <div class="lesson-lang">
      <button class="active" data-lang="Photoshop">Photoshop Adobe</button>
      <button data-lang="3ds Max">3ds Max</button>
    </div>

    <div class="lesson-wrapper" id="lessonContainer">
      <p class="no-lessons">Loading lessons...</p>
    </div>

    <div class="lesson-content" id="lessonContent" style="display:none;"></div>
  </section>

  <script>
    const USER_ID = <?= (int)$user_id ?>;
    const buttons = document.querySelectorAll('.lesson-lang button');
    const container = document.getElementById('lessonContainer');
    const contentBox = document.getElementById('lessonContent');
    let lessonsData = [];
    let currentLessonId = null;
    let completedLessons = [];

    // Load completed lessons from the server.
    async function loadCompletedLessons(category, language) {
      try {
        const qs = new URLSearchParams({ user_id: USER_ID, category, language });
        const res = await fetch(`../PHP FORM/get_completed_lessons.php?${qs.toString()}`);
        const data = await res.json();
        completedLessons = Array.isArray(data.completed) ? data.completed : [];
      } catch {
        completedLessons = [];
      }
    }

    function safe(text) {
      return (text ?? '').toString();
    }

    async function loadLessons(language) {
      // Include the selected category and language in the completion lookup.
      await loadCompletedLessons('Animation', language);

      container.innerHTML = '<p class="no-lessons">Loading lessons...</p>';
      contentBox.style.display = 'none';

      try {
        const qs = new URLSearchParams({ category: 'Animation', language });
        const response = await fetch(`../PHP FORM/load_lessons.php?${qs.toString()}`);
        const data = await response.json();

        if (data.status === 'success' && Array.isArray(data.lessons) && data.lessons.length > 0) {
          container.innerHTML = '';
          lessonsData = data.lessons;

          data.lessons.forEach((lesson, index) => {
            const prevId = index > 0 ? data.lessons[index - 1].lesson_id : null;
            const isUnlocked = index === 0 || completedLessons.includes(prevId);
            const imgSrc = lesson.file_path && lesson.file_path.length ? lesson.file_path : '../imgs/placeholder.png';

            const card = document.createElement('div');
            card.classList.add('lesson-card');
            if (!isUnlocked) card.classList.add('locked');
            card.innerHTML = `
              <img src="${imgSrc}" alt="${safe(lesson.title)}">
              <h3>${safe(lesson.title)}</h3>
              <p>${safe(lesson.description)}</p>
            `;

            card.addEventListener('click', () => {
              if (!isUnlocked) return;
              if (currentLessonId === lesson.lesson_id) {
                contentBox.style.display = contentBox.style.display === 'none' ? 'block' : 'none';
                if (contentBox.style.display === 'none') currentLessonId = null;
              } else {
                showLesson(lesson, index, language);
              }
            });

            container.appendChild(card);
          });
        } else {
          container.innerHTML = '<p class="no-lessons">No lessons found for this category.</p>';
        }
      } catch (error) {
        container.innerHTML = '<p class="no-lessons">Failed to load lessons.</p>';
      }
    }

    // Keep the selected language when reloading the lesson list.
    async function showLesson(lesson, index, language) {
      currentLessonId = lesson.lesson_id;
      contentBox.innerHTML = `
        <h2>${safe(lesson.title)}</h2>
        <p>${safe(lesson.description)}</p>
        <div>${safe(lesson.content)}</div>
        ${lesson.file_path ? `<img src="${lesson.file_path}" alt="${safe(lesson.title)}">` : ''}
        <div class="content-actions">
          <button id="completeBtn" class="btn btn-primary">Mark as Complete</button>
          <button id="nextBtn" class="btn btn-secondary" disabled>Next Lesson</button>
        </div>
      `;
      contentBox.style.display = 'block';
      contentBox.scrollIntoView({ behavior: 'smooth' });

      const completeBtn = document.getElementById('completeBtn');
      const nextBtn = document.getElementById('nextBtn');

      completeBtn.addEventListener('click', async () => {
        // Save completion to the progress field used by lesson access checks.
        const body = new URLSearchParams({
          lesson_id: lesson.lesson_id,
          progress_percent: 100
        });

        const res = await fetch('../PHP FORM/mark_progress.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
          body
        });

        try { await res.json(); } catch {}

        alert('Lesson marked as complete!');
        completedLessons.push(lesson.lesson_id);
        if (lessonsData[index + 1]) nextBtn.disabled = false;

        // Reload lessons for the currently selected language.
        await loadLessons(language);
      });

      nextBtn.addEventListener('click', () => {
        if (lessonsData[index + 1]) showLesson(lessonsData[index + 1], index + 1, language);
      });
    }

    buttons.forEach(btn => {
      btn.addEventListener('click', () => {
        buttons.forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        loadLessons(btn.dataset.lang);
      });
    });

    // Load the default animation tool.
    loadLessons('Photoshop');
  </script>

</body>
</html>
