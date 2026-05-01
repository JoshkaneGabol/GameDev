{{-- Modern Floating Action Buttons --}}
@if(!request()->routeIs('duel.show'))
{{-- Volume and Settings FABs for non-duel pages --}}
<div class="fixed bottom-6 right-6 z-50 flex flex-col gap-3">
    {{-- Settings FAB --}}
    <button id="btn-settings-fab" class="w-14 h-14 rounded-full bg-gradient-to-br from-blue-500/80 to-blue-600/80 backdrop-blur-md border border-blue-400/30 shadow-2xl shadow-blue-500/30 flex items-center justify-center text-white hover:scale-110 hover:rotate-12 active:scale-95 transition-all duration-300 ease-out group" onclick="window.openSettings()" title="Settings">
        <span class="text-2xl group-hover:animate-spin transition-transform duration-500">⚙️</span>
    </button>

    {{-- Volume FAB --}}
    <button id="btn-sound-fab" class="w-14 h-14 rounded-full bg-gradient-to-br from-blue-500/80 to-blue-600/80 backdrop-blur-md border border-blue-400/30 shadow-2xl shadow-blue-500/30 flex items-center justify-center text-white hover:scale-110 hover:-rotate-12 active:scale-95 transition-all duration-300 ease-out group" onclick="window.toggleSound()" title="Toggle Sound">
        <span id="sound-icon-fab" class="text-2xl group-hover:scale-110 transition-transform duration-300">🔊</span>
    </button>
</div>
@else
{{-- Volume FAB only for duel pages (settings FAB is separate) --}}
<div class="fixed bottom-6 left-6 z-40">
    <button id="btn-sound-fab" class="w-14 h-14 rounded-full bg-gradient-to-br from-blue-500/80 to-blue-600/80 backdrop-blur-md border border-blue-400/30 shadow-2xl shadow-blue-500/30 flex items-center justify-center text-white hover:scale-110 hover:-rotate-12 active:scale-95 transition-all duration-300 ease-out group" onclick="window.toggleSound()" title="Toggle Sound">
        <span id="sound-icon-fab" class="text-2xl group-hover:scale-110 transition-transform duration-300">🔊</span>
    </button>
</div>
@endif
