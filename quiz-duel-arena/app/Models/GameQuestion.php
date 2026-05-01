<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GameQuestion extends Model
{
    use HasFactory;

    protected $fillable = [
        'room_id',
        'question',
        'type',
        'choices',
        'correct_answer',
        'source_excerpt',
        'order_no',
    ];

    protected $casts = [
        'choices' => 'array',
    ];

    public function room() { return $this->belongsTo(Room::class); }
    public function answers() { return $this->hasMany(GameAnswer::class); }
}
