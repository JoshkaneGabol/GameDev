<?php

namespace Tests\Feature;

use App\Models\GameAnswer;
use App\Models\GameQuestion;
use App\Models\Room;
use App\Models\User;
use App\Services\GeminiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DuelLoopTest extends TestCase
{
    use RefreshDatabase;

    public function test_duel_state_returns_current_question_and_progress(): void
    {
        [$host, $guest, $room, $firstQuestion] = $this->createInProgressDuel();

        $this->actingAs($host)
            ->getJson(route('duel.state', $room->code))
            ->assertOk()
            ->assertJsonPath('status', 'in_progress')
            ->assertJsonPath('progress.current', 1)
            ->assertJsonPath('progress.total', 2)
            ->assertJsonPath('currentQuestion.id', $firstQuestion->id)
            ->assertJsonPath('canAnswer', true);
    }

    public function test_correct_first_answer_deals_damage_and_advances_to_next_question(): void
    {
        [$host, $guest, $room, $firstQuestion, $secondQuestion] = $this->createInProgressDuel();

        $this->actingAs($host)
            ->postJson(route('duel.answer', [$room->code, $firstQuestion->id]), [
                'answer' => 'Laravel',
                'response_ms' => 900,
            ])
            ->assertOk()
            ->assertJsonPath('result.correct', true)
            ->assertJsonPath('result.damage', 30)
            ->assertJsonPath('state.currentQuestion.id', $secondQuestion->id)
            ->assertJsonPath('state.room.playerTwo.hp', 70);

        $this->assertDatabaseHas('rooms', [
            'id' => $room->id,
            'current_question_id' => $secondQuestion->id,
            'player_two_hp' => 70,
        ]);
    }

    public function test_duel_finishes_in_draw_when_last_question_resolves_without_damage(): void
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
            'code' => 'DRAW01',
            'host_id' => $host->id,
            'player_one_id' => $host->id,
            'player_two_id' => $guest->id,
            'status' => 'in_progress',
            'player_one_ready' => true,
            'player_two_ready' => true,
        ]);

        $question = GameQuestion::create([
            'room_id' => $room->id,
            'question' => 'Fill the missing framework name.',
            'type' => 'identification',
            'choices' => null,
            'correct_answer' => 'Laravel',
            'source_excerpt' => 'Laravel is a framework.',
            'order_no' => 1,
        ]);

        $room->update(['current_question_id' => $question->id]);

        $this->actingAs($host)->postJson(route('duel.answer', [$room->code, $question->id]), [
            'answer' => 'Symfony',
        ])->assertOk();

        $this->actingAs($guest)->postJson(route('duel.answer', [$room->code, $question->id]), [
            'answer' => 'React',
        ])->assertOk()
            ->assertJsonPath('state.status', 'finished')
            ->assertJsonPath('state.isDraw', true);

        $this->assertDatabaseHas('rooms', [
            'id' => $room->id,
            'status' => 'finished',
            'winner_id' => null,
            'current_question_id' => null,
        ]);
    }

    public function test_question_generation_falls_back_without_gemini_configuration(): void
    {
        config()->set('services.gemini.api_key', null);

        $room = Room::create([
            'code' => 'GEN123',
            'host_id' => User::factory()->create()->id,
            'player_one_id' => User::factory()->create()->id,
            'status' => 'waiting',
            'game_mode' => 'multiple_choice',
            'source_text' => 'Laravel provides routing, middleware, and Eloquent ORM for building modern PHP applications. Middleware filters requests before they enter the application. Eloquent ORM maps database records to expressive model classes. Queues allow heavy work to run asynchronously for better response times.',
        ]);

        app(GeminiService::class)->generateQuestions($room);

        $this->assertGreaterThan(0, $room->questions()->count());
        $this->assertNotNull($room->questions()->first()->choices);
    }

    public function test_rematch_resets_room_state_and_redirects_to_room(): void
    {
        [$host, $guest, $room, $firstQuestion, $secondQuestion] = $this->createInProgressDuel();

        // Finish the duel first
        $room->update([
            'status' => 'finished',
            'winner_id' => $host->id,
            'player_one_hp' => 70,
            'player_two_hp' => 0,
            'current_question_id' => null,
        ]);

        GameAnswer::create([
            'room_id' => $room->id,
            'game_question_id' => $firstQuestion->id,
            'user_id' => $host->id,
            'answer_text' => 'Laravel',
            'is_correct' => true,
            'answered_first' => true,
        ]);

        $this->actingAs($host)
            ->post(route('duel.rematch', $room->code))
            ->assertRedirect(route('room.show', $room->code));

        $this->assertDatabaseHas('rooms', [
            'id' => $room->id,
            'status' => 'ready',
            'player_one_hp' => 100,
            'player_two_hp' => 100,
            'player_one_ready' => false,
            'player_two_ready' => false,
            'winner_id' => null,
            'current_question_id' => $firstQuestion->id,
        ]);

        // Old answers should be deleted
        $this->assertDatabaseMissing('game_answers', [
            'room_id' => $room->id,
        ]);

        // Questions should still exist
        $this->assertEquals(2, $room->questions()->count());
    }

    public function test_rematch_rejected_when_duel_not_finished(): void
    {
        [$host, $guest, $room] = $this->createInProgressDuel();

        $this->actingAs($host)
            ->post(route('duel.rematch', $room->code))
            ->assertRedirect(route('duel.results', $room->code))
            ->assertSessionHasErrors();
    }

    private function createInProgressDuel(): array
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
            'code' => 'DUEL99',
            'host_id' => $host->id,
            'player_one_id' => $host->id,
            'player_two_id' => $guest->id,
            'status' => 'in_progress',
            'game_mode' => 'identification',
            'player_one_ready' => true,
            'player_two_ready' => true,
        ]);

        $firstQuestion = GameQuestion::create([
            'room_id' => $room->id,
            'question' => 'Which framework powers this app?',
            'type' => 'identification',
            'choices' => null,
            'correct_answer' => 'Laravel',
            'source_excerpt' => 'Laravel powers this app.',
            'order_no' => 1,
        ]);
        $secondQuestion = GameQuestion::create([
            'room_id' => $room->id,
            'question' => 'Which language is used here?',
            'type' => 'identification',
            'choices' => null,
            'correct_answer' => 'PHP',
            'source_excerpt' => 'PHP is the language used here.',
            'order_no' => 2,
        ]);

        $room->update(['current_question_id' => $firstQuestion->id]);

        return [$host, $guest, $room, $firstQuestion, $secondQuestion];
    }
}