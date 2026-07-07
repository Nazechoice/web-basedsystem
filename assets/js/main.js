document.addEventListener('DOMContentLoaded', function () {
    document.body.classList.add('animations-ready');
    initializeThemeToggle();
    initializeSidebar();
    initializeMenu();
    initializeRevealAnimations();
    initializeAOS();
    loadPublicFeeds();
});

function initializeThemeToggle() {
    const themeButtons = document.querySelectorAll('[data-theme-toggle]');
    if (!themeButtons.length) {
        applyStoredTheme();
        return;
    }

    const applyTheme = (theme) => {
        const useDark = theme === 'dark';
        document.documentElement.classList.toggle('dark', useDark);
        document.body.classList.toggle('dark', useDark);
        window.localStorage.setItem('portal-theme', useDark ? 'dark' : 'light');

        themeButtons.forEach((button) => {
            const icon = button.querySelector('i');
            if (icon) {
                icon.className = useDark ? 'fa-regular fa-sun' : 'fa-regular fa-moon';
            }
        });
    };

    themeButtons.forEach((button) => {
        button.addEventListener('click', function () {
            const isDark = document.documentElement.classList.contains('dark');
            applyTheme(isDark ? 'light' : 'dark');
        });
    });

    applyStoredTheme(applyTheme);
}

function applyStoredTheme(applyTheme) {
    const storedTheme = window.localStorage.getItem('portal-theme');
    const prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
    const theme = storedTheme || (prefersDark ? 'dark' : 'light');
    const useDark = theme === 'dark';
    document.documentElement.classList.toggle('dark', useDark);
    document.body.classList.toggle('dark', useDark);

    if (typeof applyTheme === 'function') {
        applyTheme(theme);
    }
}

function initializeSidebar() {
    const toggle = document.querySelector('[data-sidebar-toggle]');
    const sidebar = document.querySelector('[data-sidebar]');
    const backdrop = document.querySelector('[data-sidebar-backdrop]');

    if (!toggle || !sidebar) {
        return;
    }

    const openSidebar = function () {
        sidebar.classList.remove('-translate-x-full');
        sidebar.classList.add('translate-x-0');
        if (backdrop) {
            backdrop.classList.remove('hidden');
        }
        toggle.setAttribute('aria-expanded', 'true');
    };

    const closeSidebar = function () {
        sidebar.classList.add('-translate-x-full');
        sidebar.classList.remove('translate-x-0');
        if (backdrop) {
            backdrop.classList.add('hidden');
        }
        toggle.setAttribute('aria-expanded', 'false');
    };

    toggle.addEventListener('click', function () {
        if (sidebar.classList.contains('-translate-x-full')) {
            openSidebar();
        } else {
            closeSidebar();
        }
    });

    if (backdrop) {
        backdrop.addEventListener('click', closeSidebar);
    }

    sidebar.querySelectorAll('a').forEach(function (link) {
        link.addEventListener('click', function () {
            if (window.innerWidth < 1280) {
                closeSidebar();
            }
        });
    });
}

function initializeMenu() {
    const menuToggle = document.querySelector('[data-menu-toggle]');
    const menus = document.querySelectorAll('[data-menu]');

    if (!menuToggle || !menus.length) {
        return;
    }

    menuToggle.addEventListener('click', function () {
        const isExpanded = menuToggle.getAttribute('aria-expanded') === 'true';
        menus.forEach(function (menu) {
            menu.classList.toggle('hidden');
        });
        menuToggle.setAttribute('aria-expanded', isExpanded ? 'false' : 'true');
    });

    menus.forEach(function (menu) {
        menu.querySelectorAll('a').forEach(function (link) {
            link.addEventListener('click', function () {
                if (window.innerWidth < 1024) {
                    menu.classList.add('hidden');
                    menuToggle.setAttribute('aria-expanded', 'false');
                }
            });
        });
    });
}

function initializeRevealAnimations() {
    const revealItems = document.querySelectorAll('[data-reveal]');
    if (!revealItems.length) {
        return;
    }

    if (typeof IntersectionObserver !== 'function') {
        revealItems.forEach(function (item) {
            item.classList.add('is-visible');
        });
        return;
    }

    const observer = new IntersectionObserver(
        function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    observer.unobserve(entry.target);
                }
            });
        },
        { threshold: 0.12 }
    );

    revealItems.forEach(function (item, index) {
        item.style.transitionDelay = `${Math.min(index * 70, 280)}ms`;
        observer.observe(item);
    });
}

