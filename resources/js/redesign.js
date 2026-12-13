// Home page motion and interactions: the "Under the hood" index, the featured case,
// the contextual cursor and the voucher ticket. Everything here is optional:
// the page reads fine without it, and reduced motion skips the movement.

const reduced = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const wide = window.matchMedia('(min-width: 961px)');
const finePointer = window.matchMedia('(hover: hover) and (pointer: fine)');

export function initRedesign() {
    initHood();
    initFeatured();
    initCountUp();
    initCursor();
    initVoucherTicket();
}

// One row open at a time. On desktop the open row's panel shows in the sticky
// column, and hovering a row opens it; on phones the rows work as an accordion.
function initHood() {
    const list = document.querySelector('[data-hood]');
    if (!list) return;
    const items = [...list.querySelectorAll('.hood-item')];
    const open = (item, toggle = false) => {
        const closing = toggle && item.classList.contains('is-active') && !wide.matches;
        items.forEach((el) => {
            const on = el === item && !closing;
            el.classList.toggle('is-active', on);
            el.querySelector('[data-hood-row]').setAttribute('aria-expanded', String(on));
        });
    };
    items.forEach((item) => {
        const row = item.querySelector('[data-hood-row]');
        row.addEventListener('click', () => {
            open(item, true);
            if (!wide.matches) {
                window.requestAnimationFrame(() => {
                    const top = row.getBoundingClientRect().top;
                    if (top < 80) window.scrollBy({ top: top - 90, behavior: reduced() ? 'auto' : 'smooth' });
                });
            }
        });
        row.addEventListener('mouseenter', () => wide.matches && finePointer.matches && open(item));
        row.addEventListener('focus', () => wide.matches && open(item));
    });
}

// The featured cover starts tilted and flattens as it scrolls into view.
function initFeatured() {
    const stage = document.querySelector('[data-feat]');
    if (!stage || reduced()) return;
    const shot = stage.querySelector('.feat__shot');
    let ticking = false;
    const update = () => {
        ticking = false;
        const box = stage.getBoundingClientRect();
        const vh = window.innerHeight;
        if (box.bottom < 0 || box.top > vh) return;
        const p = Math.min(1, Math.max(0, (vh - box.top) / (vh * 0.85)));
        shot.style.setProperty('--p', p.toFixed(3));
    };
    shot.style.setProperty('--p', '0');
    window.addEventListener('scroll', () => {
        if (!ticking) {
            ticking = true;
            window.requestAnimationFrame(update);
        }
    }, { passive: true });
    update();
}

// Plain whole numbers count up once they come into view ("262", "7,000+").
function initCountUp() {
    const els = [...document.querySelectorAll('[data-count]')].filter((el) => /^\d[\d,.]*\+?$/.test(el.textContent.trim()));
    if (!els.length || reduced() || !('IntersectionObserver' in window)) return;
    const io = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (!entry.isIntersecting) return;
            io.unobserve(entry.target);
            const el = entry.target;
            const text = el.textContent.trim();
            const plus = text.endsWith('+') ? '+' : '';
            const target = parseInt(text.replace(/\D/g, ''), 10);
            const sep = text.includes(',') ? ',' : '';
            const fmt = (n) => (sep ? n.toLocaleString('en-US') : String(n)) + plus;
            const start = performance.now();
            const dur = 1200;
            const step = (now) => {
                const t = Math.min(1, (now - start) / dur);
                el.textContent = fmt(Math.round(target * (1 - (1 - t) ** 3)));
                if (t < 1) window.requestAnimationFrame(step);
                else el.textContent = text;
            };
            window.requestAnimationFrame(step);
        });
    }, { rootMargin: '0px 0px -15% 0px' });
    els.forEach((el) => io.observe(el));
}

// A round "View" chip follows the cursor over case covers.
function initCursor() {
    const targets = document.querySelectorAll('[data-cursor]');
    if (!targets.length || !finePointer.matches) return;
    const chip = document.createElement('span');
    chip.className = 'cursor-chip';
    chip.setAttribute('aria-hidden', 'true');
    document.body.append(chip);
    targets.forEach((el) => {
        el.addEventListener('pointerenter', () => {
            chip.textContent = el.dataset.cursor;
            chip.style.setProperty('--s', '1');
        });
        el.addEventListener('pointerleave', () => chip.style.setProperty('--s', '0'));
        el.addEventListener('pointermove', (e) => {
            chip.style.setProperty('--x', `${e.clientX}px`);
            chip.style.setProperty('--y', `${e.clientY}px`);
        });
    });
}

// Voucher switch: CSS shows the right ticket; this counts the price from the
// old value to the new one, and tilts the ticket toward the cursor.
function initVoucherTicket() {
    const wrap = document.querySelector('[data-vx-ticket]');
    if (!wrap) return;
    const radios = [...document.querySelectorAll('[data-vx-tier]')];
    const numOf = (key) => wrap.querySelector(`.ticket[data-tier="${key}"] [data-vx-num]`);
    let current = radios.find((r) => r.checked)?.value;
    const fmt = (n) => Math.round(n).toLocaleString('id-ID');

    radios.forEach((radio) => radio.addEventListener('change', () => {
        const from = Number(numOf(current)?.dataset.vxNum || 0);
        const el = numOf(radio.value);
        current = radio.value;
        if (!el || reduced()) return;
        const to = Number(el.dataset.vxNum);
        const start = performance.now();
        const step = (now) => {
            const t = Math.min(1, (now - start) / 650);
            el.textContent = fmt(from + (to - from) * (1 - (1 - t) ** 4));
            if (t < 1) window.requestAnimationFrame(step);
            else el.textContent = fmt(to);
        };
        window.requestAnimationFrame(step);
    }));

    if (!finePointer.matches || reduced()) return;
    wrap.addEventListener('pointermove', (e) => {
        const box = wrap.getBoundingClientRect();
        const x = (e.clientX - box.left) / box.width - 0.5;
        const y = (e.clientY - box.top) / box.height - 0.5;
        wrap.querySelectorAll('.ticket').forEach((t) => {
            t.style.setProperty('--tx', `${(x * 8).toFixed(2)}deg`);
            t.style.setProperty('--ty', `${(-y * 8).toFixed(2)}deg`);
            t.style.setProperty('--sheen', `${(100 - (x + 0.5) * 120).toFixed(1)}%`);
        });
    });
    wrap.addEventListener('pointerleave', () => wrap.querySelectorAll('.ticket').forEach((t) => {
        t.style.setProperty('--tx', '0deg');
        t.style.setProperty('--ty', '0deg');
        t.style.setProperty('--sheen', '120%');
    }));
}
