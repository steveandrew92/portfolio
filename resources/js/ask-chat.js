// "Ask me anything" chat on the home page.
// Visitors pick prepared questions; answers type out like a chat assistant.
// The project branch collects a brief, then asks for a name and email and posts it to /consult.

const sleep = (ms) => new Promise((resolve) => window.setTimeout(resolve, ms));
const reduced = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const rupiah = (n) => 'Rp ' + Number(n).toLocaleString('id-ID');

// Each project type: the questions asked for it, in order. Every question records one answer.
const PROJECT_TYPES = {
    'Company profile': [
        { q: 'Pages', say: 'How many pages do you have in mind?', options: ['1–3 pages', '4–7 pages', '8 or more', 'Not sure yet'] },
        { q: 'Content', say: 'Is your content ready? Text, photos, logo.', options: ['Yes, all of it', 'Some of it', 'I need help with it'] },
        { q: 'Current website', say: 'Do you already have a website?', options: ['No, this is the first', 'Yes, it needs a redo', 'Yes, keep it and add to it'] },
    ],
    'Online store': [
        { q: 'Products', say: 'Roughly how many products will you sell?', options: ['Under 20', '20–100', '100–500', 'More than 500'] },
        { q: 'Payments', say: 'How should customers pay?', options: ['Online payment gateway', 'Bank transfer', 'Both', 'Not sure yet'] },
        { q: 'Shipping', say: 'Should shipping costs be calculated at checkout?', options: ['Yes', 'No, I deliver myself', 'Not sure yet'] },
        { q: 'Selling today', say: 'Where do you sell today?', options: ['Chat (WhatsApp, IG)', 'Marketplaces', 'Offline only', 'Not selling yet'] },
    ],
    'Custom web app': [
        { q: 'Manage', say: 'What should the app help you manage?', options: ['Stock & inventory', 'Orders & sales', 'Bookings & schedules', 'Reports & dashboards', 'Something else'] },
        { q: 'Users', say: 'Who will use it?', options: ['Just me', 'My team (2–10)', 'A larger team', 'My customers too'] },
        { q: 'Today', say: 'How do you handle it today?', options: ['Spreadsheets', 'Paper or chat', 'Another app', 'Nothing yet'] },
    ],
    'System analysis': [
        { q: 'Deliverable', say: 'What do you need from the analysis?', options: ['Process maps', 'Database design', 'A full system spec', 'Not sure yet'] },
        { q: 'System', say: 'Is it for a new system or an existing one?', options: ['New system', 'Existing system', 'Both'] },
    ],
    'Fixes & care': [
        { q: 'Problem', say: "What's going on with your site?", options: ['Something is broken', "It's slow", 'Needs updates or changes', 'I want ongoing care'] },
        { q: 'Built with', say: 'What is it built with?', options: ['WordPress', 'Laravel / PHP', 'Something else', "I don't know"] },
        { q: 'Urgency', say: 'How urgent is it?', options: ['The site is down', 'This week', 'This month', 'No rush'] },
    ],
};

const SHARED_QUESTIONS = [
    { q: 'Timeline', say: 'When would you like it live?', options: ['Within 2 weeks', 'Within a month', 'In 2–3 months', 'Flexible'], skipFor: ['Fixes & care'] },
    { q: 'Budget', say: 'And a rough budget?', options: ['Rp 1–3 million', 'Rp 3–7 million', 'Rp 7–15 million', 'Above Rp 15 million', 'Not sure yet'] },
];

const NOT_SURE = {
    say: "No problem. What's the main thing you want to change?",
    options: [
        { label: 'Look professional online', type: 'Company profile' },
        { label: 'Sell online', type: 'Online store' },
        { label: 'Organize how we work', type: 'Custom web app' },
        { label: 'Fix my current site', type: 'Fixes & care' },
    ],
};

