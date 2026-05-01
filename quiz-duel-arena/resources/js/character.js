document.addEventListener('DOMContentLoaded', () => {
    // ── Sound Effects ──────────────────────────────────────────────────
    const soundPaths = {
        select: '/sounds/correct.mp3', // Reuse correct sound for character selection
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

    const cards = document.querySelectorAll('.character-card');
    cards.forEach(card => {
        card.addEventListener('click', () => {
            // Remove blue from all
            cards.forEach(c => c.classList.remove('ring-2', 'ring-blue-500', 'selected-character'));
            // Add blue to clicked
            card.classList.add('ring-2', 'ring-blue-500', 'selected-character', 'animate-character-select');
            setTimeout(() => {
                card.classList.remove('animate-character-select');
            }, 700);
            // Check the radio input
            const input = card.querySelector('input[type="radio"]');
            if (input) input.checked = true;

            // Play selection sound
            playSound('select');
        });
    });

    // On page load, highlight the checked card
    const checked = document.querySelector('.character-card input[type="radio"]:checked');
    if (checked) {
        checked.closest('.character-card').classList.add('ring-2', 'ring-blue-500', 'selected-character');
    }
});
