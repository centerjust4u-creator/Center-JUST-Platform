<?php

namespace App\Models;

use App\Enums\CourseStatus;
use App\Enums\Difficulty;
use App\Enums\QuestionType;
use App\Models\Concerns\HasPosition;
use App\Models\Concerns\RecordsChanges;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** How many questions of which kind an exam draws, and the marks for each. */
class ExamRule extends Model
{
    use HasPosition, HasUuids, RecordsChanges;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['difficulty' => Difficulty::class, 'type' => QuestionType::class, 'marks' => 'float', 'count' => 'integer'];
    }

    protected static function booted(): void
    {
        static::saving(fn (self $rule) => $rule->exam->mustBeDraft());
        static::deleting(fn (self $rule) => $rule->exam->mustBeDraft());
    }

    /** Before a chapter or topic is deleted. Without this, "10 questions of this topic" would silently become "10 questions of any topic". */
    public static function deleteOfDrafts(string $column, string $id): void
    {
        self::where($column, $id)->whereRelation('exam', 'status', CourseStatus::Draft)->with('exam')->get()->each->delete();
    }

    /** The questions in the bank that fit this rule now. */
    public function pool(): Builder
    {
        return Question::usableIn($this->exam->course)
            ->when($this->chapter_id, fn (Builder $query, string $id) => $query->where('chapter_id', $id))
            ->when($this->topic_id, fn (Builder $query, string $id) => $query->whereHas('topics', fn (Builder $query) => $query->whereKey($id)))
            ->when($this->difficulty, fn (Builder $query, Difficulty $difficulty) => $query->where('difficulty', $difficulty))
            ->when($this->type, fn (Builder $query, QuestionType $type) => $query->where('type', $type));
    }

    /** Such as "Contracts · Offer · Easy". */
    public function label(): string
    {
        return collect([$this->chapter?->text('name'), $this->topic?->text('name'), $this->difficulty?->getLabel(), $this->type?->getLabel()])
            ->filter()->join(' · ') ?: __('Any question of the subject');
    }

    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }

    public function chapter(): BelongsTo
    {
        return $this->belongsTo(Chapter::class);
    }

    public function topic(): BelongsTo
    {
        return $this->belongsTo(Topic::class);
    }
}
