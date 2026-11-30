// -> Work filter (main_category) without page reload; active filter is stored in the URL (?filter=audio)
document.addEventListener('DOMContentLoaded', () => {
    const buttons = document.querySelectorAll('[data-filter]');
    // Only filter teasers inside the Work module, not Selected Work
    const teasers = document.querySelectorAll('[data-module="all_projects"] [data-teaser="project"]');
    if (!buttons.length) return;

    const applyFilter = (filter) => {
        buttons.forEach((b) => {
            const active = b.dataset.filter === filter;
            b.classList.toggle('is-active', active);
            b.setAttribute('aria-pressed', String(active));
        });
        teasers.forEach((teaser) => {
            const categories = (teaser.dataset.categories || '').split(' ').filter(Boolean);
            teaser.hidden = !(filter === 'all' || categories.includes(filter));
        });
    };

    // Restore filter from URL on page load
    const initial = new URLSearchParams(location.search).get('filter');
    if (initial && [...buttons].some((b) => b.dataset.filter === initial)) {
        applyFilter(initial);
    }

    buttons.forEach((button) => {
        button.addEventListener('click', () => {
            const filter = button.dataset.filter;
            applyFilter(filter);

            // Write filter into URL without reload, so "back" and the stored origin keep it
            const url = new URL(location.href);
            if (filter === 'all') url.searchParams.delete('filter');
            else url.searchParams.set('filter', filter);
            history.replaceState(history.state, '', url);
        });
    });
});

// -> Merken, von welchem Modul aus ein Projekt geöffnet wurde (Work / Selected Work)
document.addEventListener('click', (event) => {
    const teaser = event.target.closest('[data-teaser="project"]');
    const module = teaser?.closest('[data-module]');
    if (!module?.id) return;
    try {
        sessionStorage.setItem('project-origin', location.pathname + location.search + '#' + module.id);
    } catch (e) {}
});

// -> Back arrow on the project page: go back to exactly where the user came from
document.addEventListener('DOMContentLoaded', () => {
    const back = document.querySelector('[data-back]');
    if (!back) return;

    // Fallback target (e.g. project opened directly via shared link)
    try {
        const origin = sessionStorage.getItem('project-origin');
        if (origin) back.href = origin;
    } catch (e) {}

    back.addEventListener('click', (event) => {
        let sameSite = false;
        try {
            sameSite = !!document.referrer && new URL(document.referrer).origin === location.origin;
        } catch (e) {}

        // Came from this site: use browser history (keeps filter and scroll position)
        if (sameSite && history.length > 1) {
            event.preventDefault();
            history.back();
        }
    });
});

// -> Mobile menu (hamburger): open/close overlay, lock page scroll
document.addEventListener('DOMContentLoaded', () => {
    const toggle = document.querySelector('[data-menu-toggle]');
    const menu = document.getElementById('mobile-menu');
    if (!toggle || !menu) return;

    const root = document.documentElement;

    const setOpen = (open) => {
        root.classList.toggle('menu-open', open);
        toggle.setAttribute('aria-expanded', String(open));
        toggle.setAttribute('aria-label', open ? 'Menü schliessen' : 'Menü öffnen');
    };

    toggle.addEventListener('click', () => {
        setOpen(!root.classList.contains('menu-open'));
    });

    // Close after clicking a link (anchor links like /#work stay on the same page)
    menu.addEventListener('click', (event) => {
        if (event.target.closest('a')) setOpen(false);
    });

    // Close with Escape and return focus to the button
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && root.classList.contains('menu-open')) {
            setOpen(false);
            toggle.focus();
        }
    });

    // Close automatically when resizing to desktop (must match the md breakpoint)
    window.matchMedia('(min-width: 769px)').addEventListener('change', (event) => {
        if (event.matches) setOpen(false);
    });
});