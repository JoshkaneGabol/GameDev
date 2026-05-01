// UI logic for menu overlays, pause, sound toggle, etc.

window.closeMenu = function() {
    document.getElementById('main-menu').classList.add('hidden');
};

window.toggleSettings = function() {
    const modal = document.getElementById('settings-modal');
    modal.classList.toggle('hidden');

    // Update checkbox states when opening settings
    const soundCheckbox = document.getElementById('sound-toggle-checkbox');
    const themeCheckbox = document.getElementById('theme-toggle-checkbox');

    if (soundCheckbox) soundCheckbox.checked = window.soundEnabled;
    if (themeCheckbox) themeCheckbox.checked = document.documentElement.classList.contains('dark');
};

window.resumeGame = function() {
    document.getElementById('pause-menu').classList.add('hidden');
};

window.toggleSound = function() {
    const icon = document.getElementById('sound-icon');
    const fabIcon = document.getElementById('sound-icon-fab');
    const checkbox = document.getElementById('sound-toggle-checkbox');

    window.soundEnabled = !window.soundEnabled;

    if (icon) {
        icon.textContent = window.soundEnabled ? 'volume_up' : 'volume_off';
    }

    if (fabIcon) {
        fabIcon.textContent = window.soundEnabled ? '🔊' : '🔇';
    }

    if (checkbox) {
        checkbox.checked = window.soundEnabled;
    }

    // Save to localStorage
    localStorage.setItem('soundEnabled', window.soundEnabled);
};

window.toggleTheme = function() {
    const html = document.documentElement;
    const themeIcon = document.getElementById('theme-icon');
    const checkbox = document.getElementById('theme-toggle-checkbox');

    const isDark = html.classList.contains('dark');

    if (isDark) {
        html.classList.remove('dark');
        if (themeIcon) themeIcon.textContent = 'dark_mode';
        localStorage.setItem('theme', 'light');
    } else {
        html.classList.add('dark');
        if (themeIcon) themeIcon.textContent = 'light_mode';
        localStorage.setItem('theme', 'dark');
    }

    if (checkbox) {
        checkbox.checked = html.classList.contains('dark');
    }
};

// Background music toggle
window.toggleMusic = function() {
    const checkbox = document.getElementById('music-toggle-checkbox');
    window.musicEnabled = !window.musicEnabled;

    if (checkbox) {
        checkbox.checked = window.musicEnabled;
    }

    // Save to localStorage
    localStorage.setItem('musicEnabled', window.musicEnabled);

    // TODO: Implement actual music play/pause logic
    if (window.musicEnabled) {
        console.log('Background music enabled');
        // playBackgroundMusic();
    } else {
        console.log('Background music disabled');
        // stopBackgroundMusic();
    }
};

// Volume slider functionality
window.updateVolume = function(value) {
    window.volumeLevel = parseInt(value);
    const volumeValue = document.getElementById('volume-value');
    if (volumeValue) {
        volumeValue.textContent = value + '%';
    }

    // Save to localStorage
    localStorage.setItem('volumeLevel', window.volumeLevel);

    // TODO: Apply volume to audio elements
    console.log('Volume set to:', value + '%');
};

// Save all settings
window.saveSettings = function() {
    // Get current values from form elements
    const timerDuration = document.getElementById('timer-duration-select').value;
    const difficulty = document.getElementById('difficulty-select').value;
    const gameMode = document.getElementById('game-mode-select').value;

    // Save to localStorage
    localStorage.setItem('timerDuration', timerDuration);
    localStorage.setItem('difficulty', difficulty);
    localStorage.setItem('gameMode', gameMode);

    // Show success feedback
    console.log('Settings saved:', {
        soundEnabled: window.soundEnabled,
        musicEnabled: window.musicEnabled,
        volumeLevel: window.volumeLevel,
        timerDuration: timerDuration,
        difficulty: difficulty,
        gameMode: gameMode,
        theme: document.documentElement.classList.contains('dark') ? 'dark' : 'light'
    });

    // Close modal with animation
    window.closeSettings();
};

