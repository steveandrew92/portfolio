export function initSite() {
    const header = document.querySelector('[data-site-header]');
    if (header) {
        const onScroll = () => header.classList.toggle('is-scrolled', window.scrollY > 8);
        onScroll();
        window.addEventListener('scroll', onScroll, { passive: true });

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
