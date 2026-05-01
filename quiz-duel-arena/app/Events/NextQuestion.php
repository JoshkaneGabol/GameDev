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
use App\Models\GameQuestion;

class NextQuestion implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels, QueueSerializesModels;

    public $room;
    public $question;

    public function __construct(Room $room, GameQuestion $question)
    {
        $this->room = $room;
        $this->question = $question;
    }

    public function broadcastOn()
    {
        return new PresenceChannel('room.' . $this->room->code);
    }
}
