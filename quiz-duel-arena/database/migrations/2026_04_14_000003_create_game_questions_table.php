<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up()
    {
        Schema::create('game_questions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('room_id');
            $table->text('question');
            $table->enum('type', ['multiple_choice', 'identification']);
            $table->json('choices')->nullable();
            $table->string('correct_answer');
            $table->text('source_excerpt')->nullable();
            $table->integer('order_no');
            $table->timestamps();

            $table->foreign('room_id')->references('id')->on('rooms')->onDelete('cascade');

            // Index for ordering queries
            $table->index(['room_id', 'order_no']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('game_questions');
    }
};
