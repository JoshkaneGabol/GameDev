let container = null;

const ensureContainer = () => {
    if (container) {
        return container;
    }

    container = document.createElement('div');
    container.id = 'toast-container';
    container.className = 'fixed top-4 right-4 z-50 flex flex-col gap-2 pointer-events-none';
    document.body.appendChild(container);

    return container;
};

const TONES = {
    info: 'border-sky-400/40 bg-sky-400/10 text-sky-200',
    success: 'border-emerald-400/40 bg-emerald-400/10 text-emerald-200',
    error: 'border-red-400/40 bg-red-400/10 text-red-200',
    warning: 'border-amber-400/40 bg-amber-400/10 text-amber-200',
};

export const showToast = (message, tone = 'info', durationMs = 4000) => {
    const wrap = ensureContainer();

    const toast = document.createElement('div');
    toast.className = `pointer-events-auto rounded-2xl border px-4 py-3 text-sm font-medium shadow-lg shadow-black/30 backdrop-blur transition-all duration-300 ${TONES[tone] || TONES.info}`;
    toast.style.opacity = '0';
    toast.style.transform = 'translateX(100%)';
    toast.textContent = message;
    wrap.appendChild(toast);

    requestAnimationFrame(() => {
        toast.style.opacity = '1';
        toast.style.transform = 'translateX(0)';
    });

    window.setTimeout(() => {
        toast.style.opacity = '0';
        toast.style.transform = 'translateX(100%)';

        window.setTimeout(() => toast.remove(), 350);
    }, durationMs);
};

const REASON_MAP = {
    player_joined: { message: 'Opponent joined the room!', tone: 'success' },
    questions_generated: { message: 'Questions generated!', tone: 'success' },
    player_ready: { message: 'A player toggled ready!', tone: 'info' },
    duel_started: { message: 'The duel has started!', tone: 'warning' },
    answer_submitted: { message: 'An answer was submitted.', tone: 'info' },
    rematch: { message: 'Rematch requested! Returning to room.', tone: 'warning' },
};

export const toastForReason = (reason) => {
    const entry = REASON_MAP[reason];

    if (entry) {
        showToast(entry.message, entry.tone);
    }
};
