/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */
import { safePage, rememberPage } from './navigation-context.mjs';

const storageKey = 'portal-navigation:' + document.body.dataset.navigationUser;
const current = window.location.pathname + window.location.search;
try {
    const saved = JSON.parse(sessionStorage.getItem(storageKey) || '{}');
    const pages = Array.isArray(saved.pages)
        ? saved.pages.map((page) => safePage(page, window.location.origin)).filter(Boolean) : [];
    if (!pages.length) {
        const source = document.referrer && safePage(document.referrer, window.location.origin);
        if (source && source.split('?')[0] !== current.split('?')[0]) pages.push(source);
    }
    const state = { pages: rememberPage(pages, current, saved.pendingForm === pages.at(-1)) };
    const persist = () => sessionStorage.setItem(storageKey, JSON.stringify(state));
    persist();

    document.querySelectorAll('a[href]').forEach((link) => {
        if (!/^Back\b/i.test(link.textContent.trim()) || link.hasAttribute('data-pdf-preview')) return;
        const parent = state.pages.at(-2);
        if (parent) {
            const original = safePage(link.href, window.location.origin);
            if (original?.split('?')[0] !== parent.split('?')[0]) link.textContent = 'Back';
            link.href = parent;
        }
    });
    document.addEventListener('submit', (event) => {
        const form = event.target;
        if ((form.method || 'get').toLowerCase() !== 'post') return;
        const override = form.querySelector('[name="_method"]')?.value?.toUpperCase();
        const saving = form.querySelector('[name="intent"]') || /\/(create|edit)$/.test(window.location.pathname)
            || ['PUT', 'PATCH'].includes(override);
        if (!saving) return;
        state.pendingForm = current;
        persist();
    });
} catch {
    // Explicit native Back links still work when browser storage is unavailable.
}
