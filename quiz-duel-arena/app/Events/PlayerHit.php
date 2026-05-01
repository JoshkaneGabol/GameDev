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

class PlayerHit implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels, QueueSerializesModels;

    public $room;
    public $attacker;
    public $defender;
    public $damage;

    public function __construct(Room $room, User $attacker, User $defender, $damage)
    {
        $this->room = $room;
        $this->attacker = $attacker;
        $this->defender = $defender;
        $this->damage = $damage;
    }

    public function broadcastOn()
    {
        return new PresenceChannel('room.' . $this->room->code);
    }
}
