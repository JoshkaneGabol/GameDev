<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\SerializesModels;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels as QueueSerializesModels;
use App\Models\Room;
use App\Models\User;

class Knockout implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels, QueueSerializesModels;

    public $room;
    public $winner;
    public $loser;

    public function __construct(Room $room, User $winner, User $loser)
    {
        $this->room = $room;
        $this->winner = $winner;
        $this->loser = $loser;
    }

    public function broadcastOn()
    {
        return new PresenceChannel('room.' . $this->room->code);
    }
}
