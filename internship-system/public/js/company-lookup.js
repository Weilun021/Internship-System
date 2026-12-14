/* Module owner: Leow Wei Lun. Module: M3 Applications and Placements. */
document.querySelectorAll('[data-company-lookup]').forEach((container) => {
    const input = container.querySelector('[data-company-name]');
    const selected = container.querySelector('[data-company-id]');
    const results = container.querySelector('[data-company-results]');
    const status = container.querySelector('[data-company-status]');
    const address = container.closest('form').querySelector('[name="address"]');
    let timer;
    let controller;

    function close() {
        results.hidden = true;
        input.setAttribute('aria-expanded', 'false');
    }

    input.addEventListener('input', () => {
        selected.value = '';
        clearTimeout(timer);
        controller?.abort();
        close();
        const query = input.value.trim();
        if (query.length < 2) return;
        timer = setTimeout(async () => {
            controller = new AbortController();
            try {
                const url = new URL(container.dataset.lookupUrl, location.origin);
                url.searchParams.set('q', query);
                const response = await fetch(url, { signal: controller.signal, headers: { Accept: 'application/json' } });
                if (!response.ok) throw new Error('lookup');
                const data = await response.json();
                if (input.value.trim() !== query) return;
                results.replaceChildren();
                data.companies.forEach((company) => {
                    const item = document.createElement('li');
                    const button = document.createElement('button');
                    button.type = 'button';
                    button.textContent = company.name;
                    button.addEventListener('click', () => {
                        input.value = company.name;
                        selected.value = company.id;
                        address.value = company.address ?? '';
                        input.dispatchEvent(new Event('change', { bubbles: true }));
                        status.textContent = 'Approved Company selected.';
                        close();
                        input.focus();
                    });
                    item.append(button);
                    results.append(item);
                });
                results.hidden = data.companies.length === 0;
                input.setAttribute('aria-expanded', String(!results.hidden));
                status.textContent = data.companies.length ? 'Choose an approved Company below.' : 'No approved Company found. You can enter external Company details.';
            } catch (error) {
                if (error.name !== 'AbortError') status.textContent = 'Suggestions are unavailable. You can still enter Company details.';
            }
        }, 250);
    });
    input.addEventListener('keydown', (event) => {
        if (event.key === 'ArrowDown' && !results.hidden) {
            event.preventDefault();
            results.querySelector('button')?.focus();
        }
        if (event.key === 'Escape') close();
    });
    container.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') { close(); input.focus(); }
    });
    document.addEventListener('click', (event) => {
        if (!container.contains(event.target)) close();
    });
});
