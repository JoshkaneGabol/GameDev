<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CharacterController extends Controller
{
    protected function characters(): array
    {
        return [
            'debugger' => [
                'name' => 'The Debugger',
                'class' => 'debugger',
                'desc' => 'High defense',
            ],
            'scripter' => [
                'name' => 'The Scripter',
                'class' => 'scripter',
                'desc' => 'Fast attack',
            ],
            'compiler' => [
                'name' => 'The Compiler',
                'class' => 'compiler',
                'desc' => 'Critical bonus',
            ],
        ];
    }

    public function show()
    {
        $characters = array_values($this->characters());

        return view('character.select', compact('characters'));
    }

    public function select(Request $request)
    {
        $request->validate([
            'character_class' => 'required|string|in:'.implode(',', array_keys($this->characters())),
        ]);

        $character = $this->characters()[$request->string('character_class')->value()];
        $user = Auth::user();
        $user->character_name = $character['name'];
        $user->character_class = $character['class'];
        $user->save();

        return redirect()->route('lobby');
    }
}
