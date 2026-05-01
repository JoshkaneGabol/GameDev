{{-- Pause Menu Overlay Component --}}
<div id="pause-menu" class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm hidden transition-opacity duration-300">
    <div class="w-full max-w-sm rounded-2xl bg-white/10 p-6 shadow-xl border border-white/10">
        <h2 class="text-2xl font-bold text-center text-stone-200 mb-6">Paused</h2>
        <div class="flex flex-col gap-4">
            <button class="ui-btn" onclick="window.resumeGame()">Resume</button>
            <button class="ui-btn" onclick="window.toggleSettings()">Settings</button>
            <button class="ui-btn" onclick="window.location.href='/'">Main Menu</button>
        </div>
    </div>
</div>
