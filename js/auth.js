/**
 * Auth Pages - Login & Register form handlers.
 */

document.addEventListener('DOMContentLoaded', () => {
    // If already logged in, redirect to home
    if (isLoggedIn()) {
        window.location.href = getBasePath() + 'index.html';
        return;
    }

    const loginForm = document.getElementById('login-form');
    const registerForm = document.getElementById('register-form');

    if (loginForm) {
        loginForm.addEventListener('submit', handleLogin);
    }

    if (registerForm) {
        registerForm.addEventListener('submit', handleRegister);
    }
});

async function handleLogin(e) {
    e.preventDefault();
    const email = document.getElementById('email').value.trim();
    const password = document.getElementById('password').value;
    const btn = e.target.querySelector('button[type="submit"]');

    if (!email || !password) {
        showToast('Please fill in all fields.', 'error');
        return;
    }

    btn.disabled = true;
    btn.textContent = 'Logging in...';

    try {
        await apiLogin(email, password);
        showToast('Login successful!', 'success');
        setTimeout(() => {
            window.location.href = getBasePath() + 'index.html';
        }, 500);
    } catch (err) {
        showToast(err.message, 'error');
        btn.disabled = false;
        btn.textContent = 'Log In';
    }
}

async function handleRegister(e) {
    e.preventDefault();
    const name = document.getElementById('name').value.trim();
    const email = document.getElementById('email').value.trim();
    const password = document.getElementById('password').value;
    const btn = e.target.querySelector('button[type="submit"]');

    if (!name || !email || !password) {
        showToast('Please fill in all fields.', 'error');
        return;
    }

    if (password.length < 6) {
        showToast('Password must be at least 6 characters.', 'error');
        return;
    }

    btn.disabled = true;
    btn.textContent = 'Creating account...';

    try {
        await apiRegister(name, email, password);
        showToast('Account created!', 'success');
        setTimeout(() => {
            window.location.href = getBasePath() + 'index.html';
        }, 500);
    } catch (err) {
        showToast(err.message, 'error');
        btn.disabled = false;
        btn.textContent = 'Register';
    }
}
