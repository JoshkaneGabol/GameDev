<?php

namespace App\Http\Controllers;

use App\Models\Room;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class LobbyController extends Controller
{
    public function index(): View|RedirectResponse
    {
        if (! auth()->user()->character_class) {
            return redirect()->route('character.select');
        }

        $rooms = Room::where('status', 'waiting')
            ->whereNull('player_two_id')
            ->latest()
            ->get();

        return view('lobby.index', compact('rooms'));
    }
}
