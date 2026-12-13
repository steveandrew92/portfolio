// "Ask me anything" chat on the home page.
// Visitors pick prepared questions; answers type out like a chat assistant.
// The project branch collects a brief, then asks for a name and email and posts it to /consult.

const sleep = (ms) => new Promise((resolve) => window.setTimeout(resolve, ms));
const reduced = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const rupiah = (n) => 'Rp ' + Number(n).toLocaleString('id-ID');

// Each project type: the questions asked for it, in order. Every question records one answer.
// multi: true lets the visitor pick several options; `only` marks an option that clears the others.
const PROJECT_TYPES = {
    'Company profile': [
        { q: 'Main goal', say: 'What should the site do for you first?', options: ['Win trust with clients', 'Bring in leads (forms, WhatsApp)', 'Get found on Google', 'Support a launch or campaign'] },
        { q: 'Sections', say: 'Which parts do you need? Pick all that apply.', multi: true, options: ['Company & services pages', 'Portfolio or projects', 'Blog or news', 'Careers', 'Booking or inquiry form'] },
        { q: 'Languages', say: 'Which languages?', options: ['Indonesian', 'English', 'Both'] },
        { q: 'Updates', say: 'Who updates the site after launch?', options: ['My team, with an admin panel', 'Stevent, on request', 'It rarely changes'] },
    ],
    'Online store': [
        { q: 'Catalogue', say: 'How big is the catalogue, and do products have variants (size, colour)?', options: ['Under 50, no variants', 'Under 50, with variants', '50–500 products', 'More than 500'] },
        { q: 'Stock', say: 'How should stock be tracked?', options: ['A simple count per product', 'Batches or expiry dates', 'Several warehouses or stores', 'Made to order, no stock'] },
        { q: 'Payments', say: 'How will customers pay? Pick all that apply.', multi: true, options: ['Virtual account, e-wallet, QRIS', 'Credit card', 'Manual bank transfer', 'Cash on delivery'] },
        { q: 'Shipping', say: 'How do orders get delivered?', options: ['Courier rates and tracking at checkout', 'Flat shipping fee', 'Our own delivery', 'Digital products, no shipping'] },
        { q: 'Other channels', say: 'Does it need to stay in sync with other places you sell? Pick all that apply.', multi: true, options: ['Shopee, Tokopedia or other marketplaces', 'A physical store or POS', 'Orders by WhatsApp or Instagram', 'No, web store only'], only: 'No, web store only' },
        { q: 'Extras', say: 'Anything beyond a cart and checkout? Pick all that apply.', multi: true, options: ['Vouchers and promos', 'Member accounts and points', 'Reseller or wholesale prices', 'Order updates by WhatsApp or email', 'None of these'], only: 'None of these' },
    ],
    'Custom web app': [
        { q: 'Core job', say: 'What is the core job of the app?', options: ['Run operations (stock, orders)', 'Bookings and scheduling', 'A portal for our customers', 'Dashboards and reports', 'Something else'] },
        { q: 'Roles', say: 'How many kinds of users, each with different access?', options: ['One, everyone sees the same', '2–3 roles (e.g. owner, admin, staff)', '4 or more, or access per branch', 'Plus outside users who sign up'] },
        { q: 'Users', say: 'Roughly how many people will use it?', options: ['Under 10', '10–100', '100–1,000', 'More than 1,000'] },
        { q: 'Integrations', say: 'What should it connect to? Pick all that apply.', multi: true, options: ['Payment gateway', 'WhatsApp or email alerts', 'Accounting or ERP', 'Shipping couriers', 'Devices (scanner, printer, RFID)', 'Nothing yet'], only: 'Nothing yet' },
        { q: 'Where it runs', say: 'Where will people use it?', options: ['Desktop browser', 'Phone browser too', 'Also as a mobile app', 'On tablets or kiosks'] },
        { q: 'Offline', say: 'Does it need to work without internet?', options: ['Yes, fully offline and syncs later', 'Signal is spotty at times', 'No, always online'] },
    ],
    'Mobile app': [
        { q: 'Platforms', say: 'Which platforms?', options: ['iOS and Android', 'Android only', 'iOS only', 'Not sure yet'] },
        { q: 'App for', say: 'Who is the app for?', options: ['Customers (orders, bookings)', 'Staff or field teams', 'Members or event participants', 'A companion to our existing system'] },
        { q: 'Sign-in', say: 'How should people sign in?', options: ['Email and password', 'Google or Apple', 'Phone number with OTP', 'No sign-in'] },
        { q: 'Device features', say: 'Which phone features does it need? Pick all that apply.', multi: true, options: ['Push notifications', 'Works offline', 'Camera or QR scanning', 'Location or maps', 'Bluetooth, NFC or RFID', 'In-app payments', 'None of these'], only: 'None of these' },
        { q: 'Back office', say: 'What runs behind the app?', options: ['Build a new admin panel', 'Connect to our existing system', 'Not sure yet'] },
        { q: 'Store accounts', say: 'Do you have App Store and Google Play developer accounts?', options: ['Yes, both', 'One of them', 'No, need help setting up'] },
    ],
};

