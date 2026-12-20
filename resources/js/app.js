// Saves where a viewer stopped in an uploaded video, so they can continue later.
document.querySelectorAll('video[data-video-progress]').forEach((video) => {
    const url = video.dataset.videoProgress;
    const start = Number(video.dataset.start || 0);
    let lastSent = -1;

    const send = (completed = false, force = false) => {
        const position = Math.floor(video.currentTime);
        if (!completed && (position === lastSent || (!force && Math.abs(position - lastSent) < 5))) return;
        lastSent = position;

        const body = new FormData();
        body.append('_token', video.dataset.csrf);
        body.append('position', position);
        if (Number.isFinite(video.duration)) body.append('duration', Math.round(video.duration));
        if (completed) body.append('completed', '1');

        fetch(url, { method: 'POST', body, headers: { Accept: 'application/json' }, keepalive: true }).catch(() => {});
    };

    video.addEventListener('loadedmetadata', () => {
        if (start > 0 && start < video.duration) video.currentTime = start;
    }, { once: true });

    let timer = null;
    video.addEventListener('play', () => { timer ??= setInterval(() => send(), 15000); });
    video.addEventListener('pause', () => { clearInterval(timer); timer = null; send(false, true); });
    video.addEventListener('ended', () => { clearInterval(timer); timer = null; send(true); });
    document.addEventListener('visibilitychange', () => { if (document.hidden && !video.paused) send(false, true); });
});

// Small page behaviours, set with data attributes instead of inline scripts so
// the Content-Security-Policy can refuse inline JavaScript (Decision #78).

// Ask before a destructive action: on a form (data-confirm) or a submit button.
document.addEventListener('submit', (event) => {
    const form = event.target;
    const button = event.submitter;
    const message = button?.dataset.confirm ?? form.dataset.confirm;
    if (message && !window.confirm(message)) event.preventDefault();
}, true);

// Selects that submit their form when changed (filters).
document.querySelectorAll('select[data-auto-submit]').forEach((select) => {
    select.addEventListener('change', () => select.form?.requestSubmit());
});

// The sidebar on small screens: the menu button opens it over the page; the
// backdrop, the close button and Escape close it.
const setMenu = (id, open) => {
    const menu = document.getElementById(id);
    if (!menu) return;
    menu.classList.toggle('hidden', !open);
    document.getElementById(`${id}-backdrop`)?.classList.toggle('hidden', !open);
    document.querySelectorAll(`[data-menu-toggle="${id}"]`).forEach((b) => b.setAttribute('aria-expanded', String(open)));
    document.body.classList.toggle('overflow-hidden', open && window.innerWidth < 1024);
    if (open) menu.querySelector('a, button')?.focus();
};
document.querySelectorAll('[data-menu-toggle]').forEach((button) => {
    button.addEventListener('click', () => {
        setMenu(button.dataset.menuToggle, document.getElementById(button.dataset.menuToggle)?.classList.contains('hidden'));
    });
});
document.querySelectorAll('[data-menu-close]').forEach((el) => {
    el.addEventListener('click', () => setMenu(el.dataset.menuClose, false));
});
document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') return;
    document.querySelectorAll('[data-menu-toggle][aria-expanded="true"]').forEach((b) => setMenu(b.dataset.menuToggle, false));
});

// Light or dark theme, kept for a year in a plain cookie the server reads.
document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
    button.addEventListener('click', () => {
        const root = document.documentElement;
        const dark = root.dataset.theme !== 'dark';
        if (dark) root.dataset.theme = 'dark'; else delete root.dataset.theme;
        document.cookie = `theme=${dark ? 'dark' : 'light'}; path=/; max-age=31536000; SameSite=Lax`;
    });
});

// "Mark everyone present": check every radio button with that value.
document.querySelectorAll('[data-check-all]').forEach((button) => {
    button.addEventListener('click', () => {
        // Rows marked data-keep-status (an accepted absence note) are left alone.
        document.querySelectorAll(`input[type=radio][value="${button.dataset.checkAll}"]`).forEach((radio) => {
            if (!radio.closest('[data-keep-status]')) radio.checked = true;
        });
    });
});

// Show only the fields for the chosen option (video source).
document.querySelectorAll('[data-source-switch]').forEach((input) => {
    input.addEventListener('change', () => {
        if (input.type === 'radio' && !input.checked) return;
        document.querySelectorAll('[data-source]').forEach((el) => { el.hidden = el.dataset.source !== input.value; });
    });
});

// "Select all": tick every checkbox matching the selector.
document.querySelectorAll('[data-check-boxes]').forEach((button) => {
    button.addEventListener('click', () => {
        document.querySelectorAll(button.dataset.checkBoxes).forEach((box) => { box.checked = true; });
    });
});

// Press "/" to search: focus the top-bar box, or open the search page on phones.
document.addEventListener('keydown', (event) => {
    if (event.key !== '/' || event.ctrlKey || event.metaKey || event.altKey) return;
    const target = event.target;
    if (target instanceof HTMLElement && (target.isContentEditable || target.closest('input, textarea, select'))) return;
    const input = document.querySelector('[data-search-input]');
    const link = document.querySelector('[data-search-link]');
    if (input && input.offsetParent !== null) {
        event.preventDefault();
        input.focus();
        input.select();
    } else if (link) {
        event.preventDefault();
        window.location.href = link.href;
    }
});

