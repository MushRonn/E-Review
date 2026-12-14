// Toggle password visibility on authentication forms.
document.querySelectorAll('.toggle-password').forEach(btn => {
    btn.addEventListener('click', () => {
        const input = btn.previousElementSibling;
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        btn.textContent = show ? 'Hide' : 'Show';
    });
});

// Confirm that the sign-up passwords match.
const signupForm = document.getElementById('signupForm');
if (signupForm) {
    signupForm.addEventListener('submit', e => {
        const pass = document.getElementById('password').value;
        const confirm = document.getElementById('confirm_password').value;
        const error = document.getElementById('passwordError');
        if (pass !== confirm) {
            e.preventDefault();
            error.style.display = 'block';
        } else {
            error.style.display = 'none';
        }
    });
}

// Validate usernames against the configured restricted terms.
const rudeWords = ['fuck', 'bitch', 'asshole', 'nigger', 'slut', 'gay', 'idiot'];
const usernameInput = document.getElementById('username');
if (usernameInput) {
    usernameInput.addEventListener('input', e => {
        const val = e.target.value.toLowerCase();
        const found = rudeWords.some(word => val.includes(word));
        const status = document.getElementById('usernameStatus');
        if (found) {
            status.textContent = ' Inappropriate username';
            status.style.color = 'red';
        } else {
            status.textContent = '';
        }
    });
}

// Check whether a username or email address is already registered.
function liveCheck(field, value) {
    const status = document.getElementById(field + 'Status');
    status.textContent = 'Checking...';
    status.style.color = '#777';

    fetch('check_user_exists.php?' + field + '=' + encodeURIComponent(value))
        .then(res => res.json())
        .then(data => {
            if (data.exists) {
                status.textContent = `${field.charAt(0).toUpperCase() + field.slice(1)} already used`;
                status.style.color = 'red';
            } else {
                status.textContent = `${field.charAt(0).toUpperCase() + field.slice(1)} available`;
                status.style.color = 'green';
            }
        })
        .catch(() => {
            status.textContent = 'Error checking';
            status.style.color = 'red';
        });
}

if (usernameInput) {
    usernameInput.addEventListener('input', e => {
        const value = e.target.value.trim();
        if (value.length >= 3) liveCheck('username', value);
    });
}

const emailInput = document.getElementById('email');
if (emailInput) {
    emailInput.addEventListener('input', e => {
        const value = e.target.value.trim();
        if (value.length >= 5 && value.includes('@')) liveCheck('email', value);
    });
}

// Require a full name before submitting the profile form.
const profileForm = document.getElementById('profileForm');
if (profileForm) {
    profileForm.addEventListener('submit', e => {
        const fullname = document.getElementById('fullname');
        const errorMsg = document.getElementById('fullnameError');

        if (fullname.value.trim() === "") {
            e.preventDefault();
            errorMsg.style.display = "block";
            fullname.style.border = "1px solid red";
            fullname.focus();
        } else {
            errorMsg.style.display = "none";
            fullname.style.border = "";
        }
    });

    document.getElementById('fullname').addEventListener('input', e => {
        if (e.target.value.trim() !== "") {
            document.getElementById('fullnameError').style.display = 'none';
            e.target.style.border = "";
        }
    });
}

// Preview the selected profile image.
function previewImage(event) {
    const reader = new FileReader();
    reader.onload = function () {
        const output = document.getElementById("profilePreview");
        if (output) output.src = reader.result;
    };
    reader.readAsDataURL(event.target.files[0]);
}

const previewImg = document.getElementById('profilePreview');
if (previewImg) {
    previewImg.addEventListener('click', () => {
        const fileInput = document.getElementById('profilePicInput');
        if (fileInput) fileInput.click();
    });
}

// Toggle password visibility for controls inside password wrappers.
document.addEventListener("DOMContentLoaded", () => {
  document.querySelectorAll(".toggle-password").forEach(btn => {
    btn.addEventListener("click", () => {
      const input = btn.parentElement.querySelector("input");
      if (!input) return;

      const isHidden = input.type === "password";
      input.type = isHidden ? "text" : "password";
      btn.textContent = isHidden ? "Hide" : "Show";
    });
  });
});
