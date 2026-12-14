document.addEventListener("DOMContentLoaded", () => {
    const addBtn = document.getElementById("addLessonBtn");
    const addModal = document.getElementById("addLessonModal");
    const closeBtns = document.querySelectorAll(".closeModal");

    // Open the lesson creation dialog.
    addBtn.addEventListener("click", () => {
        addModal.classList.remove("hidden");
    });

    // Close the active dialog.
    closeBtns.forEach(btn => {
        btn.addEventListener("click", () => {
            btn.closest(".modal").classList.add("hidden");
        });
    });

    // Delete the selected lesson after confirmation.
    document.querySelectorAll(".btn-delete").forEach(button => {
        button.addEventListener("click", () => {
            if (confirm("Are you sure you want to delete this lesson?")) {
                const id = button.dataset.id;

                fetch("../PHP FORM/delete_lesson.php", {
                    method: "POST",
                    headers: { "Content-Type": "application/x-www-form-urlencoded" },
                    body: `lesson_id=${id}`
                })
                .then(res => res.text())
                .then(data => {
                    if (data.trim() === "success") {
                        location.reload();
                    } else {
                        alert("Failed to delete lesson.");
                    }
                });
            }
        });
    });
});