// Installable app (Decision #85): the service worker caches only the offline
// page and built files, never school pages.
if ('serviceWorker' in navigator && window.isSecureContext) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch(() => {});
    });
}

// "Install the app" button, shown only when the browser offers installing.
let installPrompt = null;
const installButtons = document.querySelectorAll('[data-install-app]');
window.addEventListener('beforeinstallprompt', (event) => {
    event.preventDefault();
    installPrompt = event;
    installButtons.forEach((button) => { button.hidden = false; });
});
installButtons.forEach((button) => {
    button.addEventListener('click', async () => {
        if (!installPrompt) return;
        installPrompt.prompt();
        await installPrompt.userChoice;
        installPrompt = null;
        installButtons.forEach((b) => { b.hidden = true; });
    });
});
window.addEventListener('appinstalled', () => {
    installButtons.forEach((button) => { button.hidden = true; });
});

// Printable sheets: open the browser's print dialog.
document.querySelectorAll('[data-print]').forEach((button) => {
    button.addEventListener('click', () => window.print());
});

// Timed exams (Nataye Academy mock exams and past papers): count down to the
// deadline and hand the paper in when time is up.
document.querySelectorAll('[data-deadline]').forEach((clock) => {
    const deadline = Date.parse(clock.dataset.deadline);
    const form = document.getElementById(clock.dataset.form);
    let sent = false;
    const tick = () => {
        const left = Math.max(0, Math.floor((deadline - Date.now()) / 1000));
        const h = Math.floor(left / 3600), m = Math.floor((left % 3600) / 60), s = left % 60;
        clock.textContent = `${h > 0 ? `${h}:` : ''}${String(m).padStart(h > 0 ? 2 : 1, '0')}:${String(s).padStart(2, '0')}`;
        clock.classList.toggle('text-red-700', left <= 300);
        if (left === 0 && form && !sent) {
            sent = true;
            form.querySelectorAll('[data-confirm]').forEach((el) => el.removeAttribute('data-confirm'));
            form.removeAttribute('data-confirm');
            form.requestSubmit();
        }
    };
    tick();
    setInterval(tick, 1000);
});

// Online quizzes (Decision #121): answers are saved a moment after each
// change, the question chips show what is answered, and a timed quiz counts
// down and submits itself when the time is up.
document.querySelectorAll('form[data-quiz-form]').forEach((form) => {
    const savedEl = document.querySelector('[data-quiz-saved]');
    const answeredEl = document.querySelector('[data-quiz-answered]');
    const timerEl = document.querySelector('[data-quiz-timer]');
    let pending = null;
    let dirty = false;
    let submitting = false;

    const answered = () => {
        const ids = new Set();
        new FormData(form).forEach((value, key) => {
            const match = key.match(/^answers\[(\d+)\]$/);
            if (match && String(value).trim() !== '') ids.add(match[1]);
        });
        document.querySelectorAll('[data-quiz-chip]').forEach((chip) => {
            const done = ids.has(chip.dataset.quizChip);
            chip.classList.toggle('bg-indigo-600', done);
            chip.classList.toggle('border-indigo-600', done);
            chip.classList.toggle('text-white', done);
            chip.classList.toggle('text-slate-600', !done);
            chip.classList.toggle('border-slate-300', !done);
        });
        if (answeredEl) answeredEl.textContent = ids.size;
    };

    const save = () => {
        if (!dirty || submitting) return;
        dirty = false;
        if (savedEl) savedEl.textContent = form.dataset.savingLabel;
        fetch(form.dataset.saveUrl, { method: 'POST', body: new FormData(form), headers: { Accept: 'application/json' } })
            .then(async (response) => {
                const data = await response.json().catch(() => ({}));
                if (data.expired) { window.location.reload(); return; }
                if (!response.ok) throw new Error('save failed');
                if (savedEl) savedEl.textContent = form.dataset.savedLabel.replace(':time', data.saved_at ?? '');
            })
            .catch(() => { dirty = true; if (savedEl) savedEl.textContent = form.dataset.offlineLabel; });
    };

    const changed = () => {
        dirty = true;
        answered();
        clearTimeout(pending);
        pending = setTimeout(save, 2500);
    };
    form.addEventListener('change', changed);
    form.addEventListener('input', changed);
    form.addEventListener('submit', () => { submitting = true; clearTimeout(pending); });
    setInterval(save, 30000);
    window.addEventListener('online', save);

    if (timerEl) {
        const deadline = Number(timerEl.dataset.quizTimer);
        const skew = Number(timerEl.dataset.now) - Date.now();
        const tick = () => {
            const left = Math.max(0, Math.round((deadline - (Date.now() + skew)) / 1000));
            const h = Math.floor(left / 3600);
            const m = Math.floor((left % 3600) / 60);
            const s = String(left % 60).padStart(2, '0');
            timerEl.textContent = `⏱ ${h > 0 ? `${h}:${String(m).padStart(2, '0')}` : m}:${s}`;
            timerEl.classList.toggle('text-red-700', left <= 60);
            if (left === 300 || left === 60) timerEl.setAttribute('aria-live', 'assertive');
            if (left === 0 && !submitting) {
                submitting = true;
                if (savedEl) savedEl.textContent = form.dataset.timeUpLabel;
                HTMLFormElement.prototype.submit.call(form);
            }
        };
        tick();
        setInterval(tick, 1000);
    }
});
