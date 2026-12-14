document.addEventListener("DOMContentLoaded", () => {
  const tabs = document.querySelectorAll(".tab");
  const contents = document.querySelectorAll(".tab-content");
  const profilePicInput = document.getElementById("profilePicInput");
  const profilePicImg = document.getElementById("profilePreview");
  const form = document.getElementById("profileForm");
  const fullnameInput = document.getElementById("fullname");
  const fullnameError =
    fullnameInput?.parentElement.querySelector(".error-message");

  // Switch between the status and certificate panels.
  tabs.forEach((tab) => {
    tab.addEventListener("click", () => {
      tabs.forEach((t) => t.classList.remove("active"));
      contents.forEach((c) => c.classList.remove("active"));
      tab.classList.add("active");

      const target = document.getElementById(
        tab.id.replace("Tab", "Content")
      );
      if (target) target.classList.add("active");
    });
  });

  // Preview a newly selected profile picture.
  if (profilePicInput && profilePicImg) {
    profilePicInput.addEventListener("change", (event) => {
      const file = event.target.files?.[0];
      if (!file) return;
      const reader = new FileReader();
      reader.onload = (e) => {
        profilePicImg.src = e.target.result;
      };
      reader.readAsDataURL(file);
    });
  }

  // Validate and submit profile changes.
  form?.addEventListener("submit", async (e) => {
    e.preventDefault();

    // Require a name before submission.
    if (fullnameInput && fullnameInput.value.trim() === "") {
      if (fullnameError) fullnameError.style.display = "block";
      fullnameInput.focus();
      return;
    } else if (fullnameError) {
      fullnameError.style.display = "none";
    }

    const formData = new FormData(e.target);
    try {
      const res = await fetch(encodeURI("../PHP FORM/update_user.php"), {
        method: "POST",
        body: formData,
      });
      const data = await res.json();

      // Show the response in the status dialog when available.
      const popupOverlay = document.getElementById("popupOverlay");
      const popupMessage = document.getElementById("popupMessage");
      const popupCloseBtn = document.getElementById("popupCloseBtn");
      if (popupMessage) popupMessage.textContent = data.message || "Saved.";
      if (popupOverlay) popupOverlay.style.display = "flex";
      popupCloseBtn?.addEventListener("click", () => {
        popupOverlay.style.display = "none";
      });
    } catch (err) {
      console.error("Profile save failed:", err);
      alert("Failed to save profile.");
    }
  });

  // Update aggregate progress bars when present.
  function setAggregateBar(idBase, pct) {
    const bar = document.getElementById(idBase + "-bar");
    const pctEl = document.getElementById(idBase + "-pct");
    const n = Math.max(0, Math.min(100, Number(pct) || 0));
    if (bar) bar.style.width = n + "%";
    if (pctEl) pctEl.textContent = Math.round(n) + "%";
  }

  function applyPerItemBars(map) {
    // Match each progress label to its value in the response.
    document.querySelectorAll(".skill-section .skill-item").forEach((si) => {
      const label = (si.querySelector("label")?.textContent || "").trim();
      const span = si.querySelector(".skill-bar span");
      if (!span) return;

      const pct = map[label];
      if (pct == null) return;
      span.style.width = (Number(pct) || 0) + "%";
    });
  }

  async function loadProgressBars() {
    try {
      const res = await fetch(encodeURI("../PHP FORM/get_progress.php"), {
        cache: "no-store",
      });
      if (!res.ok) throw new Error("HTTP " + res.status);
      const json = await res.json();

      if (json.status !== "success") {
        console.error("Progress API error:", json.message || json);
        return;
      }

      const langProgress = json.languageProgress || {};
      const animProgress = json.animationProgress || {};

      // Calculate overall progress for each learning area.
      const progVals = Object.values(langProgress);
      const progAvg =
        progVals.length ? progVals.reduce((a, b) => a + b, 0) / progVals.length : 0;
      setAggregateBar("prog-total", progAvg);

      const animVals = Object.values(animProgress);
      const animAvg =
        animVals.length ? animVals.reduce((a, b) => a + b, 0) / animVals.length : 0;
      setAggregateBar("anim-total", animAvg);

      // Apply per-item progress to the visible programming and animation bars.
      applyPerItemBars(langProgress);
      applyPerItemBars(animProgress);

    } catch (err) {
      console.error("Failed to load progress:", err);
    }
  }

  loadProgressBars();
});
