<?php

namespace Tests\Feature;

use App\Models\GameQuestion;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GameFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_player_can_sign_in_with_name_and_is_redirected_to_character_selection(): void
    {
        $response = $this->post(route('login.store'), [
            'name' => 'ArenaPlayer',
        ]);

        $response->assertRedirect(route('character.select'));
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'name' => 'ArenaPlayer',
        ]);
    }

    public function test_character_selection_saves_the_selected_character_details(): void
    {
        $user = User::factory()->create([
            'character_name' => null,
            'character_class' => null,
        ]);

        $response = $this->actingAs($user)->post(route('character.select.save'), [
            'character_class' => 'scripter',
        ]);

        $response->assertRedirect(route('lobby'));
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'character_name' => 'The Scripter',
            'character_class' => 'scripter',
        ]);
    }

    public function test_second_player_can_join_with_lowercase_room_code(): void
    {
        $host = User::factory()->create([
            'character_name' => 'The Debugger',
            'character_class' => 'debugger',
        ]);
        $guest = User::factory()->create([
            'character_name' => 'The Compiler',
            'character_class' => 'compiler',
        ]);

        $room = Room::create([
            'code' => 'ABC123',
            'host_id' => $host->id,
            'player_one_id' => $host->id,
            'status' => 'waiting',
        ]);

        $response = $this->actingAs($guest)->post(route('room.join.submit'), [
            'code' => 'abc123',
        ]);

        $response->assertRedirect(route('room.show', $room->code));
        $this->assertDatabaseHas('rooms', [
            'id' => $room->id,
            'player_two_id' => $guest->id,
            'status' => 'ready',
        ]);
    }

    public function test_non_participant_cannot_view_a_room(): void
    {
        $host = User::factory()->create([
            'character_name' => 'The Debugger',
            'character_class' => 'debugger',
        ]);
        $outsider = User::factory()->create([
            'character_name' => 'The Compiler',
            'character_class' => 'compiler',
        ]);

        $room = Room::create([
            'code' => 'ROOM42',
            'host_id' => $host->id,
            'player_one_id' => $host->id,
            'status' => 'waiting',
        ]);

        $this->actingAs($outsider)
            ->get(route('room.show', $room->code))
            ->assertForbidden();
    }

    public function test_player_cannot_ready_room_before_questions_exist(): void
    {
        $host = User::factory()->create([
            'character_name' => 'The Debugger',
            'character_class' => 'debugger',
        ]);
        $guest = User::factory()->create([
            'character_name' => 'The Compiler',
            'character_class' => 'compiler',
        ]);

        $room = Room::create([
            'code' => 'READY1',
            'host_id' => $host->id,
            'player_one_id' => $host->id,
            'player_two_id' => $guest->id,
            'status' => 'waiting',
        ]);

        $response = $this->actingAs($host)->from(route('room.show', $room->code))
            ->post(route('room.ready', $room->code));

        $response->assertRedirect(route('room.show', $room->code));
        $response->assertSessionHasErrors();
    }

    public function test_duel_start_requires_both_players_ready_and_questions_generated(): void
    {
        $host = User::factory()->create([
            'character_name' => 'The Debugger',
            'character_class' => 'debugger',
        ]);
        $guest = User::factory()->create([
            'character_name' => 'The Compiler',
            'character_class' => 'compiler',
        ]);

        $room = Room::create([
            'code' => 'DUEL42',
            'host_id' => $host->id,
            'player_one_id' => $host->id,
            'player_two_id' => $guest->id,
            'status' => 'waiting',
            'player_one_ready' => true,
            'player_two_ready' => true,
        ]);

        $this->actingAs($host)
            ->get(route('duel.start', $room->code))
            ->assertRedirect(route('room.show', $room->code));

        GameQuestion::create([
            'room_id' => $room->id,
            'question' => 'What is PHP?',
            'type' => 'identification',
            'choices' => null,
            'correct_answer' => 'A language',
            'source_excerpt' => 'PHP is a language.',
            'order_no' => 1,
        ]);

        $this->actingAs($host)
            ->get(route('duel.start', $room->code))
            ->assertOk();

        $this->assertDatabaseHas('rooms', [
            'id' => $room->id,
            'status' => 'in_progress',
        ]);
    }
}