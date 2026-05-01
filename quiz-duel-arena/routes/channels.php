<?php

use Illuminate\Support\Facades\Broadcast;
use App\Models\Room;

Broadcast::routes(['middleware' => ['auth']]);

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

Broadcast::channel('room.{code}', function ($user, string $code) {
    $room = Room::query()->where('code', $code)->first();

    if (! $room) {
        return false;
    }

    if (! in_array($user->id, [$room->host_id, $room->player_one_id, $room->player_two_id], true)) {
        return false;
    }

    return [
        'id' => $user->id,
        'name' => $user->name,
        'character' => $user->character_name,
    ];
});
