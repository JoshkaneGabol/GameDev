<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up()
    {
        Schema::create('game_answers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('room_id');
            $table->unsignedBigInteger('game_question_id');
            $table->unsignedBigInteger('user_id');
            $table->text('answer_text');
            $table->boolean('is_correct');
            $table->boolean('answered_first')->default(false);
            $table->integer('response_ms')->nullable();
            $table->timestamps();

            $table->foreign('room_id')->references('id')->on('rooms')->onDelete('cascade');
            $table->foreign('game_question_id')->references('id')->on('game_questions')->onDelete('cascade');
            $table->foreign('user_id')->references('id')->on('users');

            // Optimized indexes for frequent queries
            $table->index(['game_question_id', 'user_id']);
            $table->index(['game_question_id', 'created_at']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('game_answers');
    }
};