// Close settings modal
window.closeSettings = function() {
    const modal = document.getElementById('settings-modal');
    const modalContent = document.getElementById('settings-modal-content');
    if (modal && modalContent) {
        modalContent.classList.add('opacity-0', 'scale-95');
        setTimeout(() => {
            modal.classList.add('hidden');
            modalContent.classList.remove('opacity-0', 'scale-95');
        }, 200);
    }
};

// Open settings modal
window.openSettings = function() {
    const modal = document.getElementById('settings-modal');
    const modalContent = document.getElementById('settings-modal-content');
    if (modal && modalContent) {
        modal.classList.remove('hidden');
        setTimeout(() => {
            modalContent.classList.remove('opacity-0', 'scale-95');
        }, 10);
    }
};

// Initialize settings on page load
window.soundEnabled = localStorage.getItem('soundEnabled') !== 'false'; // Default to true
window.musicEnabled = localStorage.getItem('musicEnabled') !== 'false'; // Default to true
window.volumeLevel = parseInt(localStorage.getItem('volumeLevel')) || 80; // Default to 80%

// Initialize theme
const savedTheme = localStorage.getItem('theme');
const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;

if (savedTheme === 'dark' || (!savedTheme && prefersDark)) {
    document.documentElement.classList.add('dark');
}

// Update UI elements on load
document.addEventListener('DOMContentLoaded', () => {
    const soundIcon = document.getElementById('sound-icon');
    const soundFabIcon = document.getElementById('sound-icon-fab');
    const themeIcon = document.getElementById('theme-icon');

    if (soundIcon) {
        soundIcon.textContent = window.soundEnabled ? 'volume_up' : 'volume_off';
    }

    if (soundFabIcon) {
        soundFabIcon.textContent = window.soundEnabled ? '🔊' : '🔇';
    }

    if (themeIcon) {
        themeIcon.textContent = document.documentElement.classList.contains('dark') ? 'light_mode' : 'dark_mode';
    }

    // Initialize settings modal values
    const soundCheckbox = document.getElementById('sound-toggle-checkbox');
    const musicCheckbox = document.getElementById('music-toggle-checkbox');
    const themeCheckbox = document.getElementById('theme-toggle-checkbox');
    const volumeSlider = document.getElementById('volume-slider');
    const volumeValue = document.getElementById('volume-value');
    const timerSelect = document.getElementById('timer-duration-select');
    const difficultySelect = document.getElementById('difficulty-select');
    const gameModeSelect = document.getElementById('game-mode-select');

    if (soundCheckbox) soundCheckbox.checked = window.soundEnabled;
    if (musicCheckbox) musicCheckbox.checked = window.musicEnabled;
    if (themeCheckbox) themeCheckbox.checked = document.documentElement.classList.contains('dark');
    if (volumeSlider) volumeSlider.value = window.volumeLevel;
    if (volumeValue) volumeValue.textContent = window.volumeLevel + '%';

    // Load saved settings
    if (timerSelect) timerSelect.value = localStorage.getItem('timerDuration') || '30';
    if (difficultySelect) difficultySelect.value = localStorage.getItem('difficulty') || 'medium';
    if (gameModeSelect) gameModeSelect.value = localStorage.getItem('gameMode') || 'classic';

    // Add volume slider event listener
    if (volumeSlider) {
        volumeSlider.addEventListener('input', (e) => {
            window.updateVolume(e.target.value);
        });
    }

    // Hide main menu if game is in progress
    // document.getElementById('main-menu').classList.add('hidden');
});

// Example: Show pause menu on Escape
window.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
        document.getElementById('pause-menu').classList.toggle('hidden');
    }
});

// Close settings modal when clicking outside
document.addEventListener('click', (e) => {
    const modal = document.getElementById('settings-modal');
    if (modal && !modal.classList.contains('hidden') && !modal.contains(e.target) && !e.target.closest('#btn-settings') && !e.target.closest('#btn-settings-fab')) {
        window.closeSettings();
    }
});
