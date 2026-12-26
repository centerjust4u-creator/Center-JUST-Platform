<?php

namespace App\Models;

use App\Enums\AnswerReview;
use App\Enums\CourseStatus;
use App\Enums\QuestionSelection;
use App\Models\Concerns\Bilingual;
use App\Models\Concerns\RecordsChanges;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use LogicException;

class Exam extends Model
{
    use Bilingual, HasUuids, RecordsChanges;

    /** What a published exam can no longer change, because students may already have answered it. */
    public const LOCKED = ['course_id', 'duration_minutes', 'pass_percent', 'selection', 'draw_for_each', 'shuffle_questions', 'shuffle_options'];

    protected $guarded = [];

    protected $attributes = [
        'attempts_allowed' => 1, 'pass_percent' => 50, 'selection' => 'manual', 'draw_for_each' => true, 'shuffle_questions' => true, 'shuffle_options' => true,
        'release_automatically' => false, 'review' => 'after-close', 'status' => 'draft', 'opens_at' => null, 'closes_at' => null, 'results_published_at' => null,
        'is_quiz' => false,
    ];

    protected function casts(): array
    {
        return [
            'selection' => QuestionSelection::class, 'review' => AnswerReview::class, 'status' => CourseStatus::class,
            'opens_at' => 'datetime', 'closes_at' => 'datetime', 'results_published_at' => 'datetime',
            'draw_for_each' => 'boolean', 'shuffle_questions' => 'boolean', 'shuffle_options' => 'boolean', 'release_automatically' => 'boolean',
            'is_quiz' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (self $exam) {
            if ($exam->getRawOriginal('status') !== CourseStatus::Draft->value && $exam->isDirty(self::LOCKED)) {
                throw new LogicException('A published exam cannot change these settings.');
            }
        });
        static::deleting(function (self $exam) {
            $exam->mustBeDraft();
            if ($exam->attempts()->exists()) {
                throw new LogicException('An exam that a student has started is kept.');
            }
            $exam->questions()->delete();
            $exam->rules()->delete();
        });
        static::updated(function (self $exam) {
            if ($exam->wasChanged('closes_at')) {
                $exam->attempts()->running()->get()->each(fn (ExamAttempt $attempt) => $attempt->update(['deadline_at' => $exam->deadlineFrom($attempt->started_at)]));
            }
        });
    }

    public function mustBeDraft(): void
    {
        if ($this->status !== CourseStatus::Draft) {
            throw new LogicException('The questions of a published exam cannot change.');
        }
    }

    public function scopePublished(Builder $query): void
    {
        $query->where($this->qualifyColumn('status'), CourseStatus::Published);
    }

    public function hasClosed(): bool
    {
        return $this->closes_at !== null && $this->closes_at->lte(now());
    }

    /** Whether an attempt can begin at this moment. */
    public function isOpen(): bool
    {
        return $this->status === CourseStatus::Published && ! $this->opens_at?->isFuture() && ! $this->hasClosed();
    }

    /** The full time, or less when the exam closes earlier. */
    public function deadlineFrom(CarbonInterface $start): CarbonInterface
    {
        $end = $start->copy()->addMinutes($this->duration_minutes);

        return $this->closes_at?->lt($end) ? $this->closes_at->copy() : $end;
    }

    /** The marks of one paper. */
    public function totalMarks(): float
    {
        return (float) ($this->selection === QuestionSelection::Random
            ? $this->rules->sum(fn (ExamRule $rule) => $rule->count * $rule->marks)
            : $this->questions->sum('marks'));
    }

    /** The questions of one paper. */
    public function questionCount(): int
    {
        return (int) ($this->selection === QuestionSelection::Random ? $this->rules->sum('count') : $this->questions->count());
    }

    /** Freezes the questions and lets students see the exam. */
    public function publish(): void
    {
        DB::transaction(function () {
            $exam = self::whereKey($this->getKey())->lockForUpdate()->sole();
            $exam->mustBeDraft();
            if ($exam->hasClosed()) {
                throw ValidationException::withMessages(['closes_at' => __('The closing time has already passed. Choose a later one.')]);
            }
            $exam->frozenQuestions()->each->save();
            $exam->update(['status' => CourseStatus::Published]);
        });
        $this->refresh();
    }

