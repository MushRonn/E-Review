// Admin dashboard interactions.
document.addEventListener('DOMContentLoaded', () => {
  const tabs         = document.querySelectorAll('.nav li[data-tab]');
  const tabContents  = document.querySelectorAll('.tab-content');

  const lessonModal  = document.getElementById('lessonModal');
  const closeModal   = document.getElementById('closeModal');
  const addLessonBtn = document.getElementById('addLessonBtn');
  const lessonForm   = document.getElementById('lessonForm');
  const modalTitle   = document.getElementById('modalTitle');

  // Lessons table: ID, title, category, language, creator, date, and actions.
  const lessonsTable = document.querySelector('#lessonsTable tbody');

  // Modal fields are refreshed when the dialog opens.
  let categorySelect  = document.getElementById('category');
  let languageSelect  = document.getElementById('language');
  let languageSection = document.getElementById('languageSection') || document.getElementById('languageField');

  let isEditMode = false;

  // Switch between dashboard tabs.
  if (tabs.length && tabContents.length) {
    tabs.forEach(tab => {
      tab.addEventListener('click', () => {
        tabs.forEach(t => t.classList.remove('active'));
        tab.classList.add('active');
        tabContents.forEach(content => {
          content.classList.remove('active');
          if (content.id === tab.getAttribute('data-tab')) content.classList.add('active');
        });
      });
    });
  }

  // Load dashboard data when the relevant elements are present.
  if (lessonsTable) loadLessons();
  loadProgress(); loadMessages(); loadLogins();

  // Create or retrieve the lesson upload controls.
  function ensureUploadElements() {
    let uploadSection = document.getElementById('uploadSection');
    if (!uploadSection && lessonForm) {
      uploadSection = document.createElement('div');
      uploadSection.id = 'uploadSection';
      uploadSection.style.display = 'none';

      const lbl = document.createElement('label');
      lbl.setAttribute('for', 'file');
      lbl.textContent = 'Upload File (for Animation):';

      const input = document.createElement('input');
      input.type = 'file';
      input.name = 'file';
      input.id   = 'file';
      input.accept = 'image/*,video/*';

      const preview = document.createElement('img');
      preview.id = 'imagePreview';
      preview.style.display   = 'none';
      preview.style.maxWidth  = '200px';
      preview.style.marginTop = '10px';

      uploadSection.appendChild(lbl);
      uploadSection.appendChild(input);
      uploadSection.appendChild(preview);

      const submitBtn = lessonForm.querySelector('button[type="submit"]');
      if (submitBtn) submitBtn.parentElement.insertBefore(uploadSection, submitBtn);
      else lessonForm.appendChild(uploadSection);
    }

    let uploadInput  = document.getElementById('file');
    let imagePreview = document.getElementById('imagePreview');

    if (!uploadInput) {
      uploadInput = document.createElement('input');
      uploadInput.type = 'file';
      uploadInput.name = 'file';
      uploadInput.id   = 'file';
      uploadInput.accept = 'image/*,video/*';
      uploadSection.appendChild(uploadInput);
    }
    if (!imagePreview) {
      imagePreview = document.createElement('img');
      imagePreview.id = 'imagePreview';
      imagePreview.style.display   = 'none';
      imagePreview.style.maxWidth  = '200px';
      imagePreview.style.marginTop = '10px';
      uploadSection.appendChild(imagePreview);
    }

    return { uploadSection, uploadInput, imagePreview };
  }

  function showUpload(show) {
    const { uploadSection, imagePreview } = ensureUploadElements();
    uploadSection.style.display = show ? 'block' : 'none';
    if (!show && imagePreview) imagePreview.style.display = 'none';
  }

  // Update language and upload controls for the selected category.
  function populateLanguageOptions(categoryValue, preset = '') {
    languageSelect  = document.getElementById('language');
    languageSection = document.getElementById('languageSection') || document.getElementById('languageField');
    if (!languageSelect) return;

    languageSelect.innerHTML = '';
    const addOpt = (value, label = null) => {
      const o = document.createElement('option');
      o.value = value;
      o.textContent = label || value;
      languageSelect.appendChild(o);
    };
    addOpt('', '-- Select Language/Tool --');

    if (categoryValue === 'Programming') {
      addOpt('HTML');
      addOpt('CSS');
      addOpt('C++');
      addOpt('JavaScript', 'JAVASCRIPT');

      if (languageSection) languageSection.style.display = 'block';
      languageSelect.disabled = false;

      showUpload(false);
      const { uploadInput } = ensureUploadElements();
      uploadInput.required = false;
    } else if (categoryValue === 'Animation') {
      addOpt('3ds Max');
      addOpt('Photoshop');

      if (languageSection) languageSection.style.display = 'block';
      languageSelect.disabled = false;

      showUpload(true);
      const { uploadInput } = ensureUploadElements();
      uploadInput.required = false;
    } else {
      if (languageSection) languageSection.style.display = 'none';
      languageSelect.disabled = true;

      showUpload(false);
      const { uploadInput } = ensureUploadElements();
      uploadInput.required = false;
    }

    if (preset) {
      const exists = Array.from(languageSelect.options).some(opt =>
        opt.value === preset || opt.textContent === preset
      );
      if (exists) languageSelect.value = preset;
    }
  }

  // Open and close the lesson dialog.
  if (addLessonBtn && lessonModal && lessonForm) {
    addLessonBtn.addEventListener('click', () => {
      isEditMode = false;
      lessonForm.reset();
      if (modalTitle) modalTitle.textContent = 'Add Lesson';

      // Refresh references to the current modal fields.
      categorySelect  = document.getElementById('category');
      languageSelect  = document.getElementById('language');
      languageSection = document.getElementById('languageSection') || document.getElementById('languageField');

      ensureUploadElements();
      populateLanguageOptions(categorySelect ? categorySelect.value : '');

      if (categorySelect) {
        categorySelect.onchange = function () {
          populateLanguageOptions(this.value);
        };
      }

      const { imagePreview } = ensureUploadElements();
      if (imagePreview) { imagePreview.src = ''; imagePreview.style.display = 'none'; }

      // Apply the dialog's open state.
      lessonModal.classList.remove('hidden');
      lessonModal.classList.add('open');
    });
  }

  if (closeModal && lessonModal) {
    closeModal.addEventListener('click', () => {
      lessonModal.classList.remove('open');
      lessonModal.classList.add('hidden');
    });
  }
  window.addEventListener('click', e => {
    if (e.target === lessonModal) {
      lessonModal.classList.remove('open');
      lessonModal.classList.add('hidden');
    }
  });

  // Preview an uploaded image.
  (function bindPreview() {
    const { uploadInput, imagePreview } = ensureUploadElements();
    if (uploadInput && imagePreview) {
      uploadInput.addEventListener('change', e => {
        const file = e.target.files[0];
        if (!file) { imagePreview.src = ''; imagePreview.style.display = 'none'; return; }
        const reader = new FileReader();
        reader.onload = ev => { imagePreview.src = ev.target.result; imagePreview.style.display = 'block'; };
        reader.readAsDataURL(file);
      });
    }
  })();

  // Submit lesson changes.
  if (lessonForm) {
    lessonForm.addEventListener('submit', async e => {
      e.preventDefault();

      // Disabled form controls are omitted from FormData.
      const langEl = document.getElementById('language');
      if (langEl) langEl.disabled = false;

      const formData = new FormData(lessonForm);

      const category = formData.get('category');
      const language = formData.get('language');
      if ((category === 'Programming' || category === 'Animation') && !language) {
        showPopup('Please select a language/tool.', true);
        return;
      }

      const endpoint = isEditMode ? '../PHP FORM/edit_lesson.php' : '../PHP FORM/add_lesson.php';

      let data;
      try {
        const res = await fetch(endpoint, { method: 'POST', body: formData });
        data = await res.json();
      } catch {
        showPopup('Unexpected server response.', true);
        return;
      }

      if (data.status === 'success') {
        showPopup(isEditMode ? 'Lesson updated successfully!' : 'Lesson added successfully!');
        lessonModal.classList.remove('open');
        lessonModal.classList.add('hidden');
        if (lessonsTable) loadLessons(); else window.location.reload();
      } else {
        showPopup(data.message || 'Something went wrong.', true);
      }
    });
  }

  // Fetch and render lessons.
  async function loadLessons() {
    if (!lessonsTable) return;

    let data = [];
    try {
      const res = await fetch('../PHP FORM/fetch_lessons.php');
      data = await res.json();
    } catch {
      showPopup('Failed to load lessons.', true);
      return;
    }

    lessonsTable.innerHTML = '';

    data.forEach(row => {
      const isAnimation = row.category === 'Animation';
      const hasFile = row.file_path && row.file_path.startsWith('data:');

      lessonsTable.innerHTML += `
        <tr class="lesson-row" data-id="${row.lesson_id}">
          <td>${row.lesson_id}</td>
          <td>${row.title}</td>
          <td>${row.category}</td>
          <td>${row.language || ''}</td>
          <td>${row.created_by ?? ''}</td>
          <td>${row.created_at}</td>
          <td>
            <button class="secondary-btn editBtn" data-id="${row.lesson_id}">Edit</button>
            <button class="primary-btn deleteBtn" data-id="${row.lesson_id}">Delete</button>
            ${isAnimation ? `<button class="viewBtn" data-id="${row.lesson_id}">View</button>` : ''}
          </td>
        </tr>

        ${isAnimation ? `
          <tr class="lesson-detail hidden" id="lesson-detail-${row.lesson_id}" style="display:none;">
            <td colspan="7" class="lesson-content-cell">
              <div class="lesson-content-box">
                <h3>${row.title}</h3>
                <p>${row.description}</p>
                <div class="lesson-text">${row.content}</div>
                ${hasFile ? `<img src="${row.file_path}" alt="${row.title}" class="lesson-image" id="lesson-img-${row.lesson_id}" style="display:none;">` : ''}
                <button class="closeDetail secondary-btn" data-id="${row.lesson_id}">Close</button>
              </div>
            </td>
          </tr>
        ` : ''}
      `;
    });

    document.querySelectorAll('.editBtn').forEach(btn => btn.addEventListener('click', editLesson));
    document.querySelectorAll('.deleteBtn').forEach(btn => btn.addEventListener('click', deleteLesson));
    document.querySelectorAll('.viewBtn').forEach(btn => btn.addEventListener('click', expandLesson));
    document.querySelectorAll('.closeDetail').forEach(btn => btn.addEventListener('click', closeLesson));
  }

  // Expand or collapse lesson details.
  function expandLesson(e) {
    const id = e.target.dataset.id;
    const detailRow = document.getElementById(`lesson-detail-${id}`);
    const image = document.getElementById(`lesson-img-${id}`);
    if (!detailRow) return;
    detailRow.style.display = 'table-row';
    detailRow.classList.remove('hidden');
    detailRow.style.animation = 'slideDown 0.3s ease';
    if (image) image.style.display = 'block';
  }

  function closeLesson(e) {
    const id = e.target.dataset.id;
    const detailRow = document.getElementById(`lesson-detail-${id}`);
    const image = document.getElementById(`lesson-img-${id}`);
    if (!detailRow) return;
    detailRow.style.animation = 'slideUp 0.3s ease';
    setTimeout(() => {
      if (image) image.style.display = 'none';
      detailRow.classList.add('hidden');
      detailRow.style.display = 'none';
    }, 250);
  }

  // Populate the dialog with the selected lesson.
  function editLesson(e) {
    const row = e.target.closest('tr');
    const cells = row.querySelectorAll('td');
    const lessonId = cells[0].textContent;

    const idInput    = document.getElementById('lesson_id');
    const titleInput = document.getElementById('title');
    const catInput   = document.getElementById('category');
    const langInput  = document.getElementById('language');

    if (idInput)    idInput.value = lessonId;
    if (titleInput) titleInput.value = cells[1].textContent;
    if (catInput)   catInput.value = cells[2].textContent;

    populateLanguageOptions(cells[2].textContent, cells[3].textContent);
    if (langInput) langInput.value = cells[3].textContent;

    const { imagePreview } = ensureUploadElements();
    const image = document.getElementById(`lesson-img-${lessonId}`);
    if (imagePreview) {
      if (image && image.src) {
        imagePreview.src = image.src;
        imagePreview.style.display = 'block';
      } else {
        imagePreview.src = '';
        imagePreview.style.display = 'none';
      }
    }

    if (modalTitle) modalTitle.textContent = 'Edit Lesson';
    isEditMode = true;
    lessonModal.classList.remove('hidden');
    lessonModal.classList.add('open');
  }

  // Delete the selected lesson.
  async function deleteLesson(e) {
    if (!confirm('Are you sure you want to delete this lesson?')) return;
    const id = e.target.dataset.id;
    const formData = new FormData();
    formData.append('lesson_id', id);

    let data;
    try {
      const res = await fetch('../PHP FORM/delete_lesson.php', { method: 'POST', body: formData });
      data = await res.json();
    } catch {
      showPopup('Unexpected server response.', true);
      return;
    }

    if (data.status === 'success') {
      showPopup('Lesson deleted successfully.');
      if (lessonsTable) loadLessons(); else window.location.reload();
    } else {
      showPopup(data.message || 'Error deleting lesson.', true);
    }
  }

  // Display a transient status message.
  function showPopup(message, isError = false) {
    const popup = document.createElement('div');
    popup.textContent = message;
    popup.className = 'popup-message';
    Object.assign(popup.style, {
      position: 'fixed',
      top: '20px',
      right: '20px',
      backgroundColor: isError ? '#d9534f' : '#5cb85c',
      color: 'white',
      padding: '12px 20px',
      borderRadius: '6px',
      boxShadow: '0 2px 10px rgba(0,0,0,0.3)',
      zIndex: '9999',
      fontSize: '15px',
      transition: 'opacity 0.4s ease'
    });
    document.body.appendChild(popup);
    setTimeout(() => {
      popup.style.opacity = '0';
      setTimeout(() => popup.remove(), 400);
    }, 2000);
  }

  // Reserved for dashboard data loaders that are not implemented yet.
  function loadProgress() {}
  function loadMessages() {}
  function loadLogins() {}
});

