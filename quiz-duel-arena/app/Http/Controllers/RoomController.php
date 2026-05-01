<?php

namespace App\Http\Controllers;

use App\Events\RoomUpdated;
use App\Models\Room;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;

class RoomController extends Controller
{
    public function create(Request $request): RedirectResponse
    {
        $user = Auth::user();

        if (! $user->character_class) {
            return redirect()->route('character.select');
        }

        do {
            $code = Str::upper(Str::random(6));
        } while (Room::where('code', $code)->exists());

        $room = Room::create([
            'code' => $code,
            'host_id' => $user->id,
            'player_one_id' => $user->id,
            'status' => 'waiting',
        ]);

        return redirect()->route('room.show', $room->code);
    }

    public function join(Request $request): RedirectResponse
    {
        $user = Auth::user();

        if (! $user->character_class) {
            return redirect()->route('character.select');
        }

        $validated = $request->validate([
            'code' => 'required|string|size:6',
        ]);

        $room = Room::where('code', Str::upper($validated['code']))->first();

        if (! $room) {
            return back()->withErrors(['code' => 'That room code was not found.'])->withInput();
        }

        if ($room->player_two_id || $room->player_one_id == $user->id) {
            return back()->withErrors(['Room is full or you are already in this room.']);
        }

        if ($room->status !== 'waiting') {
            return back()->withErrors(['This room is no longer accepting players.']);
        }

        $room->player_two_id = $user->id;
        $room->status = 'ready';
        $room->save();

        RoomUpdated::dispatch($room->fresh(), 'player_joined');

        return redirect()->route('room.show', $room->code);
    }

    public function show(string $code): View|RedirectResponse
    {
        $user = Auth::user();

        $room = Room::where('code', $code)->firstOrFail();

        if (! in_array($user->id, [$room->host_id, $room->player_one_id, $room->player_two_id], true)) {
            abort(403, 'You are not part of this room.');
        }

        // If duel is in progress, redirect to the duel page
        if ($room->status === 'in_progress') {
            return redirect()->route('duel.index', $room->code);
        }

        // If duel is finished, redirect to results
        if ($room->status === 'finished') {
            return redirect()->route('duel.results', $room->code);
        }

        return view('room.show', compact('room'));
    }
}
