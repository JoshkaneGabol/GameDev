<?php

namespace App\Http\Controllers;

use App\Events\RoomUpdated;
use App\Models\Room;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class ReadyController extends Controller
{
    public function ready(string $roomCode): RedirectResponse
    {
        $room = Room::where('code', $roomCode)->firstOrFail();
        $user = Auth::user();

        if (! $room->questions()->exists()) {
            return back()->withErrors(['The host must upload a reviewer and generate questions first.']);
        }

        if ($room->player_one_id == $user->id) {
            $room->player_one_ready = true;
        } elseif ($room->player_two_id == $user->id) {
            $room->player_two_ready = true;
        } else {
            abort(403, 'You are not part of this room.');
        }

        if ($room->player_one_ready && $room->player_two_ready) {
            $room->status = 'ready';
        }

        $room->save();

        RoomUpdated::dispatch($room->fresh(), 'player_ready');

        return back();
    }
}
