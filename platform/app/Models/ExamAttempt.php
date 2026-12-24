<?php

namespace App\Models;

use App\Enums\AnswerReview;
use App\Enums\AttemptState;
use App\Enums\NoticeKind;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** One sitting of an exam by one student, and its result. All times are the server's. */
class ExamAttempt extends Model
{
    use HasUuids;

    /** Answers sent in the last second may arrive a little after the end. */
    public const GRACE_SECONDS = 10;

    protected $guarded = [];

    protected $attributes = ['submitted_at' => null, 'graded_at' => null, 'cancelled_at' => null, 'score' => null, 'percent' => null, 'passed' => null, 'feedback' => null, 'ended_by_time' => false];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime', 'deadline_at' => 'datetime', 'submitted_at' => 'datetime', 'graded_at' => 'datetime', 'cancelled_at' => 'datetime', 'result_announced_at' => 'datetime',
            'total_marks' => 'float', 'score' => 'float', 'percent' => 'float', 'passed' => 'boolean', 'ended_by_time' => 'boolean',
        ];
    }

    /** Begins an attempt, or gives back the one that is still running. */
    public static function start(Exam $exam, Student $student): self
    {
        return DB::transaction(function () use ($exam, $student) {
            // The student's row is locked, so two clicks or two devices cannot start two attempts.
            Student::whereKey($student->getKey())->lockForUpdate()->first();
            $exam = Exam::whereKey($exam->getKey())->sharedLock()->sole();
            $mine = $exam->attempts()->where('student_id', $student->getKey())->get();

            if ($running = $mine->first(fn (self $attempt) => $attempt->isRunning() && ! $attempt->timeIsOver())) {
                return $running;
            }
            if (! $exam->isOpen() || ! $student->canStudy($exam->course)) {
                throw ValidationException::withMessages(['exam' => __('This exam is not open for you now.')]);
            }
            if ($mine->whereNull('cancelled_at')->count() >= $exam->attempts_allowed) {
                throw ValidationException::withMessages(['exam' => __('You have used all your attempts.')]);
            }

            $paper = $exam->paper($exam->questions);
            $now = now()->startOfSecond();
            $attempt = $exam->attempts()->create([
                'student_id' => $student->getKey(), 'number' => $mine->max('number') + 1,
                'started_at' => $now, 'deadline_at' => $exam->deadlineFrom($now), 'total_marks' => $paper->sum('marks'),
            ]);
            $attempt->answers()->createMany($paper->map(fn (ExamQuestion $question, int $index) => [
                'exam_question_id' => $question->getKey(), 'position' => $index + 1, 'option_order' => $question->optionOrder($exam->shuffle_options),
            ])->all());

            return $attempt;
        });
    }

    /**
     * Keeps the answers of a running attempt.
     *
     * @param  array<string, mixed>  $answers  by answer id: "response" and "marked"
     * @return bool false when the attempt has ended
     */
    public function saveAnswers(array $answers): bool
    {
        return $this->locked(function () use ($answers) {
            if (! $this->isRunning() || $this->timeIsOver()) {
                return false;
            }
            $this->store($answers);

            return true;
        });
    }

    /**
     * Hands the paper in and marks what can be marked. A second call changes nothing.
     *
     * @param  array<string, mixed>  $answers  the last ones, which count only if they arrive in time
     */
    public function submit(array $answers = []): void
    {
        $this->locked(function () use ($answers) {
            if (! $this->isRunning()) {
                return;
            }
            if (! $this->timeIsOver()) {
                $this->store($answers);
            }
            foreach ($this->answers()->with('examQuestion')->get() as $answer) {
                $answer->update(['marks_awarded' => $answer->examQuestion->marksFor($answer->response)]);
            }
            $this->fill(['submitted_at' => min(now(), $this->deadline_at), 'ended_by_time' => now()->gte($this->deadline_at)]);
            $this->calculate();
        });
    }

    /**
     * Marks given by a person.
     *
     * @param  array<string, array{marks: float|int|string|null, feedback: ?string}>  $marks  by answer id
     */
    public function grade(array $marks, ?string $feedback, User $by): void
    {
        $this->locked(function () use ($marks, $feedback, $by) {
            if ($this->submitted_at === null || $this->cancelled_at !== null) {
                throw ValidationException::withMessages(['marks' => __('Only a handed-in exam can be marked.')]);
            }
            foreach ($this->answers()->with('examQuestion')->whereKey(array_filter(array_keys($marks), Str::isUuid(...)))->get() as $answer) {
                ['marks' => $given, 'feedback' => $comment] = $marks[$answer->id];
                $given = blank($given) ? null : round((float) $given, 2);
                if ($given !== null && ($given < 0 || $given > $answer->examQuestion->marks)) {
                    throw ValidationException::withMessages(['marks' => __('The marks must be between 0 and :max.', ['max' => $answer->examQuestion->marks])]);
                }
                $before = $answer->marks_awarded;
                $answer->fill(['marks_awarded' => $given ?? $before, 'feedback' => $comment]);
                if (! $answer->isDirty()) {
                    continue;
                }
                $answer->save();
                if ($answer->marks_awarded !== null) {
                    $answer->gradings()->create(['graded_by' => $by->getKey(), 'marks_before' => $before, 'marks' => $answer->marks_awarded, 'feedback' => $comment]);
                }
            }
            $this->feedback = $feedback;
            $this->calculate();
        });
    }

    /** Takes the attempt out of the count, so that the student may try again. Everything in it is kept. */
    public function cancel(User $by): void
    {
        $this->locked(function () use ($by) {
            if ($this->cancelled_at === null) {
                $this->update(['cancelled_at' => now(), 'cancelled_by' => $by->getKey()]);
                AuditLog::record('attempt-cancelled', $this);
            }
        });
    }

    /** Hands in every paper whose time is over, also when the student has closed the page. Runs every minute. */
    public static function submitExpired(): void
    {
        self::running()->where('deadline_at', '<', now()->subSeconds(self::GRACE_SECONDS))->get()->each->submit();
    }

    /** Tells students that a result is out, once for each paper. Runs every minute, so it does not matter how the result came out. */
    public static function announceResults(): void
    {
        self::released()->whereNull('result_announced_at')->with(['exam.course', 'student.user'])->limit(200)->get()->each(function (self $attempt) {
            // Counted by the database, so that two runs at the same moment cannot both tell the student.
            if (! self::whereKey($attempt->getKey())->whereNull('result_announced_at')->update(['result_announced_at' => now()])) {
                return;
            }
            // Whoever handed in a paper that was marked at once has the result on the screen already.
            $seen = $attempt->exam->release_automatically && ! $attempt->ended_by_time && $attempt->graded_at->diffInSeconds($attempt->submitted_at, true) < 5;
            if (! $seen) {
                Notice::tell($attempt->student->user, NoticeKind::ResultReleased, ['exam' => $attempt->exam, 'course' => $attempt->exam->course], route('learn.attempt', $attempt, false), email: true);
            }
        });
    }

    private function locked(\Closure $change): mixed
    {
        return DB::transaction(function () use ($change) {
            $this->setRawAttributes(self::whereKey($this->getKey())->lockForUpdate()->sole()->getAttributes(), true);

            return $change();
        });
    }

    /** @param array<string, mixed> $answers */
    private function store(array $answers): void
    {
        foreach ($this->answers()->with('examQuestion')->whereKey(array_filter(array_keys($answers), Str::isUuid(...)))->get() as $answer) {
            $sent = (array) $answers[$answer->id];
            $answer->update([
                'response' => $answer->examQuestion->clean($sent['response'] ?? null),
                'marked_for_review' => filter_var($sent['marked'] ?? false, FILTER_VALIDATE_BOOLEAN),
            ]);
        }
    }

    private function calculate(): void
    {
        $marks = $this->answers()->pluck('marks_awarded');
        $complete = ! $marks->containsStrict(null);
        $score = $complete ? round((float) $marks->sum(), 2) : null;
        $percent = $complete ? ($this->total_marks > 0 ? 100 * $score / $this->total_marks : 0) : null;
        $this->fill([
            'score' => $score, 'percent' => $complete ? round($percent, 2) : null,
            // Compared before rounding, so that 49.999 does not pass as 50.
            'passed' => $complete ? $percent + 1e-9 >= $this->exam->pass_percent : null,
            'graded_at' => $complete ? ($this->graded_at ?? now()) : null,
        ])->save();
    }

    public function scopeRunning(Builder $query): void
    {
        $query->whereNull('submitted_at')->whereNull('cancelled_at');
    }

    public function scopeCounted(Builder $query): void
    {
        $query->whereNull($this->qualifyColumn('cancelled_at'));
    }

    public function scopeWaitingForMarks(Builder $query): void
    {
        $query->counted()->whereNotNull('submitted_at')->whereNull('graded_at');
    }

    public function scopeMarked(Builder $query): void
    {
        $query->counted()->whereNotNull($this->qualifyColumn('graded_at'));
    }

    /** Results the students may see. */
    public function scopeReleased(Builder $query): void
    {
        $query->marked()->whereHas('exam', fn (Builder $query) => $query->where('release_automatically', true)->orWhereNotNull('results_published_at'));
    }

    public function isReleased(): bool
    {
        return $this->graded_at !== null && $this->cancelled_at === null && ($this->exam->release_automatically || $this->exam->results_published_at !== null);
    }

    /** Whether the student may see the correct answers of this paper. */
    public function showsAnswers(): bool
    {
        return $this->isReleased() && match ($this->exam->review) {
            AnswerReview::Never => false,
            AnswerReview::AfterClose => (bool) $this->exam->closes_at?->copy()->addSeconds(self::GRACE_SECONDS)->isPast(),
            AnswerReview::WithResult => true,
        };
    }

    public function isRunning(): bool
    {
        return $this->submitted_at === null && $this->cancelled_at === null;
    }

    public function timeIsOver(): bool
    {
        return now()->gt($this->deadline_at->copy()->addSeconds(self::GRACE_SECONDS));
    }

    public function secondsLeft(): int
    {
        return max(0, (int) ceil(now()->diffInSeconds($this->deadline_at)));
    }

    public function state(): AttemptState
    {
        return match (true) {
            $this->cancelled_at !== null => AttemptState::Cancelled,
            $this->submitted_at === null => AttemptState::InProgress,
            $this->graded_at === null => AttemptState::WaitingForMarks,
            default => AttemptState::Marked,
        };
    }

    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function answers(): HasMany
    {
        return $this->hasMany(StudentAnswer::class)->orderBy('position');
    }
}
