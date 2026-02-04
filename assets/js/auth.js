// assets/js/auth.js
// Handles login and registration via Fetch API.

async function handleAuthSubmit(event, type) {
    event.preventDefault();

    const form = event.target;
    const messageEl = document.getElementById(type === 'login' ? 'login-message' : 'register-message');
    messageEl.textContent = '';
    messageEl.className = 'form-message';

    const formData = new FormData(form);
    const data = Object.fromEntries(formData.entries());

    // Simple front-end check for password confirmation
    if (type === 'register' && data.password !== data.confirm_password) {
        messageEl.textContent = 'Passwords do not match.';
        messageEl.classList.add('error');
        return;
    }

    try {
        const response = await fetch('/src/api/' + type + '.php', {
            method: 'POST',
            headers: { 'Accept': 'application/json' },
            body: formData
        });

        const result = await response.json();

        if (response.ok && result.success) {
            messageEl.textContent = result.message || 'Success.';
            messageEl.classList.add('success');

            if (type === 'login') {
                // Redirect to dashboard after a short delay.
                setTimeout(() => {
                    window.location.href = '/public/dashboard.php';
                }, 800);
            } else {
                // On successful registration, redirect to login.
                setTimeout(() => {
                    window.location.href = '/public/login.php';
                }, 1000);
            }
        } else {
            messageEl.textContent = result.message || 'An error occurred. Please try again.';
            messageEl.classList.add('error');
        }
    } catch (error) {
        console.error(error);
        messageEl.textContent = 'Network error. Please check your connection.';
        messageEl.classList.add('error');
    }
}

document.addEventListener('DOMContentLoaded', () => {
    const loginForm = document.getElementById('login-form');
    if (loginForm) {
        loginForm.addEventListener('submit', (e) => handleAuthSubmit(e, 'login'));
    }

    const registerForm = document.getElementById('register-form');
    if (registerForm) {
        registerForm.addEventListener('submit', (e) => handleAuthSubmit(e, 'register'));
    }
});

