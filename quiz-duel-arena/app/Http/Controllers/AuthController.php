<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:30'],
        ]);

        $playerName = trim($validated['name']);

        $user = User::create([
            'name' => $playerName,
            'email' => Str::uuid().'@players.quiz-duel-arena.test',
            'password' => Str::password(32),
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(
            $user->character_class
                ? route('lobby')
                : route('character.select')
        );
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}