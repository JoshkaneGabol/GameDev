<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up()
    {
        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->unsignedBigInteger('host_id');
            $table->unsignedBigInteger('player_one_id')->nullable();
            $table->unsignedBigInteger('player_two_id')->nullable();
            $table->enum('status', ['waiting', 'ready', 'in_progress', 'finished'])->default('waiting');
            $table->enum('game_mode', ['multiple_choice', 'identification'])->nullable();
            $table->string('pdf_path')->nullable();
            $table->longText('source_text')->nullable();
            $table->integer('player_one_hp')->default(100);
            $table->integer('player_two_hp')->default(100);
            $table->boolean('player_one_ready')->default(false);
            $table->boolean('player_two_ready')->default(false);
            $table->unsignedBigInteger('current_question_id')->nullable();
            $table->unsignedBigInteger('winner_id')->nullable();
            $table->timestamps();

            $table->foreign('host_id')->references('id')->on('users');
            $table->foreign('player_one_id')->references('id')->on('users');
            $table->foreign('player_two_id')->references('id')->on('users');
            $table->foreign('winner_id')->references('id')->on('users');
        });
    }

    public function down()
    {
        Schema::dropIfExists('rooms');
    }
};
