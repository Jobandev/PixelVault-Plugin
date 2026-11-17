const password = document.querySelector('#password');
const confirmation = document.querySelector('#password_confirmation');

if (password && confirmation) {
    const validatePassword = () => {
        const bytes = new TextEncoder().encode(password.value).length;
        password.setCustomValidity(bytes > 72 ? 'Use a password of up to 72 bytes.' : '');
        confirmation.setCustomValidity(
            confirmation.value && confirmation.value !== password.value ? 'Passwords must match.' : '',
        );
    };

    password.addEventListener('input', validatePassword);
    confirmation.addEventListener('input', validatePassword);
}

const loginForm = document.querySelector('[data-login-form]');

if (loginForm) {
    const toggle = loginForm.querySelector('[data-password-toggle]');
    const submit = loginForm.querySelector('[data-login-submit]');
    const idleLabel = submit.textContent;

    toggle.hidden = false;
    toggle.addEventListener('click', () => {
        const show = password.type === 'password';
        password.type = show ? 'text' : 'password';
        toggle.textContent = show ? 'Hide password' : 'Show password';
    });

    loginForm.addEventListener('submit', () => {
        submit.disabled = true;
        submit.textContent = 'Signing in...';
        loginForm.setAttribute('aria-busy', 'true');
    });

    window.addEventListener('pageshow', () => {
        submit.disabled = false;
        submit.textContent = idleLabel;
        loginForm.removeAttribute('aria-busy');
        password.type = 'password';
        toggle.textContent = 'Show password';
    });
}
