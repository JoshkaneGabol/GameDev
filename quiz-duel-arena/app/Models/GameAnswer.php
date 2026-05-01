<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GameAnswer extends Model
{
    use HasFactory;

    protected $fillable = [
        'room_id',
        'game_question_id',
        'user_id',
        'answer_text',
        'is_correct',
        'answered_first',
        'response_ms',
    ];

    public function room() { return $this->belongsTo(Room::class); }
    public function question() { return $this->belongsTo(GameQuestion::class, 'game_question_id'); }
    public function user() { return $this->belongsTo(User::class); }
}
