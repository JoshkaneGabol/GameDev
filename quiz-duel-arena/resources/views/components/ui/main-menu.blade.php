{{-- Main Menu Component --}}
<div id="main-menu" class="fixed inset-0 z-50 flex items-center justify-center bg-gradient-to-br from-stone-900 via-stone-800 to-stone-900">
    <div class="w-full max-w-md rounded-3xl bg-white/10 p-8 shadow-2xl shadow-black/40 backdrop-blur-lg border border-white/10">
        <h1 class="text-4xl font-black text-center text-amber-300 tracking-widest mb-8 drop-shadow-lg transition-all">QUIZ DUEL ARENA</h1>
        <div class="flex flex-col gap-6">
            <button class="ui-btn" onclick="window.location.href='/duel'">Start Game</button>
            <button class="ui-btn" onclick="window.toggleSettings()">Settings</button>
            <button class="ui-btn" onclick="window.closeMenu()">Exit</button>
        </div>
    </div>
</div>
