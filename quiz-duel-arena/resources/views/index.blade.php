<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quiz Duel Arena</title>
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen overflow-x-hidden bg-stone-950 text-stone-100">
    <div class="absolute inset-0 bg-[radial-gradient(circle_at_top,rgba(251,191,36,0.18),transparent_35%),radial-gradient(circle_at_bottom_left,rgba(14,165,233,0.18),transparent_35%),linear-gradient(135deg,#0c0a09,#1c1917_40%,#172554)]"></div>
    <main class="relative mx-auto flex min-h-screen max-w-6xl items-center px-6 py-12">
        <div class="grid w-full gap-10 lg:grid-cols-[1.2fr_0.8fr] lg:items-center">
            <section>
                <p class="mb-4 text-sm uppercase tracking-[0.35em] text-amber-300">Realtime quiz battles</p>
                <h1 class="max-w-3xl text-5xl font-black uppercase leading-none sm:text-6xl lg:text-7xl">
                    Quiz Duel Arena
                </h1>
                <p class="mt-6 max-w-2xl text-lg leading-8 text-stone-300">
                    Spin up a room, upload a reviewer, and turn study notes into a head-to-head fight with hit points, speed pressure, and knockout finishes.
                </p>
                <div class="mt-10 grid gap-4 sm:grid-cols-3">
                    <div class="rounded-3xl border border-white/10 bg-white/5 p-5 backdrop-blur">
                        <div class="text-3xl font-bold text-amber-300">1</div>
                        <p class="mt-2 text-sm text-stone-300">Create a player profile in one step.</p>
                    </div>
                    <div class="rounded-3xl border border-white/10 bg-white/5 p-5 backdrop-blur">
                        <div class="text-3xl font-bold text-sky-300">2</div>
                        <p class="mt-2 text-sm text-stone-300">Pick a character and enter the lobby.</p>
                    </div>
                    <div class="rounded-3xl border border-white/10 bg-white/5 p-5 backdrop-blur">
                        <div class="text-3xl font-bold text-rose-300">3</div>
                        <p class="mt-2 text-sm text-stone-300">Start a duel once the room is ready.</p>
                    </div>
                </div>
            </section>

            <section class="rounded-[2rem] border border-white/10 bg-stone-900/75 p-8 shadow-2xl shadow-black/30 backdrop-blur">
                <div class="mb-6">
                    <p class="text-sm uppercase tracking-[0.3em] text-stone-400">Quick start</p>
                    <h2 class="mt-2 text-3xl font-bold">Enter the arena</h2>
                    <p class="mt-3 text-sm leading-6 text-stone-400">This build uses a lightweight session-based player login so you can get into the game flow immediately.</p>
                </div>

                @if($errors->any())
                    <div class="mb-4 rounded-2xl border border-red-500/30 bg-red-500/10 px-4 py-3 text-sm text-red-100">
                        <ul class="space-y-1">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('login.store') }}" class="space-y-5">
                    @csrf
                    <div>
                        <label for="name" class="mb-2 block text-sm font-medium text-stone-300">Player name</label>
                        <input
                            id="name"
                            name="name"
                            type="text"
                            maxlength="30"
                            value="{{ old('name') }}"
                            placeholder="Enter a display name"
                            class="w-full rounded-2xl border border-white/10 bg-white/5 px-4 py-3 text-white outline-none ring-0 placeholder:text-stone-500 focus:border-amber-300"
                            required
                        >
                    </div>
                    <button type="submit" class="w-full rounded-2xl bg-amber-300 px-5 py-3 font-bold uppercase tracking-[0.2em] text-stone-950 transition hover:bg-amber-200">
                        Start Playing
                    </button>
                </form>

                <div class="mt-8 flex items-center justify-between rounded-2xl border border-white/10 bg-black/20 px-4 py-3 text-sm text-stone-300">
                    <span>Already inside?</span>
                    <a href="{{ route('history') }}" class="font-semibold text-sky-300 hover:text-sky-200">View history</a>
                </div>
            </section>
        </div>
    </main>
</body>
</html>
