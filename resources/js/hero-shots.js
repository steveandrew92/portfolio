// Hero marquee rows (as on steventandrean.dev): hover a row to slow it to a stop
// and show a project screenshot that follows the pointer. On touch, tap a row to
// pause it and cycle screenshots; tap again to resume.

const P = '/images/projects/';
const ALL = [
    'blizanac-admin-1.webp',
    'blizanac-store-1.webp',
    'everglow-dgb-1.webp',
    'everglow-rsvp-1.webp',
    'everglow-rsvp-2.webp',
    'everglow-rsvp-3.webp',
    'testimo-guidebook-1.webp',
    'testimo-mahia-1.webp',
    'testimo-mahia-2.webp',
];
const POOLS = {
    software_developer: ALL,
    system_analyst: ALL,
    digital_editor: ['everglow-dgb-1.webp', 'blizanac-admin-1.webp', 'blizanac-store-1.webp', 'testimo-guidebook-1.webp'],
};

export function initHeroShots() {
    const shot = document.querySelector('[data-hover-shot]');
    const rows = Array.from(document.querySelectorAll('.hero .marquee[data-marquee-id]'));
    if (!shot || !rows.length) return;

    const imgs = Array.from(shot.querySelectorAll('.hover-shot__img'));
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const canHover = window.matchMedia('(hover: hover) and (pointer: fine)').matches;
    const pool = (id) => (POOLS[id] || ALL).map((f) => P + f);

    let slot = 0;
    let current = '';
    let token = 0;
    let lastX = 0;
    let lastY = 0;
    const lastByPool = {};
    const preloaded = new Set();

    const preload = (id) =>
        pool(id).forEach((src) => {
            if (preloaded.has(src)) return;
            preloaded.add(src);
            const img = new Image();
            img.decoding = 'async';
            img.src = src;
        });

    const pick = (id) => {
        const list = pool(id);
        let next = list[Math.floor(Math.random() * list.length)];
        for (let i = 0; next === lastByPool[id] && i < 8; i += 1) next = list[Math.floor(Math.random() * list.length)];
        lastByPool[id] = next;
        return next;
    };

    const clamp = (v, min, max) => Math.min(max, Math.max(min, v));
    const place = (x, y) => {
        const r = shot.getBoundingClientRect();
        const w = Math.max(r.width || 240, 140);
        const h = Math.max(r.height || 180, 110);
        shot.style.left = `${clamp(x, 24 + w / 2, window.innerWidth - 24 - w / 2)}px`;
        shot.style.top = `${clamp(y, 24 + h / 2, window.innerHeight - 24 - h / 2)}px`;
    };

    const load = (img, src) =>
        new Promise((resolve) => {
            if (img.getAttribute('src') === src && img.complete) return resolve();
            img.onload = img.onerror = () => resolve();
            img.src = src;
        });

    async function show(id, x, y, force = true) {
        preload(id);
        if (!force && Math.hypot(x - lastX, y - lastY) < 90) {
            place(x, y);
            return;
        }
        lastX = x;
        lastY = y;
        const src = pick(id);
        const t = ++token;
        place(x, y);
        shot.classList.add('is-visible');
        if (src === current) return;
        const incoming = imgs[slot ^ 1];
        const outgoing = imgs[slot];
        await load(incoming, src);
        if (t !== token) return;
        incoming.classList.remove('is-exit');
        incoming.classList.add('is-active');
        outgoing.classList.remove('is-active');
        outgoing.classList.add('is-exit');
        window.setTimeout(() => t === token && outgoing.classList.remove('is-exit'), 300);
        slot ^= 1;
        current = src;
    }

    function hide() {
        token += 1;
        shot.classList.remove('is-visible');
        imgs.forEach((img) => img.classList.remove('is-active', 'is-exit'));
        current = '';
    }

    // Ease the row's own CSS animation down to a stop (or back to full speed).
    function setRate(row, target) {
        if (reduceMotion) return;
        const anim = row.querySelector('.marquee__track')?.getAnimations()[0];
        if (!anim) return;
        cancelAnimationFrame(row._raf);
        const from = anim.playbackRate;
        const start = performance.now();
        if (anim.playState === 'paused' && target > 0) {
            anim.playbackRate = 0;
            anim.play();
        }
        const step = (now) => {
            const k = Math.min(1, (now - start) / 700);
            anim.playbackRate = from + (target - from) * (1 - Math.pow(1 - k, 3));
            if (k < 1) row._raf = requestAnimationFrame(step);
            else if (target === 0) anim.pause();
        };
        row._raf = requestAnimationFrame(step);
    }

    let tapRow = null;
    let cycle = 0;
    const center = () => [window.innerWidth / 2, window.innerHeight * 0.42];
    const stopTap = () => {
        if (tapRow) setRate(tapRow, 1);
        tapRow = null;
        window.clearInterval(cycle);
        hide();
    };

    rows.forEach((row) => {
        const id = row.dataset.marqueeId;
        if (canHover) {
            row.addEventListener('pointerenter', (e) => {
                setRate(row, 0);
                show(id, e.clientX, e.clientY);
            });
            row.addEventListener('pointermove', (e) => {
                if (shot.classList.contains('is-visible')) show(id, e.clientX, e.clientY, false);
            });
            row.addEventListener('pointerleave', () => {
                setRate(row, 1);
                hide();
            });
        } else {
            row.addEventListener('click', () => {
                if (tapRow === row) return stopTap();
                if (tapRow) setRate(tapRow, 1);
                tapRow = row;
                setRate(row, 0);
                show(id, ...center());
                window.clearInterval(cycle);
                cycle = window.setInterval(() => show(id, ...center()), 1000);
            });
        }
    });

    window.addEventListener('scroll', () => tapRow && window.scrollY > window.innerHeight * 0.6 && stopTap(), { passive: true });
}
