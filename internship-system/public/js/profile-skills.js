/* Module owner: Edward Long Wai Pin. Module: M1 Accounts and Users. */
document.querySelectorAll('[data-skills-editor]').forEach((editor) => {
    const source = editor.querySelector('[data-skills-value]');
    const skillsRequired = source.required;
    const controls = editor.querySelector('[data-skills-controls]');
    const list = editor.querySelector('[data-skills-list]');
    const entry = editor.querySelector('[data-skill-entry]');
    const error = editor.querySelector('[data-skill-error]');
    let skills = [...new Map(source.value.split(/[,\r\n]+/u)
        .map((value) => value.trim()).filter(Boolean)
        .map((value) => [value.toLocaleLowerCase(), value])).values()];

    const render = () => {
        entry.required = skillsRequired && skills.length === 0;
        list.replaceChildren();
        skills.forEach((skill, index) => {
            const item = document.createElement('li');
            item.className = 'skill-chip';
            const label = document.createElement('span');
            label.textContent = skill;
            const remove = document.createElement('button');
            remove.type = 'button';
            remove.textContent = '×';
            remove.setAttribute('aria-label', `Remove ${skill}`);
            remove.addEventListener('click', () => {
                skills.splice(index, 1);
                source.value = skills.join('\n');
                render();
                entry.focus();
            });
            item.append(label, remove);
            list.append(item);
        });
    };
    const add = () => {
        error.textContent = '';
        const additions = entry.value.split(/[,\r\n]+/u).map((skill) => skill.trim()).filter(Boolean);
        const next = [...skills];
        for (const skill of additions) {
            if (skill.length > 80 || /[\u0000-\u001f\u007f]/u.test(skill)) {
                error.textContent = 'Use at most 80 characters per skill.';
                return false;
            }
            if (!next.some((existing) => existing.toLocaleLowerCase() === skill.toLocaleLowerCase())) next.push(skill);
        }
        if (next.length > 20 || next.join('\n').length > 2000) {
            error.textContent = 'You can add up to 20 skills.';
            return false;
        }
        skills = next;
        source.value = skills.join('\n');
        entry.value = '';
        render();
        return true;
    };
    editor.querySelector('[data-skill-add]').addEventListener('click', () => { add(); entry.focus(); });
    entry.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' || event.key === ',') { event.preventDefault(); add(); }
    });
    editor.closest('form').addEventListener('submit', (event) => {
        if (entry.value.trim() && !add()) { event.preventDefault(); entry.focus(); }
    });
    editor.querySelector('label[for="profile-skills"]').htmlFor = entry.id;
    source.hidden = true;
    source.required = false;
    editor.querySelector('[data-skills-fallback]').hidden = true;
    controls.hidden = false;
    render();
    entry.required = skillsRequired && skills.length === 0;
});

