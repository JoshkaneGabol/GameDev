<?php

namespace App\Services;

use App\Models\GameQuestion;
use App\Models\Room;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class GeminiService
{
    public function generateQuestions(Room $room): void
    {
        $questions = $this->requestGeminiQuestions($room);

        if ($questions->isEmpty()) {
            $questions = $this->buildFallbackQuestions($room);
        }

        foreach ($questions as $q) {
            GameQuestion::create([
                'room_id' => $room->id,
                'question' => $q['question'],
                'type' => $room->game_mode,
                'choices' => $q['choices'] ?? null,
                'correct_answer' => $q['answer'],
                'source_excerpt' => $q['source_excerpt'] ?? null,
                'order_no' => $q['order_no'],
            ]);
        }
    }

    private function requestGeminiQuestions(Room $room): Collection
    {
        $apiKey = config('services.gemini.api_key');

        if (! $apiKey) {
            return collect();
        }

        $prompt = <<<PROMPT
    You are an expert quizmaster AI for a real-time competitive duel game.
    Return valid JSON only with this exact shape:
    {"questions":[{"question":"...","answer":"...","choices":["..."],"source_excerpt":"..."}]}

    Rules:
    - Generate 10 unique, challenging, and contextually relevant questions.
    - Use only the provided study material for facts, but make the questions varied and interesting.
    - Avoid repeating question types or answers.
    - For multiple_choice, include exactly 4 plausible choices (one correct, three distractors) and randomize their order. The correct answer must be included.
    - For identification, set choices to null and ensure the answer is concise.
    - Do not include markdown fences or explanations in the output.
    - Questions should be clear, unambiguous, and test understanding, not just recall.
    - Prefer higher-order thinking (application, analysis) when possible.

    Mode: {$room->game_mode}
    Study material:
    {$room->source_text}
    PROMPT;

        $response = Http::timeout(25)
            ->post('https://generativelanguage.googleapis.com/v1beta/models/gemini-1.5-flash:generateContent?key='.$apiKey, [
                'contents' => [
                    [
                        'parts' => [
                            ['text' => $prompt],
                        ],
                    ],
                ],
            ]);

        if (! $response->successful()) {
            return collect();
        }

        $text = $response->json('candidates.0.content.parts.0.text');
        if (! is_string($text) || $text === '') {
            return collect();
        }

        $payload = json_decode(trim($text), true);
        if (! is_array($payload) || ! isset($payload['questions']) || ! is_array($payload['questions'])) {
            return collect();
        }

        return collect($payload['questions'])
            ->filter(fn ($question) => is_array($question) && ! empty($question['question']) && ! empty($question['answer']))
            ->values()
            ->take(10)
            ->map(function (array $question, int $index) use ($room) {
                $choices = $room->game_mode === 'multiple_choice'
                    ? collect($question['choices'] ?? [])->filter()->values()->take(4)->all()
                    : null;

                return [
                    'question' => trim((string) $question['question']),
                    'answer' => trim((string) $question['answer']),
                    'choices' => $choices,
                    'source_excerpt' => isset($question['source_excerpt']) ? trim((string) $question['source_excerpt']) : null,
                    'order_no' => $index + 1,
                ];
            });
    }

    private function buildFallbackQuestions(Room $room): Collection
    {
        $sentences = collect(preg_split('/(?<=[.!?])\s+/', preg_replace('/\s+/', ' ', strip_tags((string) $room->source_text)) ?: ''))
            ->map(fn ($sentence) => trim($sentence))
            ->filter(fn ($sentence) => mb_strlen($sentence) >= 50)
            ->values();

        $entries = $sentences
            ->map(function (string $sentence) {
                $answer = $this->pickKeyword($sentence);

                return $answer ? [
                    'sentence' => $sentence,
                    'answer' => $answer,
                ] : null;
            })
            ->filter()
            ->unique(fn (array $entry) => Str::lower($entry['answer']))
            ->take(10)
            ->values();

        if ($entries->isEmpty()) {
            $excerpt = Str::limit(trim((string) $room->source_text), 180, '...');

            return collect([
                [
                    'question' => 'What key phrase appears in this reviewer excerpt?',
                    'answer' => $excerpt,
                    'choices' => $room->game_mode === 'multiple_choice' ? [$excerpt, 'None of the above', 'Unknown', 'Not provided'] : null,
                    'source_excerpt' => $excerpt,
                    'order_no' => 1,
                ],
            ]);
        }

        $answerPool = $entries->pluck('answer')->all();

        return $entries->map(function (array $entry, int $index) use ($room, $answerPool) {
            $questionText = $this->buildQuestionText($entry['sentence'], $entry['answer']);

            return [
                'question' => $questionText,
                'answer' => $entry['answer'],
                'choices' => $room->game_mode === 'multiple_choice'
                    ? $this->buildChoices($entry['answer'], $answerPool)
                    : null,
                'source_excerpt' => $entry['sentence'],
                'order_no' => $index + 1,
            ];
        });
    }

    private function buildQuestionText(string $sentence, string $answer): string
    {
        $masked = preg_replace('/\b'.preg_quote($answer, '/').'\b/i', '_____', $sentence, 1);

        if (is_string($masked) && $masked !== $sentence) {
            return 'Fill in the missing term from the reviewer: '.$masked;
        }

        return 'Which key term best matches this reviewer excerpt: '.$sentence;
    }

    private function buildChoices(string $correctAnswer, array $answerPool): array
    {
        $distractors = collect($answerPool)
            ->reject(fn (string $answer) => Str::lower($answer) === Str::lower($correctAnswer))
            ->unique()
            ->shuffle()
            ->take(3)
            ->values();

        return $distractors
            ->push($correctAnswer)
            ->shuffle()
            ->values()
            ->all();
    }

    private function pickKeyword(string $sentence): ?string
    {
        preg_match_all('/\b[A-Za-z][A-Za-z0-9\-]{4,}\b/u', $sentence, $matches);

        $stopWords = [
            'their', 'there', 'which', 'would', 'could', 'should', 'about', 'after', 'before', 'because', 'while',
            'where', 'when', 'using', 'these', 'those', 'other', 'through', 'under', 'between', 'reviewer', 'question',
        ];

        return collect($matches[0] ?? [])
            ->reject(fn (string $word) => in_array(Str::lower($word), $stopWords, true))
            ->sortByDesc(fn (string $word) => mb_strlen($word))
            ->first();
    }
}
