// Toggle between Sign In and Sign Up forms
const signUpButton = document.getElementById('signUpButton');
const signInButton = document.getElementById('signInButton');
const signInForm = document.getElementById('signIn');
const signUpForm = document.getElementById('signup');

if (signUpButton && signInForm && signUpForm) {
    signUpButton.addEventListener('click', function () {
        signInForm.style.display = 'none';
        signUpForm.style.display = 'block';
    });
}

if (signInButton && signInForm && signUpForm) {
    signInButton.addEventListener('click', function () {
        signUpForm.style.display = 'none';
        signInForm.style.display = 'block';
    });
}

// Password Visibility Toggle for Login
const togglePassword = document.querySelector('#togglePassword');
const passwordInput = document.querySelector('#login-password');

if (togglePassword && passwordInput) {
    togglePassword.addEventListener('click', function () {
        const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
        passwordInput.setAttribute('type', type);
        this.classList.toggle('fa-eye');
        this.classList.toggle('fa-eye-slash');
    });
}

// Password Visibility Toggle for Registration
const toggleRegPassword = document.querySelector('#toggleRegPassword');
const regPasswordInput = document.querySelector('#reg-password');

if (toggleRegPassword && regPasswordInput) {
    toggleRegPassword.addEventListener('click', function () {
        const type = regPasswordInput.getAttribute('type') === 'password' ? 'text' : 'password';
        regPasswordInput.setAttribute('type', type);
        this.classList.toggle('fa-eye');
        this.classList.toggle('fa-eye-slash');
    });
}


// ==========================================
// SIDEBAR COLLAPSE / EXPAND TOGGLE
// ==========================================
document.addEventListener("DOMContentLoaded", function () {
    const sidebar = document.querySelector(".sidebar");
    const toggleButtons = document.querySelectorAll("#sidebarToggle, .menu-icon");

    if (!sidebar) return;

    // Restore saved sidebar state across pages
    const savedCollapsed = localStorage.getItem("fyp_sidebar_collapsed") === "true";
    sidebar.classList.toggle("collapsed", savedCollapsed);
    sidebar.style.display = savedCollapsed ? "none" : "flex";

    // Bind toggle behavior if button does not already use inline onclick
    toggleButtons.forEach(function (btn) {
        if (btn.hasAttribute("onclick") || btn.dataset.sidebarBound === "true") return;
        btn.dataset.sidebarBound = "true";

        btn.addEventListener("click", function () {
            sidebar.classList.toggle("collapsed");
            const nowCollapsed = sidebar.classList.contains("collapsed");
            sidebar.style.display = nowCollapsed ? "none" : "flex";
            localStorage.setItem("fyp_sidebar_collapsed", nowCollapsed ? "true" : "false");
        });
    });
});
