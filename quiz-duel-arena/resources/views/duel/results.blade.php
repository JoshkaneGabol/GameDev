@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-5xl px-4 py-12">
    <div class="mb-8 text-center">
        <p class="text-sm uppercase tracking-[0.35em] text-stone-400 dark:text-stone-500">Match report</p>
        <h1 class="mt-2 text-4xl font-black uppercase">Results</h1>
        <div class="mt-4">
            <a href="{{ route('lobby') }}" class="inline-flex items-center gap-2 rounded-full border border-white/10 dark:border-white/20 bg-white/5 dark:bg-black/20 px-4 py-2 text-sm hover:bg-white/10 dark:hover:bg-white/10 transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
                </svg>
                Back to Lobby
            </a>
        </div>
    </div>

    <div class="mb-6 rounded-3xl border border-white/10 dark:border-white/20 bg-white/5 dark:bg-black/20 p-6 shadow-lg shadow-black/20 dark:shadow-white/10">
        <div class="grid gap-6 md:grid-cols-3">
            <div>
                <div class="font-semibold text-stone-300 dark:text-stone-400">Winner</div>
                <div class="text-2xl text-emerald-300 dark:text-emerald-400">{{ $room->winner ? $room->winner->name : 'Draw' }}</div>
            </div>
            <div>
                <div class="font-semibold text-stone-300 dark:text-stone-400">Player 1 HP</div>
                <div>{{ $room->player_one_hp }}</div>
            </div>
            <div>
                <div class="font-semibold text-stone-300 dark:text-stone-400">Player 2 HP</div>
                <div>{{ $room->player_two_hp }}</div>
            </div>
        </div>
    </div>

    <div class="rounded-3xl border border-white/10 dark:border-white/20 bg-white/5 dark:bg-black/20 p-6 shadow-lg shadow-black/20 dark:shadow-white/10">
        <div class="mb-4 flex items-center justify-between gap-4">
            <h2 class="text-xl font-semibold">Review Sheet</h2>
            <div class="flex gap-3">
                <form method="POST" action="{{ route('duel.rematch', $room->code) }}">
                    @csrf
                    <button type="submit" class="rounded-full border border-amber-400/30 bg-amber-400/10 px-4 py-2 text-sm text-amber-200 hover:bg-amber-400/20">Rematch</button>
                </form>
                <a href="{{ route('history') }}" class="rounded-full border border-white/10 dark:border-white/20 px-4 py-2 text-sm hover:bg-white/5 dark:hover:bg-white/10">View history</a>
            </div>
        </div>
        <div class="overflow-x-auto">
        <table class="w-full text-sm border border-white/10 dark:border-white/20">
            <thead>
                <tr class="bg-white/10 dark:bg-black/20">
                    <th class="border border-white/10 dark:border-white/20 p-2">#</th>
                    <th class="border border-white/10 dark:border-white/20 p-2">Question</th>
                    <th class="border border-white/10 dark:border-white/20 p-2">Your Answer</th>
                    <th class="border border-white/10 dark:border-white/20 p-2">Correct?</th>
                    <th class="border border-white/10 dark:border-white/20 p-2">Correct Answer</th>
                    <th class="border border-white/10 dark:border-white/20 p-2">Source Excerpt</th>
                </tr>
            </thead>
            <tbody>
                @foreach($questions as $q)
                    @php
                        $myAnswer = $q->answers->where('user_id', Auth::id())->first();
                    @endphp
                    <tr>
                        <td class="border border-white/10 dark:border-white/20 p-2">{{ $q->order_no }}</td>
                        <td class="border border-white/10 dark:border-white/20 p-2">{{ $q->question }}</td>
                        <td class="border border-white/10 dark:border-white/20 p-2">{{ $myAnswer->answer_text ?? '-' }}</td>
                        <td class="border border-white/10 dark:border-white/20 p-2">{{ $myAnswer && $myAnswer->is_correct ? 'Yes' : 'No' }}</td>
                        <td class="border border-white/10 dark:border-white/20 p-2">{{ $q->correct_answer }}</td>
                        <td class="border border-white/10 dark:border-white/20 p-2">{{ $q->source_excerpt }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        </div>
    </div>
</div>
@endsection