// Asked after the type questions. onlyFor limits a question to some project types.
const SHARED_QUESTIONS = [
    { q: 'Existing system', say: 'Is there anything to replace or bring over?', options: ['Starting fresh', 'Data in spreadsheets to import', 'An old site or app to replace', 'A live system to connect to'] },
    { q: 'Design', say: 'Where does the design stand?', options: ['Designs ready (Figma or similar)', 'Brand guide, no screens yet', 'Logo only', 'Need branding too'] },
    { q: 'Content', say: 'Is the content ready? Copy, photos, product data.', options: ['Ready', 'Partly ready', 'Need help writing it'], onlyFor: ['Company profile', 'Online store'] },
    { q: 'Domain & hosting', say: 'Domain and hosting?', options: ['Have both', 'Domain only', 'Need both', 'Not sure'] },
    { q: 'Deadline', say: 'Is there a date it must be live by?', options: ['Yes, a fixed date (launch, event)', 'Within a month', 'In 1–3 months', 'Flexible'] },
    { q: 'Budget', say: 'And a budget range?', options: ['Under Rp 5 million', 'Rp 5–15 million', 'Rp 15–50 million', 'Above Rp 50 million', 'Not sure yet'] },
];

const NOT_SURE = {
    say: "No problem. What's the main thing you want to change?",
    options: [
        { label: 'Look professional online', type: 'Company profile' },
        { label: 'Sell online', type: 'Online store' },
        { label: 'Organize how we work', type: 'Custom web app' },
        { label: 'Reach customers on their phones', type: 'Mobile app' },
    ],
};

const svg = (d) => `<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">${d}</svg>`;
const ICONS = {
    spark: svg('<path d="M12 3v4M12 17v4M3 12h4M17 12h4M6 6l2.5 2.5M15.5 15.5 18 18M6 18l2.5-2.5M15.5 8.5 18 6"/>'),
    grid: svg('<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>'),
    tag: svg('<path d="M20.6 13.4 13.4 20.6a2 2 0 0 1-2.8 0L3 13V3h10l7.6 7.6a2 2 0 0 1 0 2.8Z"/><circle cx="7.5" cy="7.5" r="1.5"/>'),
    steps: svg('<path d="M4 6h10M4 12h16M4 18h7"/><circle cx="18" cy="6" r="2"/><circle cx="15" cy="18" r="2"/>'),
    user: svg('<circle cx="12" cy="8" r="4"/><path d="M4 21c1.5-4 4.5-6 8-6s6.5 2 8 6"/>'),
    chat: svg('<path d="M21 12a8 8 0 0 1-11.6 7.1L4 20l1-4.6A8 8 0 1 1 21 12Z"/>'),
};

