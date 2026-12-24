<?php

namespace App\Models;

use App\Enums\QuestionType;
use App\Exams\Wording;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** One question of a student's paper, with the answer and its marks. */
class StudentAnswer extends Model
{
    use HasUuids;

    protected $guarded = [];

    protected $attributes = ['response' => null, 'marked_for_review' => false, 'marks_awarded' => null, 'feedback' => null];

    protected function casts(): array
    {
        return ['option_order' => 'array', 'response' => 'array', 'marked_for_review' => 'boolean', 'marks_awarded' => 'float'];
    }

    /**
     * The choices, or the matches, in this student's order and without saying which is correct.
     *
     * @return list<array{id: string, text: string}>
     */
    public function choices(): array
    {
        $content = $this->examQuestion->content;
        $all = collect($content['matches'] ?? $content['options'] ?? [])->keyBy('id');

        return collect($this->option_order)->map(fn (string $id) => ['id' => $id, 'text' => Wording::of($all[$id], 'text')])->all();
    }

    /** The items to match. @return list<array{id: string, text: string}> */
    public function items(): array
    {
        return array_map(fn (array $pair) => ['id' => $pair['id'], 'text' => Wording::of($pair, 'text')], $this->examQuestion->content['pairs'] ?? []);
    }

    /**
     * The answer beside the correct one, for the instructor and for a released review.
     *
     * @return list<array{text: string, chosen: bool, correct: bool}>
     */
    public function comparison(): array
    {
        $content = $this->examQuestion->content;
        if ($this->examQuestion->type === QuestionType::Matching) {
            $matches = collect($content['matches'])->mapWithKeys(fn (array $match) => [$match['id'] => Wording::of($match, 'text')]);

            return array_map(fn (array $pair) => [
                'text' => Wording::of($pair, 'text'), 'given' => $matches[$this->response[$pair['id']] ?? ''] ?? null, 'expected' => $matches[$pair['match']],
                'chosen' => isset($this->response[$pair['id']]), 'correct' => ($this->response[$pair['id']] ?? null) === $pair['match'],
            ], $content['pairs']);
        }
        $options = collect($content['options'] ?? [])->keyBy('id');

        return collect($this->option_order)->map(fn (string $id) => [
            'text' => Wording::of($options[$id], 'text'), 'chosen' => in_array($id, (array) $this->response, true), 'correct' => $options[$id]['correct'],
        ])->all();
    }

    public function isFullyCorrect(): bool
    {
        return $this->marks_awarded !== null && $this->marks_awarded >= $this->examQuestion->marks;
    }

    public function attempt(): BelongsTo
    {
        return $this->belongsTo(ExamAttempt::class, 'exam_attempt_id');
    }

    public function examQuestion(): BelongsTo
    {
        return $this->belongsTo(ExamQuestion::class);
    }

    public function gradings(): HasMany
    {
        return $this->hasMany(GradingRecord::class)->latest('created_at');
    }
}
