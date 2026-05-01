@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-md px-4 py-12 text-center">
    <a href="{{ route('lobby') }}" class="mb-6 inline-block rounded-full border border-white/10 px-4 py-2 text-sm text-stone-300 hover:bg-white/5">&larr; Back to Lobby</a>
    <h1 class="text-4xl font-black uppercase">Join Room</h1>
    <p class="mt-2 text-stone-400">Enter the six-character room code from your opponent.</p>
    <form method="POST" action="{{ route('room.join.submit') }}" class="mt-8">
        @csrf
        <input type="text" name="code" placeholder="ABC123" required class="w-full rounded-2xl border border-white/10 bg-white/5 px-4 py-3 uppercase tracking-[0.3em] text-white placeholder:text-stone-500">
        <button type="submit" class="mt-4 w-full rounded-2xl bg-sky-400 px-4 py-3 font-semibold text-stone-950 hover:bg-sky-300">Join Room</button>
    </form>
</div>
@endsection
