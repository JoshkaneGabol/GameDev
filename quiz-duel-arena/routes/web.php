<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CharacterController;
use App\Http\Controllers\DuelController;
use App\Http\Controllers\LobbyController;
use App\Http\Controllers\PDFController;
use App\Http\Controllers\ReadyController;
use App\Models\User;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\RoomController;

Route::get('/', function () {
    if (auth()->check()) {
        if (! auth()->user()->character_class) {
            return redirect()->route('character.select');
        }

        return redirect()->route('lobby');
    }

    return view('index');
})->name('login');

Route::post('/login', [AuthController::class, 'store'])->name('login.store');
Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/character/select', [CharacterController::class, 'show'])->name('character.select');
    Route::post('/character/select', [CharacterController::class, 'select'])->name('character.select.save');

    Route::get('/lobby', [LobbyController::class, 'index'])->name('lobby');
});

Route::middleware('auth')->group(function () {
    Route::get('/room/create', function () {
        return view('room.create');
    })->name('room.create');
    Route::post('/room/create', [RoomController::class, 'create'])->name('room.store');

    Route::get('/room/join', function () {
        return view('room.join');
    })->name('room.join');
    Route::post('/room/join', [RoomController::class, 'join'])->name('room.join.submit');

    Route::get('/room/{code}', [RoomController::class, 'show'])->name('room.show');
    Route::post('/room/{code}/pdf', [PDFController::class, 'upload'])->name('room.pdf.upload');
    Route::post('/room/{code}/ready', [ReadyController::class, 'ready'])->name('room.ready');

    Route::get('/duel/{roomCode}', [DuelController::class, 'start'])->name('duel.start');
    Route::get('/duel/{roomCode}/state', [DuelController::class, 'state'])->name('duel.state');
    Route::post('/duel/{roomCode}/questions/{questionId}/answer', [DuelController::class, 'answer'])->name('duel.answer');
    Route::get('/duel/{roomCode}/results', [DuelController::class, 'results'])->name('duel.results');
    Route::post('/duel/{roomCode}/rematch', [DuelController::class, 'rematch'])->name('duel.rematch');
});

Route::get('/history', function () {
    $user = auth()->user();
    $rooms = [];
    if ($user) {
        $rooms = \App\Models\Room::where(function($q) use ($user) {
            $q->where('player_one_id', $user->id)
              ->orWhere('player_two_id', $user->id)
              ->orWhere('host_id', $user->id);
        })
        ->orderByDesc('created_at')
        ->with(['playerOne', 'playerTwo', 'winner'])
        ->limit(20)
        ->get();
    }
    return view('history', compact('rooms'));
})->name('history');