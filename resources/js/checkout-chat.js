/**
 * Checkout as a chat: asks one question at a time with a typing indicator.
 * Without JavaScript the same form shows every question at once.
 */
const wait = (ms) => new Promise((resolve) => window.setTimeout(resolve, ms));
const reduced = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const rupiah = (n) => 'Rp ' + Number(n).toLocaleString('id-ID');

function botBubble(text) {
    const wrap = document.createElement('div');
    wrap.className = 'bubble bubble--bot';
    const mark = document.createElement('span');
    mark.className = 'brand__mark';
    mark.setAttribute('aria-hidden', 'true');
    mark.textContent = 'SA';
    const p = document.createElement('p');
    p.textContent = text;
    wrap.append(mark, p);
    return wrap;
}

function typingBubble() {
    const wrap = botBubble('');
    const p = wrap.querySelector('p');
    p.setAttribute('aria-label', 'Typing');
    p.innerHTML = '<span class="typing"><span></span><span></span><span></span></span>';
    return wrap;
}

function meBubble(text) {
    const p = document.createElement('p');
    p.className = 'bubble bubble--me';
    p.textContent = text;
    return p;
}

function answerFor(step) {
    const checked = step.querySelector('input[type="radio"]:checked');
    if (checked) {
        return checked.closest('label')?.querySelector('[data-choice-label]')?.textContent.trim() || checked.value;
    }
    const parts = [...step.querySelectorAll('input:not([type="checkbox"]):not([type="radio"]), textarea')]
        .map((el) => el.value.trim())
        .filter(Boolean);
    return parts.length ? parts.join(' · ') : 'Skip';
}

function syncSummary(form) {
    const selected = form.querySelector('input[name="service"]:checked');
    if (!selected) return;
    document.querySelectorAll('[data-summary-name]').forEach((el) => (el.textContent = selected.dataset.name));
    document.querySelectorAll('[data-summary-price]').forEach((el) => (el.textContent = rupiah(selected.dataset.price)));
}

export function initCheckoutChat() {
    const form = document.getElementById('checkout-form');
    if (!form) return;

    const submit = document.querySelector('[data-checkout-submit]');
    const agree = form.querySelector('input[name="agree"]');

    form.addEventListener('change', () => syncSummary(form));
    syncSummary(form);

    const updateSubmit = (ready) => {
        if (submit) submit.disabled = !(ready && agree?.checked);
    };

    if (form.dataset.chat !== 'on') {
        agree?.addEventListener('change', () => updateSubmit(true));
        updateSubmit(true);
        return;
    }

    const steps = [...form.querySelectorAll('.q-step')];
    const log = document.querySelector('[data-chat-log]');
    const fill = document.querySelector('[data-progress-fill]');
    const count = document.querySelector('[data-progress-count]');
    let current = -1;

    form.classList.add('js-chat');
    updateSubmit(false);
    agree?.addEventListener('change', () => updateSubmit(current === steps.length - 1));

    const setProgress = (i) => {
        if (fill) fill.style.width = `${((i + 1) / steps.length) * 100}%`;
        if (count) count.textContent = `Question ${i + 1} of ${steps.length}`;
    };

    const show = async (i) => {
        steps.forEach((s) => s.classList.remove('is-active'));
        current = i;
        setProgress(i);
        const typing = typingBubble();
        log.append(typing);
        await wait(reduced() ? 0 : 650);
        typing.replaceWith(botBubble(steps[i].dataset.question));
        steps[i].classList.add('is-active');
        steps[i].querySelector('input:not([type="hidden"]), textarea')?.focus({ preventScroll: true });
        updateSubmit(i === steps.length - 1);
    };

    steps.forEach((step, i) => {
        step.querySelector('.q-next')?.addEventListener('click', () => {
            const fields = [...step.querySelectorAll('input, textarea, select')];
            for (const field of fields) {
                if (!field.checkValidity()) {
                    field.reportValidity();
                    return;
                }
            }
            log.append(meBubble(answerFor(step)));
            if (i + 1 < steps.length) show(i + 1);
        });
        step.addEventListener('keydown', (event) => {
            if (event.key === 'Enter' && event.target.tagName === 'INPUT' && event.target.type !== 'checkbox') {
                event.preventDefault();
                step.querySelector('.q-next')?.click();
            }
        });
    });

    show(0);
}
