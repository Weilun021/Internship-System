/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */
document.querySelectorAll('[data-bounded-native], select[name="faculty"], select[name="branch"], select[name="training_session_id"]').forEach((select) => {
    if (select.hasAttribute('data-native-select')) return;
    const container = select.parentElement;
    const label = container.querySelector('label');
    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'bounded-select-trigger';
    button.id = `${select.id}-trigger`;
    button.setAttribute('role', 'combobox');
    button.setAttribute('aria-haspopup', 'listbox');
    button.setAttribute('aria-expanded', 'false');
    const list = document.createElement('ul');
    list.id = `${select.id}-options`;
    list.className = 'bounded-select-options';
    list.setAttribute('role', 'listbox');
    list.setAttribute('aria-label', label.textContent.trim());
    list.hidden = true;
    button.setAttribute('aria-controls', list.id);
    if (select.required) button.setAttribute('aria-required', 'true');
    if (select.hasAttribute('aria-invalid')) button.setAttribute('aria-invalid', 'true');
    let active = select.selectedIndex;
    let search = '';
    let searchTimer;
    const options = Array.from(select.options, (option, index) => {
        const item = document.createElement('li');
        item.id = `${list.id}-${index}`;
        item.setAttribute('role', 'option');
        item.textContent = option.textContent;
        item.addEventListener('mousedown', (event) => event.preventDefault());
        item.addEventListener('click', () => choose(index));
        list.append(item);
        return item;
    });
    const highlight = (index) => {
        active = Math.max(0, Math.min(options.length - 1, index));
        options.forEach((item, position) => {
            item.classList.toggle('is-active', position === active);
            item.setAttribute('aria-selected', String(position === select.selectedIndex));
        });
        if (!list.hidden) {
            button.setAttribute('aria-activedescendant', options[active].id);
            options[active].scrollIntoView({ block: 'nearest' });
        }
    };
    const close = () => {
        list.hidden = true;
        button.setAttribute('aria-expanded', 'false');
        button.removeAttribute('aria-activedescendant');
    };
    const open = () => {
        list.hidden = false;
        button.setAttribute('aria-expanded', 'true');
        highlight(select.selectedIndex);
    };
    const sync = () => {
        button.textContent = select.options[select.selectedIndex]?.textContent ?? 'Select';
        highlight(select.selectedIndex);
    };
    const choose = (index) => {
        select.selectedIndex = index;
        select.dispatchEvent(new Event('change', { bubbles: true }));
        sync();
        if (select.validity.valid) button.removeAttribute('aria-invalid');
        close();
        button.focus();
    };
    button.addEventListener('click', () => { if (list.hidden) open(); else close(); });
    button.addEventListener('keydown', (event) => {
        if (event.key === 'Tab') { close(); return; }
        if (event.key === 'Escape') { close(); return; }
        if (['ArrowDown', 'ArrowUp', 'Home', 'End', 'Enter', ' '].includes(event.key)) {
            event.preventDefault();
            if (list.hidden) { open(); return; }
            if (event.key === 'ArrowDown') highlight(active + 1);
            if (event.key === 'ArrowUp') highlight(active - 1);
            if (event.key === 'Home') highlight(0);
            if (event.key === 'End') highlight(options.length - 1);
            if (event.key === 'Enter' || event.key === ' ') choose(active);
        } else if (event.key.length === 1 && !event.ctrlKey && !event.metaKey && !event.altKey) {
            event.preventDefault();
            if (list.hidden) open();
            clearTimeout(searchTimer);
            search += event.key.toLocaleLowerCase();
            const index = options.findIndex((item) => item.textContent.trim().toLocaleLowerCase().startsWith(search));
            if (index >= 0) highlight(index);
            searchTimer = setTimeout(() => { search = ''; }, 700);
        }
    });
    select.addEventListener('invalid', (event) => {
        event.preventDefault();
        button.setAttribute('aria-invalid', 'true');
        button.focus();
        open();
    });
    select.addEventListener('change', sync);
    container.addEventListener('focusout', (event) => { if (!container.contains(event.relatedTarget)) close(); });
    document.addEventListener('click', (event) => { if (!container.contains(event.target)) close(); });
    select.form?.addEventListener('reset', () => { setTimeout(() => { sync(); close(); }, 0); });
    select.classList.add('bounded-select-native');
    select.tabIndex = -1;
    select.setAttribute('aria-hidden', 'true');
    label.htmlFor = button.id;
    container.classList.add('bounded-select');
    container.append(button, list);
    sync();
});
