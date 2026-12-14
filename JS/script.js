// Coordinates programming lessons, progress updates, and the code preview.

document.addEventListener('DOMContentLoaded', () => {
  // References to the lesson interface.
  const langContainer = document.querySelector('.lesson-lang');
  const sidebar = document.querySelector('.sidebar');
  const content = document.querySelector('.content');
  const editor = document.getElementById('code-editor');
  const runBtn = document.getElementById('run-btn');
  const output = document.getElementById('code-output');
  const nextBtn = document.getElementById('nextLessonBtn');
  const modal = document.getElementById('nextLessonModal');
  const closeModalBtn = document.getElementById('closeModalBtn');
  const proceedBtn = document.getElementById('proceedBtn');

  // Current lesson and progress state.
  let currentLang = 'HTML';
  let currentLessons = [];
  let currentLessonIndex = 0;
  let completedLessonIds = new Set();

  // Store the unlocked lesson index separately for each user and language.
  const keyFor = lang => `prog_unlock_${USER_ID}_${String(lang).toLowerCase()}`;

  // Return the highest lesson index currently available to the user.
  function getUnlockedIndex(lang) {
    const raw = localStorage.getItem(keyFor(lang));
    const n = raw === null ? null : parseInt(raw, 10);
    if (Number.isFinite(n)) return n;
    // The first lesson is available when no progress has been saved.
    return 0;
  }
  function setUnlockedIndex(lang, idx) {
    const cur = getUnlockedIndex(lang);
    if (idx > cur) localStorage.setItem(keyFor(lang), String(idx));
  }

  // Keep lesson state in CSS classes; presentation is defined in the stylesheets.
  function markAsCompleted(btn) { btn.classList.add('completed'); btn.classList.remove('locked'); btn.classList.remove('active'); }
  function markAsUnlocked(btn) { btn.classList.remove('locked'); btn.classList.remove('completed'); }
  function markAsLocked(btn) { btn.classList.add('locked'); btn.classList.remove('active'); btn.classList.remove('completed'); }
  function markAsActive(btn) { btn.classList.add('active'); btn.classList.remove('locked'); }

  // Load completed lesson IDs from the server.
  async function fetchServerProgress() {
    try {
      const res = await fetch('../PHP FORM/get_progress.php');
      const json = await res.json();
      if (json && json.status === 'success' && Array.isArray(json.completedLessons)) {
        completedLessonIds = new Set(json.completedLessons.map(id => Number(id)));
      } else {
        completedLessonIds = new Set();
      }
    } catch (err) {
      console.warn('fetchServerProgress error', err);
      completedLessonIds = new Set();
    }
  }

  // Load lessons for the selected language.
  async function fetchLessons(language) {
    currentLessons = [];
    sidebar.innerHTML = '<p>Loading lessons...</p>';
    content.innerHTML = '<p>Choose a lesson to begin.</p>';
    try {
      const res = await fetch(`../PHP FORM/fetch_lessons_by_language.php?language=${encodeURIComponent(language)}`);
      const data = await res.json();
      if (!Array.isArray(data)) {
        sidebar.innerHTML = '<p style="color:red">Invalid lessons response</p>';
        return;
      }
      currentLessons = data;

      // Initialize the unlocked index from server progress when needed.
      if (localStorage.getItem(keyFor(language)) === null) {
        let highestCompleted = -1;
        currentLessons.forEach((ls, idx) => {
          if (completedLessonIds.has(Number(ls.lesson_id))) highestCompleted = Math.max(highestCompleted, idx);
        });
        const unlocked = Math.max(0, highestCompleted + 1);
        localStorage.setItem(keyFor(language), String(unlocked));
      }

      renderSidebar(language);

      // Open the first lesson after rendering the lesson list.
      const btns = sidebar.querySelectorAll('button');
      if (btns[0]) btns[0].click();

    } catch (err) {
      console.error('fetchLessons error', err);
      sidebar.innerHTML = '<p style="color:red">Failed to load lessons.</p>';
    }
  }

  // Render the lesson list and its current completion state.
  function renderSidebar(language) {
    sidebar.innerHTML = '';
    if (!currentLessons.length) {
      sidebar.innerHTML = '<p>No lessons available.</p>';
      content.innerHTML = '<p>Choose a lesson to begin.</p>';
      editor.value = '';
      return;
    }

    const unlockedIndex = getUnlockedIndex(language);

    currentLessons.forEach((lesson, idx) => {
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.textContent = lesson.title || `Lesson ${idx + 1}`;
      btn.dataset.index = String(idx);
      btn.dataset.lessonId = String(lesson.lesson_id);

      btn.classList.remove('locked', 'completed', 'active');

      if (completedLessonIds.has(Number(lesson.lesson_id))) {
        btn.classList.add('completed');
        btn.disabled = false;
        btn.addEventListener('click', () => loadLesson(idx, btn));
      } else if (idx <= unlockedIndex) {
        btn.disabled = false;
        btn.addEventListener('click', () => loadLesson(idx, btn));
      } else {
        btn.classList.add('locked');
        btn.disabled = true;
      }

      // Preserve the active lesson when rebuilding the list.
      if (idx === currentLessonIndex) btn.classList.add('active');

      sidebar.appendChild(btn);
    });
  }

  // Display the selected lesson.
  function loadLesson(index, button) {
    const lesson = currentLessons[index];
    if (!lesson) return;

    // Do not open a lesson marked as locked.
    if (button && button.classList.contains('locked')) return;

    // Update the active lesson indicator.
    sidebar.querySelectorAll('button').forEach(b => b.classList.remove('active'));
    if (button) button.classList.add('active');

    currentLessonIndex = index;

    content.innerHTML = `
      <div class="lesson">
        <h2>${lesson.title}</h2>
        <p>${lesson.description}</p>
        <div class="lesson-content">${lesson.content}</div>
      </div>
    `;

    // Populate the editor only when the lesson contains markup.
    editor.value = lesson.content && lesson.content.includes('<') ? lesson.content : '';

    // Require the current lesson to be completed before enabling Next.
    if (nextBtn) nextBtn.disabled = true;
  }

  // Render the current code and save lesson completion.
  function runCode() {
    const code = editor.value || '';
    if (currentLang === 'HTML') {
      output.srcdoc = code;
    } else if (currentLang === 'CSS') {
      output.srcdoc = `<html><head><style>${code}</style></head><body><h1>CSS Example</h1></body></html>`;
    } else if (currentLang === 'JavaScript') {
      output.srcdoc = `
        <html><body>
          <script>
            try { ${code} } catch (err) {
              document.write('<p style="color:red;">Error: ' + err.message + '</p>');
            }
          <\/script>
        </body></html>`;
    } else if (currentLang === 'C++') {
      output.srcdoc = `<pre>${escapeHTML(code)}</pre><p style="color:#444">C++ can't run in the browser.</p>`;
    }

    // Save progress after running the code.
    const lesson = currentLessons[currentLessonIndex];
    if (lesson && lesson.lesson_id) {
      markLessonComplete(lesson.lesson_id);
    }
  }

  function escapeHTML(str) {
    return str.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
  }

  // Mark the lesson complete through the progress endpoint.
  async function markLessonComplete(lessonId) {
    try {
      const res = await fetch('../PHP FORM/update_progress.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ lesson_id: Number(lessonId), progress_percent: 100 })
      });
      const json = await res.json();
      if (!(json && json.status === 'success')) {
        alert('Could not save progress. Please try again.');
        return;
      }

      // Update local progress state.
      completedLessonIds.add(Number(lessonId));

      // Find the highest completed lesson in the current sequence.
      let highestCompleted = -1;
      currentLessons.forEach((ls, idx) => {
        if (completedLessonIds.has(Number(ls.lesson_id))) highestCompleted = Math.max(highestCompleted, idx);
      });
      // Unlock the next lesson without exceeding the sequence bounds.
      const nextIndex = Math.min(highestCompleted + 1, currentLessons.length - 1);
      setUnlockedIndex(currentLang, nextIndex);

      // Refresh the lesson list and enable navigation when another lesson exists.
      renderSidebar(currentLang);

      if (currentLessonIndex + 1 < currentLessons.length) {
        if (nextBtn) nextBtn.disabled = false;
      } else {
        // Offer the quiz after the final lesson is complete.
        const take = confirm(`You've completed all lessons for ${currentLang}. Would you like to take the quiz now?`);
        if (take) {
          window.location.href = `../quiz/take.php?category=Programming&language=${encodeURIComponent(currentLang)}`;
        }
      }
    } catch (err) {
      console.error('markLessonComplete error', err);
      alert('Network error. Progress not saved.');
    }
  }

  // Open the confirmation dialog before moving to the next lesson.
  if (nextBtn) {
    nextBtn.addEventListener('click', () => {
      if (modal) modal.style.display = 'flex';
    });
  }
  // Close the confirmation dialog.
  if (closeModalBtn) {
    closeModalBtn.addEventListener('click', () => {
      if (modal) modal.style.display = 'none';
    });
  }
  // Move to the next lesson if it is unlocked.
  if (proceedBtn) {
    proceedBtn.addEventListener('click', () => {
      if (modal) modal.style.display = 'none';
      const nextIndex = currentLessonIndex + 1;
      if (nextIndex < currentLessons.length) {
        // Trigger the lesson button to reuse its loading handler.
        const btns = sidebar.querySelectorAll('button');
        if (btns[nextIndex] && !btns[nextIndex].classList.contains('locked')) {
          btns[nextIndex].click();
        }
        // Require completion of the newly opened lesson.
        if (nextBtn) nextBtn.disabled = true;
      }
    });
  }

  // Load lessons and progress when the selected language changes.
  if (langContainer) {
    langContainer.querySelectorAll('button').forEach(btn => {
      btn.addEventListener('click', async () => {
        langContainer.querySelectorAll('button').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');

        const lang = btn.dataset.lang || btn.textContent.trim();
        currentLang = lang;

        // Refresh server progress before loading lessons.
        await fetchServerProgress();
        await fetchLessons(currentLang);
        if (output) output.srcdoc = '';
      });
    });
  }

  // Configure handlers for expandable lesson details when present.
  document.querySelectorAll('.viewBtn').forEach(btn => {
    btn.addEventListener('click', () => {
      const lessonId = btn.dataset.id;
      const detail = document.getElementById(`lesson-detail-${lessonId}`);
      if (detail) {
        detail.classList.remove('hidden');
        detail.style.display = 'block';
        detail.style.animation = 'slideDown 0.3s ease';
      }
    });
  });
  document.addEventListener('click', (e) => {
    if (e.target.classList && e.target.classList.contains('closeDetail')) {
      const lessonId = e.target.dataset.id;
      const detail = document.getElementById(`lesson-detail-${lessonId}`);
      if (detail) {
        detail.style.animation = 'slideUp 0.3s ease';
        setTimeout(() => {
          detail.classList.add('hidden');
          detail.style.display = 'none';
        }, 250);
      }
    }
  });

  // Connect the Run button to the code preview.
  if (runBtn) runBtn.addEventListener('click', runCode);

  // Load progress and the default language's lessons.
  (async function init() {
    await fetchServerProgress();
    await fetchLessons(currentLang);
  })();

});
