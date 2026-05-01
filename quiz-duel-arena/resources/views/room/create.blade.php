@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-md px-4 py-12 text-center">
    <a href="{{ route('lobby') }}" class="mb-6 inline-block rounded-full border border-white/10 px-4 py-2 text-sm text-stone-300 hover:bg-white/5">&larr; Back to Lobby</a>
    <h1 class="text-4xl font-black uppercase">Create Room</h1>
    <p class="mt-2 text-stone-400">A new room will be created with a unique code.</p>
    <form method="POST" action="{{ route('room.store') }}" class="mt-8">
        @csrf
        <button type="submit" class="w-full rounded-2xl bg-emerald-400 px-4 py-3 font-semibold text-stone-950 hover:bg-emerald-300">Create Room</button>
    </form>
</div>
@endsection
