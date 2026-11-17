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

