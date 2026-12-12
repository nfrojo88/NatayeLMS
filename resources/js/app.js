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

// The menu button on small screens.
document.querySelectorAll('[data-menu-toggle]').forEach((button) => {
    const menu = document.getElementById(button.dataset.menuToggle);
    button.addEventListener('click', () => {
        menu.classList.toggle('hidden');
        button.setAttribute('aria-expanded', String(!menu.classList.contains('hidden')));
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
