/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */
(() => {
    document.querySelectorAll('[data-person-name]').forEach(input => {
        input.addEventListener('beforeinput', event => {
            if (event.isComposing || !event.data || !/\p{N}/u.test(event.data)) return;
            if (event.inputType === 'insertText') event.preventDefault();
        });
        const removeNumbers = () => {
            if (!/\p{N}/u.test(input.value)) return;
            const cursor = input.selectionStart;
            const prefix = input.value.slice(0, cursor ?? input.value.length).replace(/\p{N}/gu, '');
            input.value = input.value.replace(/\p{N}/gu, '');
            if (cursor !== null) input.setSelectionRange(prefix.length, prefix.length);
        };
        input.addEventListener('input', event => {
            if (!event?.isComposing) removeNumbers();
        });
        input.addEventListener('compositionend', removeNumbers);
    });

    document.querySelectorAll('input[pattern][title]').forEach(input => {
        input.addEventListener('invalid', () => {
            input.setCustomValidity('');
            if (input.validity.patternMismatch) input.setCustomValidity(input.title);
        });
        input.addEventListener('input', () => input.setCustomValidity(''));
    });
})();
