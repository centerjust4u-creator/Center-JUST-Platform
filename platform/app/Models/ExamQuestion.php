<?php

namespace App\Models;

use App\Enums\QuestionType;
use App\Exams\Wording;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Arr;

/** A question in an exam. From publication on it carries its own copy of the question, which never changes. */
class ExamQuestion extends Model
{
    use HasUuids;

    public const SHORT_ANSWER_LENGTH = 500;

    public const ESSAY_LENGTH = 30000;

    protected $guarded = [];

    protected $attributes = ['exam_rule_id' => null, 'position' => 0, 'type' => null, 'content' => null];

    protected function casts(): array
    {
        return ['type' => QuestionType::class, 'content' => 'array', 'marks' => 'float'];
    }

    protected static function booted(): void
    {
        static::saving(fn (self $question) => $question->exam->mustBeDraft());
        static::deleting(fn (self $question) => $question->exam->mustBeDraft());
    }

    /** Takes the copy. */
    public function freeze(): self
    {
        return $this->fill(['type' => $this->question->type, 'content' => $this->question->snapshot()]);
    }

    public function wording(string $field = 'text'): ?string
    {
        return Wording::of($this->content, $field);
    }

    /** The names of the choices, in the order one student will see them. @return list<string>|null */
    public function optionOrder(bool $shuffle): ?array
    {
        if ($this->type === QuestionType::Matching) {
            // In their own order the matches would give the answer away.
            return Arr::shuffle(array_column($this->content['matches'], 'id'));
        }
        $options = array_column($this->content['options'] ?? [], 'id');

        return $options === [] ? null : ($shuffle && $this->type !== QuestionType::TrueFalse ? Arr::shuffle($options) : $options);
    }

    /** What the student sent, reduced to an answer this question can have. Empty answers become null. */
    public function clean(mixed $response): string|array|null
    {
        $options = array_column($this->content['options'] ?? [], 'id');

        return match ($this->type) {
            QuestionType::MultipleChoice, QuestionType::TrueFalse => in_array($response, $options, true) ? $response : null,
            QuestionType::MultipleSelect => array_values(array_intersect($options, array_filter((array) $response, is_string(...)))) ?: null,
            QuestionType::ShortAnswer => $this->cleanText($response, self::SHORT_ANSWER_LENGTH),
            QuestionType::Essay => $this->cleanText($response, self::ESSAY_LENGTH),
            QuestionType::Matching => $this->cleanPairs($response),
        };
    }

    private function cleanText(mixed $response, int $length): ?string
    {
        return is_string($response) && trim($response) !== '' ? mb_substr(trim(str_replace("\r\n", "\n", $response)), 0, $length) : null;
    }

    /** @return array<string, string>|null */
    private function cleanPairs(mixed $response): ?array
    {
        $matches = array_column($this->content['matches'], 'id');
        $chosen = array_filter(Arr::only(is_array($response) ? $response : [], array_column($this->content['pairs'], 'id')), fn ($match) => in_array($match, $matches, true));

        return $chosen ?: null;
    }

    /** The marks for an answer, or null when a person has to decide. */
    public function marksFor(string|array|null $response): ?float
    {
        if ($response === null) {
            return 0;
        }

        return match ($this->type) {
            QuestionType::Essay => null,
            // An answer that is not on the list may still be right, so it waits for the instructor.
            QuestionType::ShortAnswer => in_array(Wording::simplify($response), array_map(Wording::simplify(...), $this->content['accepted']), true) ? $this->marks : null,
            QuestionType::Matching => round($this->marks * $this->correctPairs($response) / count($this->content['pairs']), 2),
            default => collect($this->correctOptions())->sort()->values()->all() === collect((array) $response)->sort()->values()->all() ? $this->marks : 0,
        };
    }

    /** @return list<string> */
    private function correctOptions(): array
    {
        return array_column(array_filter($this->content['options'], fn (array $option) => $option['correct']), 'id');
    }

    /** @param array<string, string> $response */
    private function correctPairs(array $response): int
    {
        return count(array_filter($this->content['pairs'], fn (array $pair) => ($response[$pair['id']] ?? null) === $pair['match']));
    }

    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }

    public function rule(): BelongsTo
    {
        return $this->belongsTo(ExamRule::class, 'exam_rule_id');
    }
}
