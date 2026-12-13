export function initSite() {
    const header = document.querySelector('[data-site-header]');
    if (header) {
        initHeaderScroll(header);
        initActiveLinks(header);

        const toggle = header.querySelector('[data-nav-toggle]');
        const setOpen = (open) => {
            header.classList.toggle('is-menu', open);
            toggle?.setAttribute('aria-expanded', String(open));
        };
        toggle?.addEventListener('click', () => setOpen(!header.classList.contains('is-menu')));
        header.querySelectorAll('.site-nav a').forEach((a) => a.addEventListener('click', () => setOpen(false)));
        document.addEventListener('keydown', (e) => e.key === 'Escape' && setOpen(false));
    }

    initPhotoReveal();
    initFabTuck();

    const items = document.querySelectorAll('[data-reveal]');
    if (!('IntersectionObserver' in window)) {
        items.forEach((el) => el.classList.add('is-in'));
        return;
    }
    const io = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-in');
                    io.unobserve(entry.target);
                }
            });
        },
        { rootMargin: '0px 0px -8% 0px' },
    );
    items.forEach((el) => io.observe(el));
}

// Inline portrait in the contact headline: opens when it scrolls in, then drifts slightly.
function initPhotoReveal() {
    const frames = document.querySelectorAll('[data-photo-reveal]');
    if (!frames.length) return;

    if (!('IntersectionObserver' in window)) {
        frames.forEach((el) => el.classList.add('is-in'));
        return;
    }
    const io = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-in');
                    io.unobserve(entry.target);
                }
            });
        },
        { rootMargin: '0px 0px -12% 0px' },
    );
    frames.forEach((el) => io.observe(el));

    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

    const images = [...document.querySelectorAll('[data-parallax]')];
    let ticking = false;
    const update = () => {
        ticking = false;
        const vh = window.innerHeight;
        images.forEach((img) => {
            const box = img.parentElement.getBoundingClientRect();
            if (box.bottom < 0 || box.top > vh) return;
            const progress = (box.top + box.height / 2 - vh / 2) / vh; // -1 … 1
            img.style.setProperty('--py', `${(progress * -12).toFixed(2)}%`);
        });
    };
    window.addEventListener('scroll', () => {
        if (!ticking) {
            ticking = true;
            window.requestAnimationFrame(update);
        }
    }, { passive: true });
    update();
}

// Navbar: opaque once scrolled, hides on the way down, comes back on the way up,
// and switches to a dark bar while it sits over a navy section.
function initHeaderScroll(header) {
    const bar = header.querySelector('.site-header__bar');
    const navy = [...document.querySelectorAll('.on-navy')];
    let lastY = window.scrollY;
    let ticking = false;
    const update = () => {
        ticking = false;
        const y = window.scrollY;
        const menuOpen = header.classList.contains('is-menu');
        const focused = header.contains(document.activeElement);
        header.classList.toggle('is-scrolled', y > 8);
        if (Math.abs(y - lastY) > 6) {
            header.classList.toggle('is-away', y > lastY && y > 160 && !menuOpen && !focused);
            lastY = y;
        }
        const mid = bar ? bar.offsetTop + bar.offsetHeight / 2 : 40; // ignores the hide transform
        header.classList.toggle('is-dark', navy.some((el) => {
            const box = el.getBoundingClientRect();
            return box.top <= mid && box.bottom >= mid;
        }));
    };
    window.addEventListener('scroll', () => {
        if (!ticking) {
            ticking = true;
            window.requestAnimationFrame(update);
        }
    }, { passive: true });
    header.addEventListener('focusin', () => header.classList.remove('is-away'));
    update();
}

// Marks the nav link of the home section currently on screen.
function initActiveLinks(header) {
    if (!('IntersectionObserver' in window)) return;
    const links = [...header.querySelectorAll('.site-nav a[href*="#"]')];
    const byId = new Map();
    links.forEach((a) => {
        const id = a.getAttribute('href').split('#')[1];
        const target = id && document.getElementById(id);
        if (target) byId.set(target, a);
    });
    if (!byId.size) return;
    const io = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                const link = byId.get(entry.target);
                if (entry.isIntersecting) {
                    links.forEach((a) => {
                        a.classList.remove('is-active');
                        a.removeAttribute('aria-current');
                    });
                    link.classList.add('is-active');
                    link.setAttribute('aria-current', 'true');
                } else if (link.classList.contains('is-active')) {
                    link.classList.remove('is-active');
                    link.removeAttribute('aria-current');
                }
            });
        },
        { rootMargin: '-45% 0px -50% 0px' },
    );
    byId.forEach((_, el) => io.observe(el));
}

// The chat button steps aside near the footer (so it never covers the links there)
// and, on small screens, while the visitor scrolls down through the text.
function initFabTuck() {
    const fab = document.querySelector('.ask-fab');
    if (!fab) return;
    const footer = document.querySelector('.site-footer');
    const small = window.matchMedia('(max-width: 720px)');
    let nearFooter = false;
    let lastY = window.scrollY;
    let goingDown = false;
    const apply = () => fab.classList.toggle('is-tucked', nearFooter || (small.matches && goingDown));
    if (footer && 'IntersectionObserver' in window) {
        new IntersectionObserver((entries) => {
            nearFooter = entries[0].isIntersecting;
            apply();
        }, { rootMargin: '0px 0px -40px 0px' }).observe(footer);
    }
    let ticking = false;
    window.addEventListener('scroll', () => {
        if (ticking) return;
        ticking = true;
        window.requestAnimationFrame(() => {
            ticking = false;
            const y = window.scrollY;
            if (Math.abs(y - lastY) > 8) {
                goingDown = y > lastY && y > 120;
                lastY = y;
                apply();
            }
        });
    }, { passive: true });
}
