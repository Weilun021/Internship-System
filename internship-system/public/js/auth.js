/* Module owner: Edward Long Wai Pin. Module: M1 Accounts and Users. */

document.querySelectorAll('[data-profile-photo]').forEach((photo) => {
    const showInitial = () => {
        photo.hidden = true;
    };

    photo.addEventListener('error', showInitial);
    if (photo.complete && photo.naturalWidth === 0) {
        showInitial();
    }
});

document.querySelectorAll('[data-password-toggle]').forEach((button) => {
    const input = document.getElementById(button.dataset.passwordToggle);
    const showLabel = button.getAttribute('aria-label');

    if (!input) {
        return;
    }

    button.hidden = false;
    button.addEventListener('click', () => {
        const isVisible = input.type === 'password';
        input.type = isVisible ? 'text' : 'password';
        button.setAttribute('aria-pressed', String(isVisible));
        button.setAttribute('aria-label', isVisible ? showLabel.replace('Show ', 'Hide ') : showLabel);
        button.classList.toggle('is-visible', isVisible);
    });
});

document.querySelectorAll('[data-strength-input]').forEach((input) => {
    const feedback = input.closest('[data-password-field]').querySelector('[data-password-strength]');
    const meter = feedback.querySelector('meter');
    const label = feedback.querySelector('p');
    feedback.hidden = false;

    const updateStrength = () => {
        const password = input.value;
        const length = Array.from(password).length;
        const meetsRules = length >= 8
            && /\p{Ll}/u.test(password)
            && /\p{Lu}/u.test(password)
            && /\p{N}/u.test(password)
            && /[\p{P}\p{S}]/u.test(password);
        let score = password ? 1 : 0;
        let description = password ? 'Weak' : 'not entered';

        if (meetsRules) {
            score = length >= 16 ? 4 : (length >= 12 ? 3 : 2);
            description = score >= 3 ? 'Strong (meets requirements)' : 'Fair (meets requirements)';
        }

        meter.value = score;
        meter.dataset.score = score;
        label.textContent = `Password strength (estimate): ${description}`;
    };

    input.addEventListener('input', updateStrength);
    updateStrength();
});
