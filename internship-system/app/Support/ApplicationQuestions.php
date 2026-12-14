<?php
/* Module owner: Leow Wei Lun. Module: M3 Applications and Placements. */

namespace App\Support;

use App\Validation\ValidationException;
use App\Validation\Validator;

final class ApplicationQuestions
{
    public const LIMIT = 5;

    public static function questions(?string $stored): array
    {
        if (blank($stored)) {
            return [];
        }
        $decoded = json_decode($stored, true);

        $items = is_array($decoded) && ($decoded['type'] ?? null) === 'application_questions'
            && ($decoded['version'] ?? null) === 1 ? ($decoded['items'] ?? null) : null;

        return is_array($items) && array_is_list($items)
            && collect($items)->every(fn ($question) => is_string($question)) ? $items : [$stored];
    }

    public static function pack(array $data): ?string
    {
        Validator::make($data, self::rules())->validate();
        $questions = array_key_exists('application_questions', $data) ? (blank($data['application_questions']) ? [] : $data['application_questions'])
            : (filled($data['application_question'] ?? null) ? [$data['application_question']] : []);
        $questions = array_values(array_filter(array_map('trim', $questions), fn ($value) => $value !== ''));

        return match (count($questions)) {
            0 => null,
            1 => $questions[0],
            default => json_encode(['type' => 'application_questions', 'version' => 1, 'items' => $questions], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
        };
    }

    public static function rules(): array
    {
        return [
            'application_question' => ['nullable', 'string', 'max:500', 'prohibits:application_questions'],
            'application_questions' => ['nullable', 'array', 'list', 'max:'.self::LIMIT],
            'application_questions.*' => ['nullable', 'string', 'max:500'],
        ];
    }

    public static function answer(?string $storedQuestions, array $data): ?string
    {
        $questions = self::questions($storedQuestions);
        if (! $questions) {
            return null;
        }
        $answers = $data['application_answers'] ?? (count($questions) === 1 ? [$data['application_answer'] ?? null] : []);
        if (! is_array($answers) || ! array_is_list($answers) || count($answers) !== count($questions)) {
            throw ValidationException::withMessages(['application_answers' => 'Answer each application question before submitting.']);
        }
        $pairs = [];
        foreach ($questions as $index => $question) {
            Validator::make(['application_answer' => $answers[$index]], [
                'application_answer' => ['required', 'string', 'max:4000'],
            ], ['application_answer.required' => 'Answer application question '.($index + 1).'.'])->validate();
            $pairs[] = ['question' => $question, 'answer' => trim($answers[$index])];
        }
        $packed = count($pairs) === 1 ? $pairs[0]['answer'] : json_encode(['type' => 'application_answers', 'version' => 1, 'items' => $pairs], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        if (strlen($packed) > 60000) {
            throw ValidationException::withMessages(['application_answers' => 'Shorten your application answers before submitting.']);
        }

        return $packed;
    }

    public static function responses(?string $storedQuestions, ?string $storedAnswers): array
    {
        if (blank($storedAnswers)) {
            return [];
        }
        $decoded = json_decode($storedAnswers, true);
        $items = is_array($decoded) && ($decoded['type'] ?? null) === 'application_answers'
            && ($decoded['version'] ?? null) === 1 ? ($decoded['items'] ?? null) : null;
        if (is_array($items) && array_is_list($items) && collect($items)->every(fn ($pair) =>
            is_array($pair) && is_string($pair['question'] ?? null) && is_string($pair['answer'] ?? null))) {
            return $items;
        }

        return [['question' => self::questions($storedQuestions)[0] ?? 'Application answer', 'answer' => $storedAnswers]];
    }
}
