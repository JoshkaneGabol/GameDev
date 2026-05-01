import { toastForReason, showToast } from './toast';

const roomView = document.getElementById('room-view');

if (roomView && window.Echo) {
    const roomCode = roomView.dataset.roomCode;
    const presenceBadge = document.getElementById('room-presence-badge');
    let reloadScheduled = false;

    // ── Sound Effects ──────────────────────────────────────────────────
    const soundPaths = {
        join: '/sounds/correct.mp3', // Reuse correct sound for player joining
        leave: '/sounds/incorrect.mp3', // Reuse incorrect sound for player leaving
        questions_ready: '/sounds/question.mp3', // Reuse question sound for questions ready
        duel_start: '/sounds/countdown.mp3', // Reuse countdown sound for duel start
    };
    const sounds = {};
    for (const [key, path] of Object.entries(soundPaths)) {
        const audio = new Audio(path);
        audio.preload = 'auto';
        sounds[key] = audio;
    }

    // Unlock audio on first user interaction
    let audioUnlocked = false;
    const unlockAudio = () => {
        if (audioUnlocked) return;
        audioUnlocked = true;
        Object.values(sounds).forEach((audio) => {
            audio.volume = 0;
            audio.play().then(() => {
                audio.pause();
                audio.currentTime = 0;
                audio.volume = 1;
            }).catch(() => {});
        });
        document.removeEventListener('click', unlockAudio);
        document.removeEventListener('keydown', unlockAudio);
        document.removeEventListener('touchstart', unlockAudio);
    };
    document.addEventListener('click', unlockAudio);
    document.addEventListener('keydown', unlockAudio);
    document.addEventListener('touchstart', unlockAudio);

    const playSound = (name) => {
        if (!window.soundEnabled) return;
        const audio = sounds[name];
        if (!audio) return;
        if (!audio.paused) {
            audio.pause();
            audio.currentTime = 0;
        }
        audio.currentTime = 0;
        audio.play().catch(() => {});
    };

    const setPresenceBadge = (count) => {
        if (!presenceBadge) {
            return;
        }

        if (count > 1) {
            presenceBadge.textContent = `${count} players online`;
            presenceBadge.className = 'rounded-full border border-emerald-400/30 bg-emerald-400/10 px-3 py-1 text-emerald-200';
            return;
        }

        presenceBadge.textContent = 'Waiting for opponent connection';
        presenceBadge.className = 'rounded-full border border-white/10 bg-white/5 px-3 py-1 text-stone-300';
    };

    const reloadPage = () => {
        if (reloadScheduled) {
            return;
        }

        reloadScheduled = true;
        window.setTimeout(() => window.location.reload(), 150);
    };

    window.Echo.join(`room.${roomCode}`)
        .here((members) => {
            setPresenceBadge(members.length);
        })
        .joining((member) => {
            setPresenceBadge(2);
            showToast(`${member.name || 'Opponent'} joined the room!`, 'success');
            playSound('join');
        })
        .leaving((member) => {
            setPresenceBadge(1);
            showToast(`${member.name || 'Opponent'} left the room.`, 'warning');
            playSound('leave');
        })
        .listen('.room.updated', (event) => {
            toastForReason(event.reason);
            if (event.reason === 'questions_generated') {
                playSound('questions_ready');
            } else if (event.reason === 'duel_started') {
                playSound('duel_start');
                // Redirect directly to duel instead of reloading page
                window.setTimeout(() => {
                    window.location.href = `/duel/${roomCode}`;
                }, 800);
                return;
            }
            window.setTimeout(reloadPage, 600);
        })
        .error(() => {
            showToast('Connection lost.', 'error');
            reloadScheduled = false;
        });
}