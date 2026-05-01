<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Room extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'host_id',
        'player_one_id',
        'player_two_id',
        'status',
        'game_mode',
        'pdf_path',
        'source_text',
        'player_one_hp',
        'player_two_hp',
        'player_one_ready',
        'player_two_ready',
        'current_question_id',
        'winner_id',
    ];

    public function host() { return $this->belongsTo(User::class, 'host_id'); }
    public function playerOne() { return $this->belongsTo(User::class, 'player_one_id'); }
    public function playerTwo() { return $this->belongsTo(User::class, 'player_two_id'); }
    public function winner() { return $this->belongsTo(User::class, 'winner_id'); }
    public function currentQuestion() { return $this->belongsTo(GameQuestion::class, 'current_question_id'); }
    public function questions() { return $this->hasMany(GameQuestion::class); }
    public function answers() { return $this->hasMany(GameAnswer::class); }
}
