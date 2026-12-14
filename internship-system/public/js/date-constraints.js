/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */
(() => {
    const fields = Array.from(document.querySelectorAll('input[data-date-rule]'));
    if (!fields.length) return;

    const serverNow = Number(document.currentScript?.dataset.serverNow);
    const started = performance.now();
    const clock = () => Number.isFinite(serverNow) && serverNow > 0
        ? serverNow + performance.now() - started : Date.now();
    const formatter = new Intl.DateTimeFormat('en-CA', {
        timeZone: 'Asia/Kuala_Lumpur', year: 'numeric', month: '2-digit', day: '2-digit',
        hour: '2-digit', minute: '2-digit', hourCycle: 'h23',
    });
    const localTime = (timestamp) => {
        const parts = Object.fromEntries(formatter.formatToParts(new Date(timestamp)).map(part => [part.type, part.value]));
        return `${parts.year}-${parts.month}-${parts.day}T${parts.hour}:${parts.minute}`;
    };
    const afterMinute = (value) => {
        if (!/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/.test(value)) return '';
        const time = Date.parse(value + ':00Z');
        return Number.isFinite(time) ? new Date(time + 60000).toISOString().slice(0, 16) : '';
    };
    const update = () => {
        const today = localTime(clock()).slice(0, 10);
        const future = localTime(clock() + 60000);
        for (const field of fields) {
            const rule = field.dataset.dateRule;
            let minimum = '';
            if (rule === 'tomorrow' || rule === 'future-date') {
                minimum = new Date(Date.parse(today + 'T00:00:00Z') + 86400000).toISOString().slice(0, 10);
                if (rule === 'future-date' && field.value === field.dataset.datePreserved && field.value < minimum) {
                    minimum = field.value;
                }
            } else if (rule === 'today') {
                minimum = field.value === field.dataset.datePreserved && field.value < today ? field.value : today;
            } else if (rule === 'future' || rule === 'after-time') {
                minimum = future;
            }
            if (field.dataset.dateStart && field.form) {
                const start = Array.from(field.form.elements).find(input => input.name === field.dataset.dateStart);
                if (['after-date', 'after-day'].includes(rule) && /^\d{4}-\d{2}-\d{2}$/.test(start?.value ?? '')) {
                    minimum = rule === 'after-day' ? new Date(Date.parse(start.value + 'T00:00:00Z') + 86400000).toISOString().slice(0, 10) : start.value;
                } else if (rule === 'after-time') {
                    const end = afterMinute(start?.value ?? '');
                    if (end > minimum) minimum = end;
                }
            }
            if (minimum) field.min = minimum;
            else field.removeAttribute('min');
        }
    };
    const forms = new Set(fields.map(field => field.form).filter(Boolean));
    for (const form of forms) {
        for (const event of ['input', 'change', 'focusin']) form.addEventListener(event, update);
        form.addEventListener('submit', (event) => {
            update();
            if (!form.checkValidity()) {
                event.preventDefault();
                form.reportValidity();
            }
        });
    }
    update();
})();
