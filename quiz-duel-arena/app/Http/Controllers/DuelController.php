<?php

namespace App\Http\Controllers;

use App\Events\RoomUpdated;
use App\Models\GameQuestion;
use App\Models\Room;
use App\Models\User;
use App\Services\DuelService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DuelController extends Controller
{
    public function start(string $roomCode): View|RedirectResponse
    {
        $room = Room::where('code', $roomCode)->firstOrFail();
        $user = $this->authorizeParticipant($room);

        if ($room->status === 'finished') {
            return redirect()->route('duel.results', $room->code);
        }

        if (! $room->player_one_ready || ! $room->player_two_ready || ! $room->questions()->exists()) {
            return redirect()->route('room.show', $room->code)
                ->withErrors(['Both players must be ready and questions must be generated before the duel can start.']);
        }

        $room->status = 'in_progress';
        $room->current_question_id ??= $room->questions()->orderBy('order_no')->value('id');
        $room->save();

        RoomUpdated::dispatch($room->fresh(), 'duel_started');

        return view('duel.index', [
            'room' => $room,
            'user' => $user,
        ]);
    }

    public function state(string $roomCode): JsonResponse
    {
        $room = Room::where('code', $roomCode)->firstOrFail();
        $user = $this->authorizeParticipant($room);

        // Optimized: Cache state for 1 second to reduce database queries during polling
        $state = Cache::remember("room:{$roomCode}:state", 1, function () use ($room, $user) {
            return $this->buildStatePayload($room, $user);
        });

        return response()->json($state);
    }

    public function answer(Request $request, string $roomCode, int $questionId): JsonResponse
    {
        $room = Room::where('code', $roomCode)->firstOrFail();
        $user = $this->authorizeParticipant($room);

        $question = GameQuestion::where('room_id', $room->id)->findOrFail($questionId);
        $validated = $request->validate([
            'answer' => ['required', 'string', 'max:255'],
            'response_ms' => ['nullable', 'integer', 'min:0', 'max:120000'],
        ]);

        $service = app(DuelService::class);
        $result = $service->processAnswer(
            $room,
            $question,
            $user,
            $validated['answer'],
            $validated['response_ms'] ?? null,
        );

        if (! isset($result['error'])) {
            RoomUpdated::dispatch($room->fresh(), 'answer_submitted');
        }

        return response()->json([
            'result' => $result,
            'state' => $this->buildStatePayload($room->fresh(), $user),
        ]);
    }

    public function results(string $roomCode): View
    {
        $room = Room::where('code', $roomCode)->firstOrFail();
        $this->authorizeParticipant($room);

        $questions = $room->questions()->with('answers.user')->orderBy('order_no')->get();

        return view('duel.results', compact('room', 'questions'));
    }

    public function rematch(string $roomCode): RedirectResponse
    {
        $room = Room::where('code', $roomCode)->firstOrFail();
        $this->authorizeParticipant($room);

        if ($room->status !== 'finished') {
            return redirect()->route('duel.results', $room->code)
                ->withErrors(['Rematch is only available after a finished duel.']);
        }

        DB::transaction(function () use ($room) {
            $room->answers()->delete();

            $firstQuestionId = $room->questions()->orderBy('order_no')->value('id');

            $room->update([
                'status' => 'ready',
                'player_one_hp' => 100,
                'player_two_hp' => 100,
                'player_one_ready' => false,
                'player_two_ready' => false,
                'current_question_id' => $firstQuestionId,
                'winner_id' => null,
            ]);
        });

        RoomUpdated::dispatch($room->fresh(), 'rematch');

        return redirect()->route('room.show', $room->code);
    }

    private function authorizeParticipant(Room $room): User
    {
        $user = Auth::user();

        if (! in_array($user->id, [$room->player_one_id, $room->player_two_id], true)) {
            abort(403, 'You are not part of this duel.');
        }

        return $user;
    }

    private function buildStatePayload(Room $room, User $user): array
    {
        // Optimized: Eager load relationships in a single query
        $room->load(['playerOne', 'playerTwo', 'winner']);

        $question = null;
        $myAnswer = null;
        $totalQuestions = 0;

        if ($room->current_question_id) {
            // Single query with eager loading for answers
            $question = GameQuestion::with(['answers' => function ($query) use ($user) {
                $query->select('id', 'game_question_id', 'user_id', 'answer_text', 'is_correct');
            }])->where('room_id', $room->id)->find($room->current_question_id);

            // Find current user's answer efficiently
            foreach ($question->answers as $answer) {
                if ($answer->user_id === $user->id) {
                    $myAnswer = $answer;
                    break;
                }
            }
        }

        // Optimized: Use cached count or single query
        $totalQuestions = Cache::remember("room:{$room->id}:question_count", 5, function () use ($room) {
            return $room->questions()->count();
        });

        return [
            'status' => $room->status,
            'room' => [
                'code' => $room->code,
                'playerOne' => [
                    'id' => $room->playerOne?->id,
                    'name' => $room->playerOne?->name,
                    'character' => $room->playerOne?->character_name,
                    'hp' => $room->player_one_hp,
                ],
                'playerTwo' => [
                    'id' => $room->playerTwo?->id,
                    'name' => $room->playerTwo?->name,
                    'character' => $room->playerTwo?->character_name,
                    'hp' => $room->player_two_hp,
                ],
            ],
            'progress' => [
                'current' => $question?->order_no,
                'total' => $totalQuestions,
            ],
            'currentQuestion' => $question ? [
                'id' => $question->id,
                'question' => $question->question,
                'type' => $question->type,
                'choices' => $question->choices,
                'order' => $question->order_no,
                'answeredPlayerIds' => $question->answers->pluck('user_id')->values()->all(),
                'myAnswer' => $myAnswer ? [
                    'answer_text' => $myAnswer->answer_text,
                    'is_correct' => (bool) $myAnswer->is_correct,
                ] : null,
            ] : null,
            'canAnswer' => $room->status === 'in_progress' && $question && ! $myAnswer,
            'winner' => $room->winner ? [
                'id' => $room->winner->id,
                'name' => $room->winner->name,
            ] : null,
            'isDraw' => $room->status === 'finished' && ! $room->winner_id,
            'resultsUrl' => route('duel.results', $room->code),
        ];
    }
}
