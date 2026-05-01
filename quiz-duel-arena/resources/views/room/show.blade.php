@extends('layouts.app')

@section('content')
<div id="room-view" data-room-code="{{ $room->code }}" class="mx-auto max-w-4xl px-4 py-12">
    <div class="mb-4 text-center">
        <a href="{{ route('lobby') }}" class="inline-block rounded-full border border-white/10 px-4 py-2 text-sm text-stone-300 hover:bg-white/5">&larr; Back to Lobby</a>
    </div>
    <div class="mb-8 text-center">
        <p class="text-sm uppercase tracking-[0.35em] text-stone-400">Room code</p>
        <h1 class="mt-2 text-4xl font-black tracking-[0.25em]">{{ $room->code }}</h1>
        <div class="mt-4 flex flex-wrap items-center justify-center gap-3 text-xs uppercase tracking-[0.2em]">
            <span id="room-presence-badge" class="rounded-full border border-white/10 bg-white/5 px-3 py-1 text-stone-300">Checking room presence</span>
        </div>
    </div>

    <div class="mb-6 grid gap-6 md:grid-cols-2">
        <div class="rounded-3xl border border-white/10 bg-white/5 p-6 text-center shadow-lg shadow-black/20">
            <div class="font-semibold text-stone-300">Host</div>
            <div class="mt-2 text-2xl font-bold">{{ $room->host->name }}</div>
            <div class="text-sm text-stone-400">{{ $room->host->character_name ?: 'No character selected' }}</div>
        </div>
        @if($room->playerTwo)
        <div class="rounded-3xl border border-white/10 bg-white/5 p-6 text-center shadow-lg shadow-black/20">
            <div class="font-semibold text-stone-300">Opponent</div>
            <div class="mt-2 text-2xl font-bold">{{ $room->playerTwo->name }}</div>
            <div class="text-sm text-stone-400">{{ $room->playerTwo->character_name ?: 'No character selected' }}</div>
        </div>
        @else
        <div class="rounded-3xl border border-dashed border-white/10 bg-black/20 p-6 text-center text-stone-400">Waiting for opponent...</div>
        @endif
    </div>

    @if(Auth::id() === $room->host_id && !$room->pdf_path)
    <form method="POST" action="{{ route('room.pdf.upload', $room->code) }}" enctype="multipart/form-data" class="mb-4 rounded-3xl border border-white/10 bg-white/5 p-6 shadow-lg shadow-black/20">
        @csrf
        <div class="mb-2">
            <label class="mb-1 block font-semibold">Upload PDF Reviewer</label>
            <input type="file" name="pdf" accept="application/pdf" required class="block w-full rounded-2xl border border-white/10 bg-black/20 p-3">
        </div>
        <div class="mb-2">
            <label class="mb-1 block font-semibold">Game Mode</label>
            <select name="game_mode" class="block w-full rounded-2xl border border-white/10 bg-black/20 p-3" required>
                <option value="multiple_choice">Multiple Choice</option>
                <option value="identification">Identification</option>
            </select>
        </div>
        <button type="submit" class="mt-4 rounded-2xl bg-sky-400 px-5 py-3 font-semibold text-stone-950 hover:bg-sky-300">Upload & Generate Questions</button>
    </form>
    @endif

    <div class="rounded-3xl border border-white/10 bg-black/20 p-6 text-center">
        <div class="mb-4 text-sm text-stone-400">
            Status: <span class="font-semibold text-stone-200">{{ str_replace('_', ' ', $room->status) }}</span>
        </div>
        <form method="POST" action="{{ route('room.ready', $room->code) }}">
            @csrf
            <button type="submit" class="rounded-2xl bg-emerald-400 px-6 py-3 font-semibold text-stone-950 hover:bg-emerald-300">
                {{ (Auth::id() === $room->player_one_id && $room->player_one_ready) || (Auth::id() === $room->player_two_id && $room->player_two_ready) ? 'Ready!' : 'Ready?' }}
            </button>
        </form>

        @if($room->player_one_ready && $room->player_two_ready)
            <div class="mt-4">
                <a href="{{ route('duel.start', $room->code) }}" class="inline-flex rounded-2xl bg-rose-400 px-6 py-3 font-semibold text-stone-950 hover:bg-rose-300">Start Duel</a>
            </div>
        @endif
    </div>
</div>
@endsection
