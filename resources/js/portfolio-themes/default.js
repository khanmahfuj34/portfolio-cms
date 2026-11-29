const REDUCED_MOTION = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

function initMobileMenu() {
    const toggleBtn = document.querySelector('[data-dt-mobile-toggle]');
    const menu = document.querySelector('[data-dt-mobile-menu]');
    const iconOpen = document.querySelector('[data-dt-mobile-open]');
    const iconClose = document.querySelector('[data-dt-mobile-close]');

    if (!toggleBtn || !menu) {
        return;
    }

    const setOpen = (open) => {
        menu.classList.toggle('hidden', !open);
        toggleBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
        if (iconOpen && iconClose) {
            iconOpen.classList.toggle('hidden', open);
            iconClose.classList.toggle('hidden', !open);
        }
    };

    toggleBtn.addEventListener('click', () => {
        setOpen(menu.classList.contains('hidden'));
    });

    menu.querySelectorAll('a').forEach((link) => {
        link.addEventListener('click', () => setOpen(false));
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !menu.classList.contains('hidden')) {
            setOpen(false);
            toggleBtn.focus();
        }
    });
}

function initScrollProgressAndNav() {
    const bar = document.querySelector('[data-dt-progress]');
    const navLinks = Array.from(document.querySelectorAll('[data-dt-nav-link]'));
    const sections = Array.from(document.querySelectorAll('main section[id]'));

    const update = () => {
        if (bar) {
            const scrollable = document.documentElement.scrollHeight - window.innerHeight;
            const ratio = scrollable > 0 ? Math.min(1, Math.max(0, window.scrollY / scrollable)) : 0;
            bar.style.transform = `scaleX(${ratio.toFixed(4)})`;
        }

        if (navLinks.length && sections.length) {
            const offset = window.scrollY + 140;
            let activeId = sections[0]?.id || '';

            for (const section of sections) {
                if (section.offsetTop <= offset) {
                    activeId = section.id;
                }
            }

            navLinks.forEach((link) => {
                const target = (link.getAttribute('href') || '').replace(/^#/, '');
                link.classList.toggle('is-active', target !== '' && target === activeId);
            });
        }
    };

    window.addEventListener('scroll', update, { passive: true });
    window.addEventListener('resize', update, { passive: true });
    update();
}

function initReveals() {
    const items = Array.from(document.querySelectorAll('.dt-reveal'));
    if (!items.length) {
        return;
    }

    if (REDUCED_MOTION() || !('IntersectionObserver' in window)) {
        items.forEach((el) => el.classList.add('is-visible'));
        return;
    }

    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) {
                    return;
                }
                entry.target.classList.add('is-visible');
                observer.unobserve(entry.target);
            });
        },
        { threshold: 0.1, rootMargin: '0px 0px -4% 0px' }
    );

    items.forEach((el) => observer.observe(el));
}

function boot() {
    initMobileMenu();
    initScrollProgressAndNav();
    initReveals();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot, { once: true });
} else {
    boot();
}
