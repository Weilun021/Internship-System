/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */
(() => {
    const validDate = value => {
        if (!/^\d{4}-\d{2}-\d{2}$/.test(value) || value.startsWith('0000')) return false;
        const date = new Date(value + 'T00:00:00Z');
        return !Number.isNaN(date.getTime()) && date.toISOString().slice(0, 10) === value;
    };
    const format = value => {
        const match = /^(\d{4})-(\d{2})-(\d{2})(?:T(\d{2}):(\d{2})(?::\d{2})?)?$/.exec(value ?? '');
        if (!match || !validDate(value.slice(0, 10)) || Number(match[4] ?? 0) > 23 || Number(match[5] ?? 0) > 59) return '';
        return `${match[3]}/${match[2]}/${match[1]}` + (match[4] === undefined ? '' : ` ${match[4]}:${match[5]}`);
    };
    const parse = (value, type = 'date') => {
        const match = /^(\d{1,2})\/(\d{1,2})\/(\d{4})(?:[ T](\d{1,2}):(\d{2}))?$/.exec(value.trim());
        if (!match) return '';
        const date = `${match[3]}-${match[2].padStart(2, '0')}-${match[1].padStart(2, '0')}`;
        if (!validDate(date)) return '';
        if (type === 'date') return match[4] === undefined ? date : '';
        if (match[4] === undefined || Number(match[4]) > 23 || Number(match[5]) > 59) return '';
        return `${date}T${match[4].padStart(2, '0')}:${match[5]}`;
    };
    globalThis.PortalDates = { format, parse };
    if (typeof document === 'undefined') return;

    const enhanced = new WeakSet();
    let sequence = 0;
    const enhance = native => {
        if (enhanced.has(native)) return;
        enhanced.add(native);
        const wrapper = document.createElement('div');
        wrapper.className = 'date-input-control';
        native.before(wrapper);
        const display = document.createElement('input');
        display.type = 'text';
        display.id = `date-display-${++sequence}`;
        display.className = 'date-input-text';
        display.inputMode = 'text';
        display.autocomplete = 'off';
        display.placeholder = native.type === 'date' ? 'DD/MM/YYYY' : 'DD/MM/YYYY HH:mm';
        display.maxLength = native.type === 'date' ? 10 : 16;
        const caption = Array.from(native.labels ?? []).map(label => label.textContent.trim()).join(' ') || 'Date';
        display.setAttribute('aria-label', caption);
        if (native.getAttribute('aria-describedby')) display.setAttribute('aria-describedby', native.getAttribute('aria-describedby'));
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'date-picker-button';
        button.setAttribute('aria-label', `Choose date for ${caption}`);
        button.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 11h18"/></svg>';
        native.classList.add('date-input-native');
        native.setAttribute('aria-hidden', 'true');
        native.tabIndex = -1;
        wrapper.append(native, display, button);
        let writing = false;
        let pickerUnavailable = false;
        const validity = () => {
            let message = '';
            if (display.value && !parse(display.value, native.type)) message = `Use ${display.placeholder}.`;
            else if (native.validity.valueMissing) message = 'Choose a date.';
            else if (native.validity.rangeUnderflow) message = `Choose a date on or after ${format(native.min)}.`;
            else if (native.validity.rangeOverflow) message = `Choose a date on or before ${format(native.max)}.`;
            else if (!native.validity.valid) message = 'Choose a valid date and time.';
            display.setCustomValidity(message);
            if (message) display.setAttribute('aria-invalid', 'true');
            else display.removeAttribute('aria-invalid');
        };
        const state = () => {
            display.disabled = native.disabled;
            display.readOnly = native.readOnly;
            display.required = native.required;
            button.disabled = native.disabled;
            button.hidden = native.readOnly || pickerUnavailable;
            validity();
        };
        const fromNative = () => {
            if (!writing) display.value = format(native.value);
            state();
        };
        for (const type of ['input', 'change']) {
            display.addEventListener(type, () => {
                writing = true;
                native.value = parse(display.value, native.type);
                native.dispatchEvent(new Event(type, { bubbles: true }));
                writing = false;
                if (type === 'change' && native.value) display.value = format(native.value);
                validity();
            });
            native.addEventListener(type, fromNative);
        }
        native.addEventListener('focus', () => display.focus());
        native.addEventListener('invalid', event => {
            event.preventDefault();
            state();
            display.focus();
            display.reportValidity();
        });
        button.addEventListener('click', () => {
            if (typeof native.showPicker === 'function') {
                try { native.showPicker(); return; } catch { /* Typed day-first entry remains available. */ }
            }
            pickerUnavailable = true;
            button.hidden = true;
            display.focus();
        });
        native.form?.addEventListener('reset', () => queueMicrotask(fromNative));
        new MutationObserver(records => {
            if (records.some(record => record.attributeName === 'value')) fromNative();
            else state();
        }).observe(native, { attributes: true, attributeFilter: ['min', 'max', 'required', 'disabled', 'readonly', 'value'] });
        fromNative();
        if (native.getAttribute('aria-invalid') === 'true') display.setAttribute('aria-invalid', 'true');
    };
    const scan = () => document.querySelectorAll('input[type="date"], input[type="datetime-local"]').forEach(enhance);
    scan();
    new MutationObserver(records => {
        if (records.some(record => record.addedNodes.length)) scan();
    }).observe(document.documentElement, { childList: true, subtree: true });
})();
