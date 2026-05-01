@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-5xl px-4 py-12">
    <div class="mb-4 text-center">
        <div class="flex items-center justify-center gap-4">
            <a href="{{ route('lobby') }}" class="inline-block rounded-full border border-white/10 dark:border-white/20 px-4 py-2 text-sm text-stone-300 dark:text-stone-400 hover:bg-white/5 dark:hover:bg-white/10">&larr; Back to Lobby</a>
            <button onclick="window.openSettings()" class="inline-block rounded-full border border-white/10 dark:border-white/20 px-4 py-2 text-sm text-stone-300 dark:text-stone-400 hover:bg-white/5 dark:hover:bg-white/10 hover:scale-105 transition-transform duration-200">
                <span class="material-icons text-lg mr-1">settings</span>
                Settings
            </button>
        </div>
    </div>
    <div class="mb-8 text-center">
        <p class="text-sm uppercase tracking-[0.35em] text-stone-400">Live duel</p>
        <h1 class="mt-2 text-4xl font-black uppercase">{{ $room->code }}</h1>
        <div class="mt-4 flex flex-wrap items-center justify-center gap-3 text-xs uppercase tracking-[0.2em]">
            <span id="duel-presence-badge" class="rounded-full border border-white/10 dark:border-white/20 bg-white/5 dark:bg-black/20 px-3 py-1 text-stone-300 dark:text-stone-400">Checking opponent presence</span>
        </div>
    </div>

    <div
        id="duel-app"
        data-room-code="{{ $room->code }}"
        data-state-url="{{ route('duel.state', $room->code) }}"
        data-answer-url-template="{{ route('duel.answer', [$room->code, '__QUESTION__']) }}"
        data-results-url="{{ route('duel.results', $room->code) }}"
    >
        <div class="mb-8 grid gap-6 md:grid-cols-2">
            <div class="rounded-3xl border border-white/10 dark:border-white/20 bg-white/5 dark:bg-black/20 p-6 text-center shadow-lg shadow-black/20 dark:shadow-white/10">
                <div class="text-sm uppercase tracking-[0.2em] text-stone-400 dark:text-stone-500">Player one</div>
                <div class="mt-2 text-2xl font-bold">{{ $room->playerOne->name }}</div>
                <div class="text-xs text-stone-500 dark:text-stone-400">{{ $room->playerOne->character_name }}</div>
                <div class="mt-4 h-4 w-full overflow-hidden rounded-full bg-white/10 dark:bg-white/5">
                    <div id="hp-bar-1" class="h-4 rounded-full bg-emerald-400 dark:bg-emerald-500 transition-all duration-300" style="width: {{ $room->player_one_hp }}%"></div>
                </div>
                <div class="mt-2 text-xs">HP: <span id="hp1">{{ $room->player_one_hp }}</span></div>
            </div>

            <div class="rounded-3xl border border-white/10 dark:border-white/20 bg-white/5 dark:bg-black/20 p-6 text-center shadow-lg shadow-black/20 dark:shadow-white/10">
                <div class="text-sm uppercase tracking-[0.2em] text-stone-400 dark:text-stone-500">Player two</div>
                <div class="mt-2 text-2xl font-bold">{{ $room->playerTwo->name }}</div>
                <div class="text-xs text-stone-500 dark:text-stone-400">{{ $room->playerTwo->character_name }}</div>
                <div class="mt-4 h-4 w-full overflow-hidden rounded-full bg-white/10 dark:bg-white/5">
                    <div id="hp-bar-2" class="h-4 rounded-full bg-sky-400 dark:bg-sky-500 transition-all duration-300" style="width: {{ $room->player_two_hp }}%"></div>
                </div>
                <div class="mt-2 text-xs">HP: <span id="hp2">{{ $room->player_two_hp }}</span></div>
            </div>
        </div>

        <div id="countdown" class="mb-4 text-center text-lg font-semibold text-amber-300 dark:text-amber-400">Loading duel state...</div>
        <div id="progress-text" class="mb-6 text-center text-sm uppercase tracking-[0.25em] text-stone-500 dark:text-stone-400"></div>
        <div id="question-box" class="mb-4 hidden rounded-3xl border border-white/10 dark:border-white/20 bg-white/5 dark:bg-black/20 p-6 shadow-lg shadow-black/20 dark:shadow-white/10"></div>
        <div id="choice-buttons" class="mb-4 hidden grid gap-3"></div>
        <form id="answer-form" class="hidden gap-2 justify-center">
            <input type="text" id="answer-input" name="answer" class="w-full rounded-2xl border border-white/10 dark:border-white/20 bg-black/20 dark:bg-white/10 px-4 py-3 text-white dark:text-black placeholder-stone-400 dark:placeholder-stone-600" placeholder="Your answer...">
            <button type="submit" class="rounded-2xl bg-amber-300 dark:bg-amber-400 text-stone-950 dark:text-stone-900 font-semibold px-5 py-3 shadow transition-all duration-200 outline-none focus:ring-2 focus:ring-amber-400 focus:ring-offset-2 hover:bg-amber-400 dark:hover:bg-amber-500 active:scale-95">Submit</button>
        </form>
        <div id="feedback" class="mt-4 text-center font-semibold"></div>
    </div>

@include('components.ui.settings-modal')
@endsection

