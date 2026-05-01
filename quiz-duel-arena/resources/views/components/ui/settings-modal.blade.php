{{-- Settings Modal --}}
<div id="settings-modal" class="fixed inset-0 z-50 hidden bg-black/50 dark:bg-black/70 backdrop-blur-sm transition-opacity duration-300">
    <div class="flex min-h-screen items-center justify-center p-4">
        <div class="w-full max-w-lg rounded-3xl border border-white/10 dark:border-white/20 bg-stone-900/95 dark:bg-slate-800/95 p-6 shadow-2xl backdrop-blur-md transform transition-all duration-300" id="settings-modal-content">
            <div class="mb-6 flex items-center justify-between">
                <h2 class="text-2xl font-bold text-white dark:text-slate-100">Game Settings</h2>
                <button onclick="window.closeSettings()" class="rounded-full p-2 hover:bg-white/10 dark:hover:bg-white/5 text-white dark:text-slate-300 transition-colors duration-200">
                    <span class="material-icons">close</span>
                </button>
            </div>

            <div class="space-y-8">
                {{-- Audio Settings --}}
                <div class="space-y-4">
                    <h3 class="text-lg font-semibold text-white dark:text-slate-100 border-b border-white/10 dark:border-white/20 pb-2">Audio</h3>

                    {{-- Sound Effects Toggle --}}
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <span class="material-icons text-stone-400 dark:text-slate-500">volume_up</span>
                            <div>
                                <div class="font-medium text-white dark:text-slate-100">Sound Effects</div>
                                <div class="text-sm text-stone-400 dark:text-slate-400">Enable game sounds</div>
                            </div>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" id="sound-toggle-checkbox" class="sr-only peer" onchange="window.toggleSound()">
                            <div class="w-11 h-6 bg-stone-600 dark:bg-slate-600 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-blue-300 dark:peer-focus:ring-blue-400 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-blue-600 dark:peer-checked:bg-blue-500"></div>
                        </label>
                    </div>

                    {{-- Volume Slider --}}
                    <div class="space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="text-sm font-medium text-white dark:text-slate-100">Volume Level</span>
                            <span class="text-sm text-stone-400 dark:text-slate-400" id="volume-value">80%</span>
                        </div>
                        <input type="range" id="volume-slider" min="0" max="100" value="80" step="5" class="w-full h-2 bg-stone-700 dark:bg-slate-700 rounded-lg appearance-none cursor-pointer slider">
                    </div>

                    {{-- Background Music Toggle --}}
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <span class="material-icons text-stone-400 dark:text-slate-500">music_note</span>
                            <div>
                                <div class="font-medium text-white dark:text-slate-100">Background Music</div>
                                <div class="text-sm text-stone-400 dark:text-slate-400">Play ambient music</div>
                            </div>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" id="music-toggle-checkbox" class="sr-only peer" onchange="window.toggleMusic()">
                            <div class="w-11 h-6 bg-stone-600 dark:bg-slate-600 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-blue-300 dark:peer-focus:ring-blue-400 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-blue-600 dark:peer-checked:bg-blue-500"></div>
                        </label>
                    </div>
                </div>

                {{-- Game Settings --}}
                <div class="space-y-4">
                    <h3 class="text-lg font-semibold text-white dark:text-slate-100 border-b border-white/10 dark:border-white/20 pb-2">Gameplay</h3>

                    {{-- Timer Duration --}}
                    <div class="space-y-2">
                        <label class="block text-sm font-medium text-white dark:text-slate-100">Question Timer</label>
                        <select id="timer-duration-select" class="w-full px-3 py-2 bg-stone-800 dark:bg-slate-700 border border-stone-600 dark:border-slate-600 rounded-lg text-white dark:text-slate-100 focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            <option value="15">15 seconds</option>
                            <option value="30" selected>30 seconds</option>
                            <option value="45">45 seconds</option>
                            <option value="60">60 seconds</option>
                            <option value="0">No timer</option>
                        </select>
                    </div>

                    {{-- Difficulty Level --}}
                    <div class="space-y-2">
                        <label class="block text-sm font-medium text-white dark:text-slate-100">Difficulty Level</label>
                        <select id="difficulty-select" class="w-full px-3 py-2 bg-stone-800 dark:bg-slate-700 border border-stone-600 dark:border-slate-600 rounded-lg text-white dark:text-slate-100 focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            <option value="easy">Easy</option>
                            <option value="medium" selected>Medium</option>
                            <option value="hard">Hard</option>
                            <option value="expert">Expert</option>
                        </select>
                    </div>

                    {{-- Game Mode --}}
                    <div class="space-y-2">
                        <label class="block text-sm font-medium text-white dark:text-slate-100">Game Mode</label>
                        <select id="game-mode-select" class="w-full px-3 py-2 bg-stone-800 dark:bg-slate-700 border border-stone-600 dark:border-slate-600 rounded-lg text-white dark:text-slate-100 focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            <option value="classic" selected>Classic Duel</option>
                            <option value="blitz">Blitz Mode</option>
                            <option value="endless">Endless</option>
                            <option value="tournament">Tournament</option>
                        </select>
                    </div>
                </div>

                {{-- Appearance Settings --}}
                <div class="space-y-4">
                    <h3 class="text-lg font-semibold text-white dark:text-slate-100 border-b border-white/10 dark:border-white/20 pb-2">Appearance</h3>

                    {{-- Dark Mode Toggle --}}
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <span class="material-icons text-stone-400 dark:text-slate-500" id="theme-icon">dark_mode</span>
                            <div>
                                <div class="font-medium text-white dark:text-slate-100">Dark Mode</div>
                                <div class="text-sm text-stone-400 dark:text-slate-400">Toggle theme</div>
                            </div>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" id="theme-toggle-checkbox" class="sr-only peer" onchange="window.toggleTheme()">
                            <div class="w-11 h-6 bg-stone-600 dark:bg-slate-600 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-blue-300 dark:peer-focus:ring-blue-400 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-blue-600 dark:peer-checked:bg-blue-500"></div>
                        </label>
                    </div>
                </div>

                {{-- Save Button --}}
                <div class="pt-4 border-t border-white/10 dark:border-white/20">
                    <button onclick="window.saveSettings()" class="w-full px-4 py-3 bg-gradient-to-r from-blue-600 to-blue-700 hover:from-blue-700 hover:to-blue-800 text-white font-semibold rounded-lg transition-all duration-200 transform hover:scale-105 active:scale-95">
                        Save Settings
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>