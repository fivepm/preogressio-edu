import playerjs from 'player.js';

function initBunnyPlayerProgress() {
    const iframe = document.querySelector('[data-bunny-player-iframe]');
    if (!iframe) {
        return;
    }

    const progressUrl = iframe.getAttribute('data-progress-url') || '';
    const lastPosition = Number(iframe.getAttribute('data-last-position') || 0);
    const isCompleted = iframe.getAttribute('data-is-completed') === '1';
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const statusEl = document.querySelector('[data-player-save-status]');
    const percentEl = document.querySelector('[data-player-progress-percent]');
    const barEl = document.querySelector('[data-player-progress-bar]');

    if (!progressUrl) {
        return;
    }

    let latestSeconds = lastPosition;
    let latestDuration = Number(iframe.getAttribute('data-duration-seconds') || 0);
    let lastSavedAt = 0;
    let lastSavedSecond = -1;
    let hasResumed = false;

    async function persistProgress({ ended = false, keepalive = false } = {}) {
        const now = Date.now();
        if (!ended && !keepalive) {
            if (now - lastSavedAt < 10000 && Math.abs(latestSeconds - lastSavedSecond) < 10) {
                return;
            }
        }

        lastSavedAt = now;
        lastSavedSecond = latestSeconds;

        try {
            const response = await fetch(progressUrl, {
                method: 'POST',
                keepalive,
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({
                    current_seconds: Math.max(0, Math.floor(latestSeconds)),
                    duration_seconds: Math.max(0, Math.round(latestDuration)),
                    ended,
                }),
            });

            if (response.ok) {
                const data = await response.json();
                const pct = Number(data?.progress?.percent ?? 0);
                if (percentEl) percentEl.textContent = `${pct}%`;
                if (barEl) barEl.style.width = `${Math.min(100, Math.max(0, pct))}%`;
                if (statusEl) {
                    statusEl.textContent = data?.progress?.completed
                        ? 'Selesai ditonton'
                        : 'Progres tersimpan';
                }
            }
        } catch {
            // Abaikan error jaringan sementara; pengiriman berikutnya akan mencoba ulang.
        }
    }

    const player = new playerjs.Player(iframe);

    player.on('ready', () => {
        if (!hasResumed && lastPosition > 3 && !isCompleted) {
            hasResumed = true;
            try {
                player.setCurrentTime(lastPosition);
            } catch {
                // Abaikan jika browser memblokir seek awal
            }
        }

        player.on('timeupdate', (data) => {
            if (data && typeof data.seconds === 'number') {
                latestSeconds = data.seconds;
            }
            if (data && typeof data.duration === 'number' && data.duration > 0) {
                latestDuration = data.duration;
            }
            persistProgress({ ended: false });
        });

        player.on('pause', () => {
            persistProgress({ ended: false, keepalive: true });
        });

        player.on('ended', () => {
            if (latestDuration > 0) {
                latestSeconds = latestDuration;
            }
            persistProgress({ ended: true, keepalive: true });
        });
    });

    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'hidden' && latestSeconds > 0) {
            persistProgress({ ended: false, keepalive: true });
        }
    });
}

document.addEventListener('DOMContentLoaded', initBunnyPlayerProgress);