export function initAskChat() {
    const panel = document.querySelector('[data-ask]');
    const fab = document.querySelector('[data-ask-open]');
    if (!panel || !fab) return;

    const config = JSON.parse(panel.dataset.config || '{}');
    const log = panel.querySelector('[data-ask-log]');
    const input = panel.querySelector('[data-ask-input]');
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const services = config.services || [];
    const minPrice = services.length ? Math.min(...services.map((s) => s.price)) : 1000000;

    let run = 0; // bumps on restart so pending typing stops
    let started = false;
    let brief = { type: null, answers: [] };

    // ---------- rendering ----------

    const scrollDown = () => {
        log.scrollTop = log.scrollHeight;
    };

    const botBubble = () => {
        const wrap = document.createElement('div');
        wrap.className = 'bubble bubble--bot';
        const mark = document.createElement('span');
        mark.className = 'brand__mark';
        mark.setAttribute('aria-hidden', 'true');
        const p = document.createElement('p');
        wrap.append(mark, p);
        log.append(wrap);
        return p;
    };

    async function say(lines, token) {
        for (const line of [].concat(lines)) {
            if (token !== run) return false;
            const p = botBubble();
            p.innerHTML = '<span class="typing" aria-label="Typing"><span></span><span></span><span></span></span>';
            scrollDown();
            await sleep(reduced() ? 0 : 420 + Math.min(line.length * 6, 500));
            if (token !== run) return false;
            p.textContent = '';
            if (reduced()) {
                p.textContent = line;
            } else {
                const step = line.length > 120 ? 3 : 2;
                for (let i = 0; i < line.length; i += step) {
                    if (token !== run) return false;
                    p.textContent = line.slice(0, i + step);
                    if (i % 12 === 0) scrollDown();
                    await sleep(14);
                }
            }
            scrollDown();
        }
        return true;
    }

    const me = (text) => {
        const b = document.createElement('div');
        b.className = 'bubble bubble--me';
        b.textContent = text;
        log.append(b);
        scrollDown();
    };

    // options: [{ label, run: fn } | { label, href, external }]
    function choices(options) {
        input.innerHTML = '';
        const group = document.createElement('div');
        group.className = 'ask__options';
        group.setAttribute('role', 'group');
        group.setAttribute('aria-label', 'Choose a reply');
        options.forEach((opt, i) => {
            let el;
            if (opt.href) {
                el = document.createElement('a');
                el.href = opt.href;
                if (opt.external) {
                    el.target = '_blank';
                    el.rel = 'noopener';
                }
                el.addEventListener('click', () => {
                    if (opt.href.startsWith('#')) close();
                });
            } else {
                el = document.createElement('button');
                el.type = 'button';
                el.addEventListener('click', () => {
                    input.innerHTML = '';
                    me(opt.label);
                    opt.run();
                });
            }
            el.className = 'ask__opt' + (opt.primary ? ' ask__opt--primary' : '');
            el.textContent = opt.label;
            el.style.animationDelay = `${i * 40}ms`;
            group.append(el);
        });
        input.append(group);
        scrollDown();
    }

    const flow = async (lines, options) => {
        const token = run;
        input.innerHTML = '';
        const ok = await say(lines, token);
        if (ok && token === run) choices(options);
    };

    // ---------- conversation ----------

    const backOptions = () => [
        { label: 'Start a project', run: projectStart, primary: true },
        { label: 'Ask something else', run: menu },
    ];

    function menu() {
        flow('What would you like to know?', mainOptions());
    }

    function mainOptions() {
        return [
            { label: 'I want to start a project', run: projectStart, primary: true },
            { label: 'Show me your work', run: work },
            { label: 'How much does it cost?', run: pricing },
            { label: 'How do you work?', run: process },
            { label: 'Who is Stevent?', run: about },
            { label: 'Talk to Stevent directly', run: human },
        ];
    }

    function greet() {
        flow(["Hi, I'm Stevent's assistant.", 'What brings you here today?'], mainOptions());
    }

    function work() {
        const cases = config.cases || [];
        const lines = ['Here are a few recent projects:'];
        cases.slice(0, 3).forEach((c) => lines.push(`${c.title}: ${c.summary}`));
        if (cases.length > 3) lines.push(`Plus ${cases.length - 3} more in the Cases section.`);
        flow(lines, [
            { label: 'See all cases', href: '#cases' },
            ...backOptions(),
        ]);
    }

    function pricing() {
        const lines = [
            `Every project starts from ${rupiah(minPrice)}. That is the starting fee you pay at checkout.`,
            'The final price follows the scope. You get it in writing before any work starts, and you decide.',
        ];
        flow(lines, [
            { label: 'See services & pricing', href: '#services' },
            ...backOptions(),
        ]);
    }

    function process() {
        const steps = config.steps || [];
        const lines = steps.length
            ? ['It takes four steps:', ...steps.map((s, i) => `${i + 1}. ${s.title}: ${s.text}`)]
            : ['Brief, quote, pay, ship. You always see the scope and price before paying.'];
        flow(lines, backOptions());
    }

    function about() {
        flow(
            [
                'Stevent is a software developer, digital editor and system analyst based in Bandung, Indonesia.',
                'He builds websites and web apps that keep businesses moving, from company profiles to inventory systems.',
            ],
            [{ label: 'Show me your work', run: work }, ...backOptions()],
        );
    }

    function human() {
        const p = config.profile || {};
        flow('Sure. You can reach Stevent here:', [
            { label: 'WhatsApp', href: p.whatsapp, external: true, primary: true },
            { label: `Email ${p.email}`, href: `mailto:${p.email}` },
            { label: 'Ask something else', run: menu },
        ]);
    }

    // ---------- project brief ----------

    function projectStart() {
        brief = { type: null, answers: [] };
        const types = Object.keys(PROJECT_TYPES);
        flow(["Great, let's scope it together. It takes about a minute.", 'What are we building?'], [
            ...types.map((t) => ({ label: t, run: () => pickType(t) })),
            { label: 'Not sure yet', run: notSure },
        ]);
    }

    function notSure() {
        flow(
            NOT_SURE.say,
            NOT_SURE.options.map((o) => ({
                label: o.label,
                run: () => {
                    brief.answers.push({ q: 'Goal', a: o.label });
                    pickType(o.type, `Then a ${o.type.toLowerCase()} is a good place to start.`);
                },
            })),
        );
    }

    function pickType(type, intro) {
        brief.type = type;
        brief.answers.push({ q: 'Project', a: type });
        const questions = [
            ...PROJECT_TYPES[type],
            ...SHARED_QUESTIONS.filter((s) => !(s.skipFor || []).includes(type)),
        ];
        ask(questions, 0, intro);
    }

    function ask(questions, index, intro) {
        if (index >= questions.length) {
            details();
            return;
        }
        const item = questions[index];
        const lines = intro ? [intro, item.say] : [item.say];
        flow(
            lines,
            item.options.map((label) => ({
                label,
                run: () => {
                    brief.answers.push({ q: item.q, a: label });
                    ask(questions, index + 1);
                },
            })),
        );
    }

    async function details() {
        const token = run;
        input.innerHTML = '';
        const summary = brief.answers.map((a) => `${a.q}: ${a.a}`).join(' · ');
        const ok = await say(['Thanks! Here is your brief so far:', summary, 'Where should Stevent send your quote?'], token);
        if (!ok || token !== run) return;
        input.append(briefForm());
        input.querySelector('input')?.focus({ preventScroll: true });
        scrollDown();
    }

    function briefForm() {
        const form = document.createElement('form');
        form.className = 'ask__form';
        form.noValidate = true;
        form.innerHTML = `
            <label class="ask__field"><span>Your name</span><input name="name" type="text" autocomplete="name" maxlength="80" required></label>
            <label class="ask__field"><span>Email</span><input name="email" type="email" autocomplete="email" maxlength="120" required></label>
            <label class="ask__field"><span>Anything else? (optional)</span><textarea name="notes" rows="2" maxlength="1000"></textarea></label>
            <label class="ask__hp" aria-hidden="true">Website<input name="website" type="text" tabindex="-1" autocomplete="off"></label>
            <p class="ask__error" role="alert" hidden></p>
            <button type="submit" class="pill ask__send">Send brief →</button>
        `;
        form.addEventListener('submit', (e) => {
            e.preventDefault();
            submitBrief(form);
        });
        return form;
    }

    async function submitBrief(form) {
        const error = form.querySelector('.ask__error');
        const button = form.querySelector('button[type="submit"]');
        const name = form.elements.name.value.trim();
        const email = form.elements.email.value.trim();
        const showError = (msg) => {
            error.textContent = msg;
            error.hidden = false;
        };
        if (!name) return showError('Please tell me your name.');
        if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) return showError('That email does not look right.');

        error.hidden = true;
        button.disabled = true;
        button.textContent = 'Sending…';
        const payload = {
            name,
            email,
            notes: form.elements.notes.value.trim(),
            website: form.elements.website.value || undefined,
            answers: brief.answers,
        };
        try {
            const res = await fetch(config.endpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrf,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify(payload),
            });
            if (res.status === 422) {
                const body = await res.json().catch(() => ({}));
                const first = Object.values(body.errors || {})[0];
                throw new Error(Array.isArray(first) ? first[0] : 'Please check your details.');
            }
            if (!res.ok) throw new Error('Something went wrong on my side. Please try again, or message Stevent on WhatsApp.');
        } catch (err) {
            button.disabled = false;
            button.textContent = 'Send brief →';
            showError(err.message || 'Could not send. Please try again.');
            return;
        }

        input.innerHTML = '';
        me(`${name} · ${email}`);
        done(name, email, payload.notes);
    }

    function done(name, email, notes) {
        const first = name.split(' ')[0];
        const service = services.find((s) => s.name === brief.type);
        const lines = brief.answers.map((a) => `${a.q}: ${a.a}`);
        const waText = [`Hi Stevent, I'm ${name} (${email}). I'd like to start a project.`, ...lines, notes ? `Notes: ${notes}` : '']
            .filter(Boolean)
            .join('\n');
        const wa = `${config.profile?.whatsapp || ''}?text=${encodeURIComponent(waText)}`;

        const options = [];
        if (service) {
            options.push({
                label: `Book ${service.name} · from ${rupiah(service.price)}`,
                href: `${config.checkout}?service=${encodeURIComponent(service.slug)}`,
                primary: true,
            });
        }
        options.push({ label: 'Also send on WhatsApp', href: wa, external: true });
        options.push({ label: 'Back to start', run: menu });

        flow(
            [
                `Got it, ${first}. Your brief is with Stevent.`,
                `He will reply to ${email} within one business day with the scope, timeline and price.`,
                'Want to move faster?',
            ],
            options,
        );
    }

    // ---------- open / close ----------

    function open() {
        panel.hidden = false;
        requestAnimationFrame(() => panel.classList.add('is-open'));
        fab.setAttribute('aria-expanded', 'true');
        fab.classList.add('is-hidden');
        document.documentElement.classList.add('ask-open');
        if (!started) {
            started = true;
            greet();
        }
        panel.querySelector('[data-ask-close]').focus({ preventScroll: true });
    }

    function close() {
        panel.classList.remove('is-open');
        fab.setAttribute('aria-expanded', 'false');
        fab.classList.remove('is-hidden');
        document.documentElement.classList.remove('ask-open');
        window.setTimeout(() => {
            if (!panel.classList.contains('is-open')) panel.hidden = true;
        }, 300);
        fab.focus({ preventScroll: true });
    }

    function restart() {
        run += 1;
        log.innerHTML = '';
        input.innerHTML = '';
        brief = { type: null, answers: [] };
        greet();
    }

    fab.addEventListener('click', open);
    document.querySelectorAll('[data-ask-trigger]').forEach((el) =>
        el.addEventListener('click', (e) => {
            e.preventDefault();
            open();
        }),
    );
    panel.querySelector('[data-ask-close]').addEventListener('click', close);
    panel.querySelector('[data-ask-restart]').addEventListener('click', restart);
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && panel.classList.contains('is-open')) close();
    });
}