export function initAskChat() {
    const panel = document.querySelector('[data-ask]');
    const fab = document.querySelector('[data-ask-open]');
    const inline = panel?.hasAttribute('data-ask-inline');
    if (!panel || (!fab && !inline)) return;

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
        const prev = log.lastElementChild;
        wrap.className = 'bubble bubble--bot' + (prev && prev.classList.contains('bubble--bot') ? ' is-cont' : '');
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
    function choices(options, layout = options.length > 4 ? 'list' : 'chips') {
        input.innerHTML = '';
        const group = document.createElement('div');
        group.className = `ask__options ask__options--${layout}`;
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
                    if (!inline && opt.href.startsWith('/#') && location.pathname === '/') close();
                });
            } else {
                el = document.createElement('button');
                el.type = 'button';
                el.addEventListener('click', () => {
                    input.innerHTML = '';
                    log.querySelector('.ask__hello')?.classList.add('is-small');
                    me(opt.label);
                    opt.run();
                });
            }
            el.className = 'ask__opt' + (opt.primary ? ' ask__opt--primary' : '');
            if (opt.icon) {
                const ic = document.createElement('span');
                ic.className = 'ask__opt-icon';
                ic.setAttribute('aria-hidden', 'true');
                ic.innerHTML = ICONS[opt.icon] || '';
                el.append(ic);
            }
            const txt = document.createElement('span');
            txt.className = 'ask__opt-text';
            txt.textContent = opt.label;
            if (opt.hint) {
                const h = document.createElement('small');
                h.textContent = opt.hint;
                txt.append(h);
            }
            el.append(txt);
            const arrow = document.createElement('span');
            arrow.className = 'ask__opt-arrow';
            arrow.setAttribute('aria-hidden', 'true');
            arrow.textContent = opt.external ? '↗' : '→';
            el.append(arrow);
            el.style.animationDelay = `${i * 40}ms`;
            group.append(el);
        });
        input.append(group);
        scrollDown();
    }

    const flow = async (lines, options, layout) => {
        const token = run;
        input.innerHTML = '';
        const ok = await say(lines, token);
        if (ok && token === run) choices(options, layout);
    };

    // Brief progress shown in the header while scoping a project.
    const bar = panel.querySelector('[data-ask-progress]');
    // total is unknown (null) until the project type is picked, so the first
    // question shows "Step 1" instead of a made-up count.
    function progress(step, total) {
        if (!bar) return;
        if (total === 0) {
            bar.hidden = true;
            return;
        }
        bar.hidden = false;
        const label = bar.querySelector('small');
        if (total == null) {
            bar.querySelector('span').style.width = '6%';
            label.textContent = `Step ${step + 1}`;
            return;
        }
        bar.querySelector('span').style.width = `${Math.round((step / total) * 100)}%`;
        label.textContent = step >= total ? 'Brief sent' : step + 1 >= total ? 'Last step' : `Step ${step + 1} of ${total}`;
    }

    function hello() {
        const box = document.createElement('div');
        box.className = 'ask__hello';
        box.innerHTML = `<span class="ask__hello-mark" aria-hidden="true"></span>
            <p class="ask__hello-eyebrow">Stevent's assistant</p>
            <p class="ask__hello-title">Hi there. What can I help you with?</p>
            <p class="ask__hello-text">Pick a question below. Most answers take a few seconds, a project brief about two minutes.</p>`;
        log.append(box);
    }

    function card(className, html) {
        const el = document.createElement('div');
        el.className = className;
        el.innerHTML = html;
        log.append(el);
        scrollDown();
        return el;
    }
    const esc = (t) => String(t).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);

    // ---------- conversation ----------

    const backOptions = () => [
        { label: 'Start a project', run: projectStart, primary: true },
        { label: 'Ask something else', run: menu },
    ];

    function menu() {
        progress(0, 0);
        flow('What would you like to know?', mainOptions(), 'cards');
    }

    function mainOptions() {
        return [
            { label: 'Start a project', hint: 'Scope it in two minutes', icon: 'spark', run: projectStart, primary: true },
            { label: 'Show me your work', hint: 'Recent cases', icon: 'grid', run: work },
            { label: 'What does it cost?', hint: 'Prices & payment', icon: 'tag', run: pricing },
            { label: 'How do you work?', hint: 'Four simple steps', icon: 'steps', run: process },
            { label: 'Who is Stevent?', hint: 'A quick intro', icon: 'user', run: about },
            { label: 'Talk to Stevent', hint: 'WhatsApp or email', icon: 'chat', run: human },
        ];
    }

    function greet() {
        if (inline) {
            startInline();
            return;
        }
        hello();
        choices(mainOptions(), 'cards');
    }

    // On the Start page the chat opens straight into the project brief.
    function startInline() {
        const picked = services.find((sv) => sv.slug === config.service);
        if (picked && PROJECT_TYPES[picked.name]) {
            brief = { type: null, answers: [] };
            me(picked.name);
            pickType(picked.name, `Great, let's scope your ${picked.name.toLowerCase()}. It takes about two minutes.`);
            return;
        }
        projectStart();
    }

    async function work() {
        const cases = config.cases || [];
        const token = run;
        input.innerHTML = '';
        const ok = await say('Here are a few recent projects:', token);
        if (!ok || token !== run) return;
        card('ask__cases', cases.slice(0, 3).map((c) => `<div class="ask__case"><p class="ask__case-role">${esc(c.role)}</p><p class="ask__case-title">${esc(c.title)}</p><p>${esc(c.summary)}</p></div>`).join(''));
        const lines = cases.length > 3 ? [`Plus ${cases.length - 3} more in the Cases section.`] : ['Want to build something like this?'];
        flow(lines, [
            { label: 'See all cases', href: '/#cases' },
            ...backOptions(),
        ]);
    }

    function pricing() {
        const lines = [
            `Projects start from around ${rupiah(minPrice)}. The final price follows the scope.`,
            'You get the scope, timeline and price in writing first. Nothing is paid until you agree.',
        ];
        flow(lines, [
            { label: 'Get a quote', href: '/start' },
            ...backOptions(),
        ]);
    }

    async function process() {
        const steps = config.steps || [];
        const token = run;
        input.innerHTML = '';
        const ok = await say(`It takes ${steps.length || 4} steps. You always see scope and price before you pay.`, token);
        if (!ok || token !== run) return;
        if (steps.length) card('ask__steps', steps.map((st, i) => `<div class="ask__step"><span>${String(i + 1).padStart(2, '0')}</span><div><p class="ask__step-title">${esc(st.title)}</p><p>${esc(st.text)}</p></div></div>`).join(''));
        flow([], backOptions());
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
        progress(0, null);
        const types = Object.keys(PROJECT_TYPES);
        flow(["Great, let's scope it together. It takes about two minutes.", 'What are we building?'], [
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
            ...SHARED_QUESTIONS.filter((s) => !s.onlyFor || s.onlyFor.includes(type)),
        ];
        ask(questions, 0, intro);
    }

    function ask(questions, index, intro) {
        progress(index + 1, questions.length + 2);
        if (index >= questions.length) {
            details();
            return;
        }
        const item = questions[index];
        const lines = intro ? [intro, item.say] : [item.say];
        const next = (answer) => {
            brief.answers.push({ q: item.q, a: answer.slice(0, 200) });
            ask(questions, index + 1);
        };
        if (item.multi) {
            multiFlow(lines, item, next);
            return;
        }
        flow(
            lines,
            item.options.map((label) => ({
                label,
                run: () => next(label),
            })),
        );
    }

    // Pick-all-that-apply: options toggle, then Continue records them as one answer.
    async function multiFlow(lines, item, next) {
        const token = run;
        input.innerHTML = '';
        const ok = await say(lines, token);
        if (!ok || token !== run) return;
        const picked = new Set();
        const group = document.createElement('div');
        group.className = 'ask__options ask__options--chips ask__options--multi';
        group.setAttribute('role', 'group');
        group.setAttribute('aria-label', 'Pick all that apply');
        const go = document.createElement('button');
        go.type = 'button';
        go.className = 'ask__opt ask__opt--primary ask__opt--go';
        go.textContent = 'Continue →';
        go.disabled = true;
        const buttons = item.options.map((label, i) => {
            const el = document.createElement('button');
            el.type = 'button';
            el.className = 'ask__opt ask__opt--toggle';
            el.setAttribute('aria-pressed', 'false');
            el.textContent = label;
            el.style.animationDelay = `${i * 40}ms`;
            el.addEventListener('click', () => {
                if (picked.has(label)) picked.delete(label);
                else {
                    if (label === item.only) picked.clear();
                    else picked.delete(item.only);
                    picked.add(label);
                }
                buttons.forEach((b) => b.setAttribute('aria-pressed', String(picked.has(b.textContent))));
                go.disabled = picked.size === 0;
            });
            group.append(el);
            return el;
        });
        go.addEventListener('click', () => {
            if (!picked.size) return;
            const answer = item.options.filter((o) => picked.has(o)).join(', ');
            input.innerHTML = '';
            me(answer);
            next(answer);
        });
        input.append(group, go);
        scrollDown();
    }

    async function details() {
        const token = run;
        input.innerHTML = '';
        const ok1 = await say('Nice. Here is your brief:', token);
        if (!ok1 || token !== run) return;
        card('ask__brief', `<p class="ask__brief-head">Project brief</p><dl>${brief.answers.map((a) => `<div><dt>${esc(a.q)}</dt><dd>${esc(a.a)}</dd></div>`).join('')}</dl>`);
        const ok = await say('Where should Stevent send your quote?', token);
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
        options.push({ label: 'Also send it on WhatsApp', hint: 'Faster reply', href: wa, external: true, primary: true });
        options.push({ label: 'Back to start', run: menu });

        progress(1, 1);
        card('ask__done', `<span class="ask__done-icon" aria-hidden="true">✓</span><div><p class="ask__done-title">Brief sent, ${esc(first)}.</p><p>Stevent will reply to <strong>${esc(email)}</strong> within one business day with the scope, timeline and price.</p></div>`);
        flow('Want to move faster?', options, 'list');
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
        progress(0, 0);
        greet();
    }

    if (inline) {
        panel.querySelector('[data-ask-restart]').addEventListener('click', restart);
        started = true;
        greet();
        return;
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
