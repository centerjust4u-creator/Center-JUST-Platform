<?php

namespace App\Models;

use App\Enums\CourseStatus;
use App\Enums\Difficulty;
use App\Enums\Permission;
use App\Enums\QuestionType;
use App\Exams\Wording;
use App\Models\Concerns\RecordsChanges;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** A question in the bank. Exams use a frozen copy of it, so changing it here never changes a published exam. */
class Question extends Model
{
    use HasUuids, RecordsChanges;

    public const MAX_OPTIONS = 8;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['type' => QuestionType::class, 'difficulty' => Difficulty::class, 'status' => CourseStatus::class, 'marks' => 'float'];
    }

    /**
     * Saves a question with its choices and topics, or says what is wrong with it.
     *
     * @param  array<string, mixed>  $details
     * @param  list<array<string, mixed>>  $options
     * @param  list<string>  $topics
     */
    public function write(array $details, array $options, array $topics): self
    {
        $this->fill($details);
        $options = array_values($options);
        if ($problems = $this->problems($options)) {
            throw ValidationException::withMessages(['text_en' => $problems]);
        }

        return DB::transaction(function () use ($options, $topics) {
            $isNew = ! $this->exists;
            $this->save();
            // Only topics of the question's own chapter.
            $this->topics()->sync(Topic::whereKey($topics)->where('chapter_id', $this->chapter_id)->pluck('id'));

            $before = $this->options()->get()->map->line()->join("\n");
            $this->options()->delete();
            foreach ($options as $position => $option) {
                $this->options()->create([...$option, 'position' => $position]);
            }
            $after = $this->load('options')->options->map->line()->join("\n");
            if (! $isNew && $before !== $after) {
                AuditLog::record('updated', $this, ['options' => ['from' => $before, 'to' => $after]]);
            }

            return $this;
        });
    }

    /**
     * What still has to be corrected before the question can be used.
     *
     * @param  list<array<string, mixed>>  $options
     * @return list<string>
     */
    private function problems(array $options): array
    {
        $rows = collect($options)->map(fn (array $option) => ['text' => Wording::of($option, 'text'), 'match' => Wording::of($option, 'match'), 'correct' => (bool) ($option['is_correct'] ?? false)]);
        $correct = $rows->where('correct', true)->count();
        $repeated = $rows->map(fn (array $row) => trim((string) $row['text']))->duplicates()->isNotEmpty();
        $choices = $this->type->hasChoices();
        $lists = $choices || $this->type === QuestionType::Matching;

        return array_values(array_filter([
            blank(Wording::of($this, 'text')) ? __('Write the question in English, in Arabic, or in both.') : null,
            $lists && $rows->count() < 2 ? __('Add at least two choices.') : null,
            $rows->count() > self::MAX_OPTIONS && $lists ? __('A question can have at most :count choices.', ['count' => self::MAX_OPTIONS]) : null,
            $rows->contains(fn (array $row) => blank($row['text'])) ? __('Every choice needs a text in at least one language.') : null,
            $lists && $repeated ? __('Two choices are the same.') : null,
            $this->type === QuestionType::Matching && $rows->contains(fn (array $row) => blank($row['match'])) ? __('Every item needs its match.') : null,
            in_array($this->type, [QuestionType::MultipleChoice, QuestionType::TrueFalse], true) && $correct !== 1 ? __('Mark exactly one choice as correct.') : null,
            $this->type === QuestionType::MultipleSelect && $correct < 1 ? __('Mark at least one choice as correct.') : null,
        ]));
    }

    /** The two choices of a true or false question. @return list<array<string, mixed>> */
    public static function trueFalse(?bool $answer): array
    {
        return [
            ['text_en' => 'True', 'text_ar' => 'صحيح', 'is_correct' => $answer === true],
            ['text_en' => 'False', 'text_ar' => 'خطأ', 'is_correct' => $answer === false],
        ];
    }

    /** A new draft with the same content. */
    public function copy(User $by): self
    {
        $details = $this->only(['subject_id', 'academic_year_id', 'chapter_id', 'type', 'difficulty', 'marks', 'text_en', 'text_ar', 'explanation_en', 'explanation_ar']);
        $options = $this->options->map(fn (QuestionOption $option) => $option->only(['text_en', 'text_ar', 'match_en', 'match_ar', 'is_correct']))->all();

        return (new self)->write([...$details, 'status' => CourseStatus::Draft, 'created_by' => $by->getKey()], $options, $this->topics->modelKeys());
    }

    /**
     * The frozen copy for an exam. Its choices get new random names, because the real ones could give the answer away.
     *
     * @return array<string, mixed>
     */
    public function snapshot(): array
    {
        $content = $this->only(['text_en', 'text_ar', 'explanation_en', 'explanation_ar']);
        if ($this->type->hasChoices()) {
            $content['options'] = $this->options->map(fn (QuestionOption $option) => [
                'id' => Str::random(10), 'text_en' => $option->text_en, 'text_ar' => $option->text_ar, 'correct' => $option->is_correct,
            ])->all();
        }
        if ($this->type === QuestionType::ShortAnswer) {
            $content['accepted'] = $this->options->pluck('text_en')->all();
        }
        if ($this->type === QuestionType::Matching) {
            // Two items may share the same match, which is then offered once.
            $matches = $this->options->unique(fn (QuestionOption $option) => $option->match_en."\0".$option->match_ar)
                ->map(fn (QuestionOption $option) => ['id' => Str::random(10), 'text_en' => $option->match_en, 'text_ar' => $option->match_ar])->values();
            $content['matches'] = $matches->all();
            $content['pairs'] = $this->options->map(fn (QuestionOption $option) => [
                'id' => Str::random(10), 'text_en' => $option->text_en, 'text_ar' => $option->text_ar,
                'match' => $matches->first(fn (array $match) => $match['text_en'] === $option->match_en && $match['text_ar'] === $option->match_ar)['id'],
            ])->all();
        }

        return $content;
    }

    public function wording(string $field = 'text'): ?string
    {
        return Wording::of($this, $field);
    }

    /** Questions this person may see and change: all of them for administrators, those of their own subjects for instructors. */
    public function scopeManageableBy(Builder $query, User $user): void
    {
        if (! $user->can(Permission::ManageCourses)) {
            $query->whereIn('subject_id', Course::taughtBy($user)->select('subject_id'));
        }
    }

    /** Questions ready for an exam of this course. */
    public function scopeUsableIn(Builder $query, Course $course): void
    {
        $query->where('status', CourseStatus::Published)->where('subject_id', $course->subject_id)
            ->where(fn (Builder $query) => $query->whereNull('academic_year_id')->orWhere('academic_year_id', $course->academic_year_id));
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function chapter(): BelongsTo
    {
        return $this->belongsTo(Chapter::class);
    }

    public function topics(): BelongsToMany
    {
        return $this->belongsToMany(Topic::class, 'question_topics');
    }

    public function options(): HasMany
    {
        return $this->hasMany(QuestionOption::class)->orderBy('position');
    }

    public function examQuestions(): HasMany
    {
        return $this->hasMany(ExamQuestion::class);
    }
}
