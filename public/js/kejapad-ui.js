(function () {
    const root = document.documentElement;
    const calm = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    const setTheme = function (theme) {
        root.setAttribute('data-bs-theme', theme);
        document.querySelectorAll('[data-theme-toggle]').forEach(function (button) {
            button.setAttribute('aria-pressed', String(theme === 'dark'));
        });
    };

    setTheme(root.getAttribute('data-bs-theme') || 'light');

    document.querySelectorAll('[data-theme-toggle]').forEach(function (button) {
        button.addEventListener('click', function () {
            const next = root.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
            try {
                localStorage.setItem('kejapad-theme', next);
            } catch (error) {
                root.dataset.themeUnsaved = 'true';
            }
            if (document.startViewTransition && !calm) {
                document.startViewTransition(function () { setTheme(next); });
            } else {
                setTheme(next);
            }
        });
    });

    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');
    const toggle = document.getElementById('sidebarToggle');

    if (sidebar && overlay && toggle) {
        const setSidebar = function (open) {
            sidebar.classList.toggle('open', open);
            overlay.classList.toggle('show', open);
            toggle.setAttribute('aria-expanded', String(open));
        };

        toggle.addEventListener('click', function () {
            setSidebar(!sidebar.classList.contains('open'));
        });
        overlay.addEventListener('click', function () { setSidebar(false); });
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && sidebar.classList.contains('open')) {
                setSidebar(false);
                toggle.focus();
            }
        });

        const current = sidebar.querySelector('.nav-link.active');
        if (current) {
            current.setAttribute('aria-current', 'page');
            const nav = sidebar.querySelector('.sidebar-nav');
            nav.scrollTop = Math.max(0, current.offsetTop - nav.clientHeight / 2);
        }
    }

    const countUp = function (element) {
        const target = Number(element.dataset.count);
        if (calm || !Number.isFinite(target) || target === 0) return;
        const finalText = element.textContent;
        const start = performance.now();
        const tick = function (now) {
            const progress = Math.min((now - start) / 1000, 1);
            if (progress === 1) {
                element.textContent = finalText;
                return;
            }
            element.textContent = Math.round(target * (1 - Math.pow(1 - progress, 4))).toLocaleString('en-KE');
            requestAnimationFrame(tick);
        };
        requestAnimationFrame(tick);
    };

    const watched = document.querySelectorAll('[data-reveal], [data-count]');

    if (!('IntersectionObserver' in window)) {
        watched.forEach(function (element) { element.classList.add('is-in'); });
        return;
    }

    const observer = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
            if (!entry.isIntersecting) return;
            entry.target.classList.add('is-in');
            if (entry.target.dataset.count) countUp(entry.target);
            observer.unobserve(entry.target);
        });
    }, { threshold: 0.15 });

    watched.forEach(function (element) { observer.observe(element); });
})();
