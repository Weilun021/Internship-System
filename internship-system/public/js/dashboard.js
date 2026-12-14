/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */

const navigationToggle = document.querySelector('[data-navigation-toggle]');
const workspaceNavigation = document.getElementById('workspace-navigation');

if (navigationToggle && workspaceNavigation) {
    document.documentElement.classList.add('dashboard-navigation-ready');
    navigationToggle.hidden = false;

    const setNavigationOpen = (isOpen) => {
        workspaceNavigation.classList.toggle('is-open', isOpen);
        navigationToggle.setAttribute('aria-expanded', String(isOpen));
    };

    navigationToggle.addEventListener('click', () => {
        const isOpening = navigationToggle.getAttribute('aria-expanded') !== 'true';
        setNavigationOpen(isOpening);
        if (isOpening) {
            workspaceNavigation.querySelector('a').focus();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && navigationToggle.getAttribute('aria-expanded') === 'true') {
            setNavigationOpen(false);
            navigationToggle.focus();
        }
    });
}

document.querySelectorAll('[data-account-dropdown]').forEach((dropdown) => {
    const toggle = dropdown.querySelector('summary');

    dropdown.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && dropdown.open) {
            dropdown.open = false;
            toggle.focus();
        }
    });

    document.addEventListener('click', (event) => {
        if (dropdown.open && !dropdown.contains(event.target)) {
            dropdown.open = false;
        }
    });

    dropdown.addEventListener('focusout', (event) => {
        if (event.relatedTarget && !dropdown.contains(event.relatedTarget)) {
            dropdown.open = false;
        }
    });
});

document.querySelectorAll('[data-print-report]').forEach((button) => {
    button.addEventListener('click', () => window.print());
});
