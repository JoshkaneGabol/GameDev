@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-5xl px-4 py-12">
    <div class="mb-8 flex flex-col justify-between gap-4 md:flex-row md:items-end">
        <div>
            <p class="text-sm uppercase tracking-[0.3em] text-stone-400">Lobby</p>
            <h1 class="text-4xl font-black uppercase">Quiz Duel Arena</h1>
            <p class="mt-2 text-stone-400">Create a room or jump into one that is waiting for a second player.</p>
        </div>
        <div class="flex items-center gap-4">
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="rounded-full border border-white/10 px-4 py-2 text-sm text-stone-300 hover:bg-white/5">&larr; Logout</button>
            </form>
            <a href="{{ route('character.select') }}" class="rounded-full border border-white/10 px-4 py-2 text-sm text-stone-300 hover:bg-white/5">Change character</a>
        </div>
    </div>

    <div class="mb-8 grid gap-6 md:grid-cols-2">
        <form method="POST" action="{{ route('room.store') }}" class="rounded-3xl border border-emerald-500/20 bg-emerald-500/10 p-6 shadow-lg shadow-black/20">
            @csrf
            <h2 class="text-2xl font-bold">Host a duel</h2>
            <p class="mt-2 text-sm text-stone-300">Open a room, upload your reviewer, and wait for one challenger.</p>
            <button type="submit" class="mt-6 w-full rounded-2xl bg-emerald-400 px-4 py-3 font-semibold text-stone-950 hover:bg-emerald-300">Create Room</button>
        </form>

        <form method="POST" action="{{ route('room.join.submit') }}" class="rounded-3xl border border-sky-500/20 bg-sky-500/10 p-6 shadow-lg shadow-black/20">
            @csrf
            <h2 class="text-2xl font-bold">Join by code</h2>
            <p class="mt-2 text-sm text-stone-300">Enter the six-character room code from your opponent.</p>
            <input type="text" name="code" placeholder="ABC123" class="mt-6 w-full rounded-2xl border border-white/10 bg-white/5 px-4 py-3 uppercase tracking-[0.3em] text-white placeholder:text-stone-500" required>
            <button type="submit" class="mt-4 w-full rounded-2xl bg-sky-400 px-4 py-3 font-semibold text-stone-950 hover:bg-sky-300">Join Room</button>
        </form>
    </div>

    <div class="rounded-3xl border border-white/10 bg-white/5 p-6 shadow-lg shadow-black/20">
        <h2 class="mb-4 text-xl font-semibold">Open Rooms</h2>
        <ul>
            @forelse($rooms as $room)
                <li class="mb-3 flex flex-col gap-3 rounded-2xl border border-white/10 bg-black/20 p-4 md:flex-row md:items-center md:justify-between">
                    <span>Room Code: <span class="font-mono tracking-[0.3em]">{{ $room->code }}</span></span>
                    <form method="POST" action="{{ route('room.join.submit') }}">
                        @csrf
                        <input type="hidden" name="code" value="{{ $room->code }}">
                        <button type="submit" class="rounded-full bg-sky-400 px-4 py-2 text-sm font-semibold text-stone-950 hover:bg-sky-300">Join</button>
                    </form>
                </li>
            @empty
                <li class="rounded-2xl border border-dashed border-white/10 bg-black/20 p-4 text-stone-400">No rooms available yet. Create one and wait for a challenger.</li>
            @endforelse
        </ul>
    </div>
</div>
@endsection