function initializeAOS() {
    if (typeof window.AOS === 'undefined') {
        return;
    }

    window.AOS.init({
        duration: 720,
        easing: 'ease-out-cubic',
        once: true,
        offset: 80,
    });
}

function loadPublicFeeds() {
    const feedConfigs = [
        {
            type: 'announcements',
            containerId: 'announcements-list',
            renderer: renderAnnouncements,
        },
        {
            type: 'activities',
            containerId: 'activities-list',
            renderer: renderActivities,
        },
    ];

    feedConfigs.forEach(function (feed) {
        const container = document.getElementById(feed.containerId);
        if (!container) {
            return;
        }

        container.classList.add('portal-skeleton');

        fetch(`../api/public_feed.php?type=${encodeURIComponent(feed.type)}`)
            .then(function (response) {
                if (!response.ok) {
                    throw new Error(`Unable to load ${feed.type}`);
                }

                return response.json();
            })
            .then(function (payload) {
                const items = Array.isArray(payload.items) ? payload.items : [];
                container.innerHTML = items.length > 0
                    ? items.map(feed.renderer).join('')
                    : renderEmptyState(feed.type);
                container.classList.remove('portal-skeleton');
                revealInjectedItems(container);
            })
            .catch(function () {
                container.innerHTML = renderErrorState(feed.type);
                container.classList.remove('portal-skeleton');
                revealInjectedItems(container);
            });
    });
}

function revealInjectedItems(container) {
    container.querySelectorAll('[data-reveal]').forEach(function (item) {
        item.classList.add('is-visible');
    });
}

function renderAnnouncements(item) {
    return `
        <article class="portal-card p-6" data-reveal>
            <p class="text-xs font-semibold uppercase tracking-[0.24em] text-emerald-700">Announcement</p>
            <h3 class="mt-3 text-xl font-bold text-slate-950 dark:text-white">${escapeHtml(item.title)}</h3>
            <p class="mt-3 text-sm leading-7 text-slate-600 dark:text-slate-300">${escapeHtml(item.content || 'No details available yet.')}</p>
            <p class="mt-5 text-xs font-semibold uppercase tracking-[0.24em] text-slate-500">${escapeHtml(item.date || 'Recently added')}</p>
        </article>
    `;
}

function renderActivities(item) {
    const meta = [
        item.status ? `<span class="portal-badge">${escapeHtml(item.status)}</span>` : '',
        item.event_date ? `<span class="portal-badge">${escapeHtml(item.event_date)}</span>` : '',
        item.event_time ? `<span class="portal-badge">${escapeHtml(item.event_time)}</span>` : '',
        item.location ? `<span class="portal-badge">${escapeHtml(item.location)}</span>` : '',
    ].filter(Boolean).join('');

    return `
        <article class="portal-card p-6" data-reveal>
            <p class="text-xs font-semibold uppercase tracking-[0.24em] text-emerald-700">Activity</p>
            <h3 class="mt-3 text-xl font-bold text-slate-950 dark:text-white">${escapeHtml(item.title)}</h3>
            <p class="mt-3 text-sm leading-7 text-slate-600 dark:text-slate-300">${escapeHtml(item.description || 'No details available yet.')}</p>
            <div class="mt-5 flex flex-wrap gap-2">${meta || '<span class="portal-badge">Details coming soon</span>'}</div>
        </article>
    `;
}

function renderEmptyState(type) {
    const label = type === 'announcements' ? 'announcements' : 'activities';
    return `
        <article class="portal-card p-6">
            <h3 class="text-lg font-bold text-slate-950 dark:text-white">No ${label} yet</h3>
            <p class="mt-3 text-sm leading-7 text-slate-600 dark:text-slate-300">New public updates will appear here as soon as they are published.</p>
        </article>
    `;
}

function renderErrorState(type) {
    const label = type === 'announcements' ? 'announcements' : 'activities';
    return `
        <article class="portal-card p-6">
            <h3 class="text-lg font-bold text-slate-950 dark:text-white">Unable to load ${label}</h3>
            <p class="mt-3 text-sm leading-7 text-slate-600 dark:text-slate-300">Please refresh the page in a moment.</p>
        </article>
    `;
}

function escapeHtml(value) {
    return String(value)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}
