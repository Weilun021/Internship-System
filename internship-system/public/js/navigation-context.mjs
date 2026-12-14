/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */
export function safePage(value, origin) {
    try {
        const url = new URL(value, origin);
        return url.origin === origin && ['http:', 'https:'].includes(url.protocol)
            ? url.pathname + url.search : null;
    } catch {
        return null;
    }
}

export function rememberPage(previous, current, replace = false) {
    const pages = [...previous];
    if (pages.at(-1) === current) return pages;
    const path = (value) => value.split('?')[0];
    if (replace || (pages.length && path(pages.at(-1)) === path(current))) pages.pop();
    const earlier = pages.lastIndexOf(current);
    if (earlier >= 0) return pages.slice(0, earlier + 1);
    return [...pages, current].slice(-40);
}
