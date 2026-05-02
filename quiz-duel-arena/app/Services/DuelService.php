<?php

namespace App\Services;

use App\Models\GameAnswer;
use App\Models\GameQuestion;
use App\Models\Room;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DuelService
{
    public function processAnswer(Room $room, GameQuestion $question, User $user, string $answerText, ?int $responseMs = null): array
    {
        return DB::transaction(function () use ($room, $question, $user, $answerText, $responseMs) {
            $lockedRoom = Room::query()->lockForUpdate()->findOrFail($room->id);

            if ($lockedRoom->status !== 'in_progress') {
                return ['error' => 'This duel is not accepting answers right now.'];
            }

            if ((int) $lockedRoom->current_question_id !== (int) $question->id) {
                return ['error' => 'This question is no longer active.'];
            }

            // Optimized: Use exists() instead of get() for faster existence check
            $alreadyAnswered = GameAnswer::query()
                ->where('game_question_id', $question->id)
                ->where('user_id', $user->id)
                ->exists();

            if ($alreadyAnswered) {
                return ['error' => 'You have already answered this question.'];
            }

            // Optimized: Use count() instead of get() to reduce memory usage
            $answerCount = GameAnswer::query()
                ->where('game_question_id', $question->id)
                ->lockForUpdate()
                ->count();

            $isCorrect = $this->normalize($answerText) === $this->normalize($question->correct_answer);
            $answeredFirst = $answerCount === 0;
            $damage = 0;
            $stun = false;

            // RPG-like abilities
            $class = $user->character_class;

            if ($isCorrect && $answeredFirst) {
                $baseDamage = $question->type === 'identification' ? 30 : 15;
                $damage = $baseDamage;
                // Scripter: +5 bonus for first correct
                if ($class === 'scripter') {
                    $damage += 5;
                }
                // Compiler: 20% chance for double damage
                if ($class === 'compiler' && random_int(1, 100) <= 20) {
                    $damage *= 2;
                }

                if ((int) $lockedRoom->player_one_id === (int) $user->id) {
                    $lockedRoom->player_two_hp = max(0, $lockedRoom->player_two_hp - $damage);
                } else {
                    $lockedRoom->player_one_hp = max(0, $lockedRoom->player_one_hp - $damage);
                }
            } elseif (! $isCorrect) {
                // Base incorrect damage
                $damage = 10;
                // Debugger: takes only half damage from incorrect
                if ($class === 'debugger') {
                    $damage = (int) ceil($damage / 2);
                }
                if ((int) $lockedRoom->player_one_id === (int) $user->id) {
                    $lockedRoom->player_one_hp = max(0, $lockedRoom->player_one_hp - $damage);
                } else {
                    $lockedRoom->player_two_hp = max(0, $lockedRoom->player_two_hp - $damage);
                }
                $stun = true;
            }

            GameAnswer::create([
                'room_id' => $lockedRoom->id,
                'game_question_id' => $question->id,
                'user_id' => $user->id,
                'answer_text' => $answerText,
                'is_correct' => $isCorrect,
                'answered_first' => $answeredFirst,
                'response_ms' => $responseMs,
            ]);

            $winner = $this->finalizeIfNeeded($lockedRoom, $question, $isCorrect);
            $lockedRoom->save();

            return [
                'correct' => $isCorrect,
                'damage' => $damage,
                'stun' => $stun,
                'winner' => $winner,
            ];
        });
    }

    private function finalizeIfNeeded(Room $room, GameQuestion $question, bool $isCorrect): ?int
    {
        if ($room->player_one_hp <= 0) {
            $room->winner_id = $room->player_two_id;
            $room->status = 'finished';
            $room->current_question_id = null;

            return $room->player_two_id;
        }

        if ($room->player_two_hp <= 0) {
            $room->winner_id = $room->player_one_id;
            $room->status = 'finished';
            $room->current_question_id = null;

            return $room->player_one_id;
        }

        $answersCount = GameAnswer::query()
            ->where('game_question_id', $question->id)
            ->count();

        if (! $isCorrect && $answersCount < 2) {
            return null;
        }

        $nextQuestionId = GameQuestion::query()
            ->where('room_id', $room->id)
            ->where('order_no', '>', $question->order_no)
            ->orderBy('order_no')
            ->value('id');

        if ($nextQuestionId) {
            $room->current_question_id = $nextQuestionId;

            return null;
        }

        $room->current_question_id = null;
        $room->status = 'finished';

        if ($room->player_one_hp > $room->player_two_hp) {
            $room->winner_id = $room->player_one_id;

            return $room->player_one_id;
        }

        if ($room->player_two_hp > $room->player_one_hp) {
            $room->winner_id = $room->player_two_id;

            return $room->player_two_id;
        }

        $room->winner_id = null;

        return null;
    }

    private function normalize(string $value): string
    {
        return mb_strtolower(trim(preg_replace('/\s+/', ' ', $value) ?? $value));
    }
}