// Schedule management interactions.
document.addEventListener('DOMContentLoaded', () => {
  const eventForm = document.getElementById('eventForm');
  if (!eventForm) return;

  eventForm.addEventListener('submit', function(e) {
    e.preventDefault();
    const formData = new FormData(eventForm);
    fetch('../PHP FORM/add_event.php', { method: 'POST', body: formData })
      .then(r => r.json())
      .then(data => {
        if (data.success) {
          alert('Event added successfully!');
          if (typeof loadEvents === 'function') loadEvents();
        } else {
          alert('Error: ' + data.message);
        }
      })
      .catch(err => console.error('Error adding event:', err));
  });
});

// Switch between dashboard sections.
document.querySelectorAll(".nav li[data-tab]").forEach(tab => {
  tab.addEventListener("click", () => {
    document.querySelectorAll(".tab-content").forEach(section => section.classList.remove("active"));
    document.querySelectorAll(".nav li").forEach(li => li.classList.remove("active"));
    tab.classList.add("active");
    document.getElementById(tab.dataset.tab).classList.add("active");
  });
});

// Open and close the schedule dialog.
const scheduleModal = document.getElementById("scheduleModal");
const closeScheduleModal = document.getElementById("closeScheduleModal");
document.getElementById("addScheduleBtn")?.addEventListener("click", () => {
  if (scheduleModal) scheduleModal.style.display = "flex";
});
closeScheduleModal?.addEventListener("click", () => {
  if (scheduleModal) scheduleModal.style.display = "none";
});
window.onclick = (e) => {
  if (e.target == scheduleModal) scheduleModal.style.display = "none";
};

// Submit a new schedule event.
document.getElementById("addEventForm")?.addEventListener("submit", async function(e) {
  e.preventDefault();

  const formData = new FormData(this);
  const response = await fetch("../PHP FORM/add_event.php", {
    method: "POST",
    body: formData
  });
  const result = await response.json();

  if (result.success) {
    alert("Event added successfully!");
    location.reload();
  } else {
    alert(result.message || "Error adding event.");
  }
});