    /**
     * The questions with their copies, not saved yet. Also used for the preview of a draft.
     *
     * @return Collection<int, ExamQuestion>
     */
    public function frozenQuestions(): Collection
    {
        if ($this->selection === QuestionSelection::Random) {
            return $this->drawPools();
        }
        $questions = $this->questions()->with(['question.options'])->get();
        if ($questions->isEmpty()) {
            throw ValidationException::withMessages(['questions' => __('Add at least one question first.')]);
        }

        return $questions->each(fn (ExamQuestion $question) => $question->setRelation('exam', $this)->freeze());
    }

    /**
     * Gives each rule its own questions, so that no paper can hold the same question twice.
     *
     * @return Collection<int, ExamQuestion>
     */
    private function drawPools(): Collection
    {
        $rules = $this->rules()->get()->each->setRelation('exam', $this);
        if ($rules->isEmpty()) {
            throw ValidationException::withMessages(['rules' => __('Say which questions to draw first.')]);
        }
        $pools = $rules->mapWithKeys(fn (ExamRule $rule) => [$rule->id => $rule->pool()->pluck('id')->shuffle()]);
        $uses = $pools->flatten()->countBy();
        $owner = [];
        // The rule with the fewest questions chooses first, and prefers questions that no other rule could use.
        foreach ($rules->sortBy(fn (ExamRule $rule) => $pools[$rule->id]->count() - $rule->count) as $rule) {
            $free = $pools[$rule->id]->reject(fn (string $id) => isset($owner[$id]))->sortBy(fn (string $id) => $uses[$id]);
            if ($free->count() < $rule->count) {
                throw ValidationException::withMessages(['rules' => __('There are not enough published questions for ":rule": :count needed, :found found.', [
                    'rule' => $rule->label(), 'count' => $rule->count, 'found' => $free->count(),
                ])]);
            }
            foreach ($free->take($rule->count) as $id) {
                $owner[$id] = $rule->id;
            }
        }
        if ($this->draw_for_each) {
            // What is left makes the draw larger, so that students get different papers.
            foreach ($pools->flatten()->unique()->reject(fn (string $id) => isset($owner[$id])) as $id) {
                $owner[$id] = $pools->filter(fn (Collection $pool) => $pool->contains($id))->keys()->random();
            }
        }
        $bank = Question::whereKey(array_keys($owner))->with('options')->get()->keyBy('id');

        return $rules->flatMap(fn (ExamRule $rule) => collect(array_keys($owner, $rule->id, true))->map(function (string $id) use ($rule, $bank) {
            $question = new ExamQuestion(['exam_id' => $this->id, 'question_id' => $id, 'exam_rule_id' => $rule->id, 'marks' => $rule->marks, 'position' => $rule->position]);

            return $question->setRelation('exam', $this)->setRelation('question', $bank[$id])->freeze();
        }))->values();
    }

    /**
     * One student's paper, in the order they will see it.
     *
     * @param  Collection<int, ExamQuestion>  $questions
     * @return Collection<int, ExamQuestion>
     */
    public function paper(Collection $questions): Collection
    {
        if ($this->selection === QuestionSelection::Random) {
            $questions = $this->rules->flatMap(fn (ExamRule $rule) => $questions->where('exam_rule_id', $rule->id)->random($rule->count));
        }

        return ($this->shuffle_questions ? $questions->shuffle() : $questions)->values();
    }

    /** Opens the exam for changes again. Only while no student has started it. */
    public function backToDraft(): void
    {
        DB::transaction(function () {
            $exam = self::whereKey($this->getKey())->lockForUpdate()->sole();
            if ($exam->attempts()->exists()) {
                throw ValidationException::withMessages(['status' => __('A student has already started this exam, so its questions can no longer change.')]);
            }
            $exam->update(['status' => CourseStatus::Draft, 'results_published_at' => null]);
            // Drawn questions are drawn again at the next publication.
            $exam->questions()->whereNotNull('exam_rule_id')->delete();
            $exam->questions()->update(['type' => null, 'content' => null]);
        });
        $this->refresh();
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function questions(): HasMany
    {
        return $this->hasMany(ExamQuestion::class)->orderBy('position');
    }

    public function rules(): HasMany
    {
        return $this->hasMany(ExamRule::class)->orderBy('position');
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(ExamAttempt::class);
    }
}
