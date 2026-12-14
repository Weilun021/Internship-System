<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */ extract($__component->defaults(['name'], get_defined_vars()), EXTR_SKIP); ?>

<svg
    <?php echo e($attributes->class(['ui-icon'])); ?>
    viewBox="0 0 24 24"
    fill="none"
    stroke="currentColor"
    stroke-width="1.7"
    stroke-linecap="round"
    stroke-linejoin="round"
    aria-hidden="true"
>
    <?php switch ($name):
        case 'bell-filled': ?>
            <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9Z" fill="currentColor" stroke="none" />
            <path d="M10 20a2 2 0 0 0 4 0" />
            <?php break; ?>
        <?php case 'bell': ?>
            <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4" />
            <?php break; ?>
        <?php case 'search': ?>
            <circle cx="10.5" cy="10.5" r="6.5" />
            <path d="m16 16 5 5" />
            <?php break; ?>
        <?php case 'bookmark': ?>
            <path d="M6 3h12v18l-6-4-6 4V3Z" />
            <?php break; ?>
        <?php case 'settings': ?>
            <path d="m9 3-1 3-3 1 1 3-2 2 2 2-1 3 3 1 1 3h6l1-3 3-1-1-3 2-2-2-2 1-3-3-1-1-3H9Z" />
            <circle cx="12" cy="12" r="3" />
            <?php break; ?>
        <?php case 'dashboard': ?>
            <rect x="3" y="3" width="7" height="7" rx="1.5" />
            <rect x="14" y="3" width="7" height="7" rx="1.5" />
            <rect x="3" y="14" width="7" height="7" rx="1.5" />
            <rect x="14" y="14" width="7" height="7" rx="1.5" />
            <?php break; ?>
        <?php case 'students': ?>
            <path d="m2 8 10-5 10 5-10 5L2 8Z" />
            <path d="M6 10v6c4 3 8 3 12 0v-6M22 8v7" />
            <?php break; ?>
        <?php case 'company': ?>
            <rect x="5" y="3" width="14" height="18" rx="2" />
            <path d="M9 7h1m4 0h1M9 11h1m4 0h1M10 21v-5h4v5" />
            <?php break; ?>
        <?php case 'supervisor': ?>
            <circle cx="9" cy="7" r="3" />
            <path d="M3 20v-2a6 6 0 0 1 12 0v2M17 4h4v11h-3M17 8h4" />
            <?php break; ?>
        <?php case 'shield': ?>
            <path d="m12 3 8 3v6c0 5-8 9-8 9s-8-4-8-9V6l8-3Z" />
            <path d="m8 12 3 3 5-6" />
            <?php break; ?>
        <?php case 'briefcase': ?>
            <rect x="3" y="7" width="18" height="14" rx="2" />
            <path d="M8 7V4h8v3M3 12c5 3 13 3 18 0M10 14h4" />
            <?php break; ?>
        <?php case 'document': ?>
            <path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9l-6-6ZM14 3v6h6M8 13h8M8 17h5" />
            <?php break; ?>
        <?php case 'mail': ?>
            <rect x="3" y="5" width="18" height="14" rx="2" />
            <path d="m4 7 8 6 8-6" />
            <?php break; ?>
        <?php case 'book': ?>
            <path d="M12 5C8 2 3 4 3 4v15s5-2 9 1c4-3 9-1 9-1V4s-5-2-9 1ZM12 5v15" />
            <?php break; ?>
        <?php case 'assessment': ?>
            <rect x="5" y="5" width="14" height="16" rx="2" />
            <path d="M9 5V3h6v2M9 10h6m-6 4h6m-6 4h3" />
            <?php break; ?>
        <?php case 'user': ?>
            <circle cx="12" cy="8" r="4" />
            <path d="M4 21v-2a8 8 0 0 1 16 0v2" />
            <?php break; ?>
        <?php case 'download': ?>
            <path d="M12 3v12m-4-4 4 4 4-4M5 16v4h14v-4" />
            <?php break; ?>
        <?php case 'arrow-left': ?>
            <path d="M20 12H4m7-7-7 7 7 7" />
            <?php break; ?>
        <?php case 'arrow': ?>
            <path d="M5 12h14m-5-5 5 5-5 5" />
            <?php break; ?>
        <?php case 'logout': ?>
            <path d="M9 4H4v16h5M9 12h12m-4-4 4 4-4 4" />
            <?php break; ?>
        <?php case 'menu': ?>
            <path d="M4 6h16M4 12h16M4 18h16" />
            <?php break; ?>
        <?php case 'check': ?>
            <path d="m5 12 4 4L19 6" />
            <?php break; ?>
        <?php default: ?>
            <circle cx="12" cy="12" r="8" />
    <?php endswitch; ?>
</svg>
