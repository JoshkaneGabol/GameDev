<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>History - Quiz Duel Arena</title>
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-stone-950 px-4 py-12 text-stone-100">
    <div class="mx-auto max-w-5xl">
        <div class="mb-8 text-center">
            <p class="text-sm uppercase tracking-[0.35em] text-stone-400">Game History</p>
            <h1 class="mt-2 text-5xl font-black uppercase">History</h1>
        </div>

        <div class="overflow-hidden rounded-3xl border border-white/10 bg-white/5 shadow-lg shadow-black/20">
            <table class="w-full text-left text-sm">
                <thead class="bg-white/10 uppercase tracking-[0.2em] text-stone-300">
                    <tr>
                        <th class="px-4 py-3">Room Code</th>
                        <th class="px-4 py-3">Host</th>
                        <th class="px-4 py-3">Player One</th>
                        <th class="px-4 py-3">Player Two</th>
                        <th class="px-4 py-3">Winner</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Date</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rooms as $room)
                        <tr class="border-t border-white/10">
                            <td class="px-4 py-3 font-mono">{{ $room->code }}</td>
                            <td class="px-4 py-3">{{ $room->host->name ?? '-' }}</td>
                            <td class="px-4 py-3">{{ $room->playerOne->name ?? '-' }}</td>
                            <td class="px-4 py-3">{{ $room->playerTwo->name ?? '-' }}</td>
                            <td class="px-4 py-3">{{ $room->winner->name ?? '-' }}</td>
                            <td class="px-4 py-3">{{ ucfirst($room->status) }}</td>
                            <td class="px-4 py-3">{{ $room->created_at->format('Y-m-d H:i') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-stone-400">No games played yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-6 text-center">
            <a href="{{ auth()->check() ? route('lobby') : route('login') }}" class="rounded-full border border-white/10 px-4 py-2 hover:bg-white/5">Back</a>
        </div>
    </div>
</body>
</html>
