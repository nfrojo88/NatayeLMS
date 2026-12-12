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
