<?php

namespace App\Models;

use App\Enums\AccessState;
use App\Enums\CourseStatus;
use App\Models\Concerns\RecordsChanges;
use App\Notifications\CourseAccessGiven;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** A student's place in a course. The subscriptions say when it is open. */
class Enrollment extends Model
{
    use HasUuids, RecordsChanges;

    protected $guarded = [];

    /** Opens a course for a student and tells them by email. The last day is included; no last day means no end. */
    public static function give(Student $student, Course $course, CarbonInterface $from, ?CarbonInterface $until, User $by): self
    {
        $enrollment = DB::transaction(function () use ($student, $course, $from, $until, $by) {
            // The student's row is locked so that two clicks cannot open the course twice.
            Student::whereKey($student->getKey())->lockForUpdate()->first();
            $enrollment = self::firstOrCreate(['student_id' => $student->getKey(), 'course_id' => $course->getKey()]);
            if (in_array($enrollment->load('subscriptions')->state(), [AccessState::Active, AccessState::Upcoming], true)) {
                throw ValidationException::withMessages(['course_id' => __('This student already has this course. Use "Extend" to give more time.')]);
            }
            $enrollment->addPeriod($from, $until, $by);

            return $enrollment;
        });
        $student->user->notify(new CourseAccessGiven($enrollment));

        return $enrollment;
    }

    /** Adds a period after the present one, or from today if it has ended. */
    public function extend(CarbonInterface $until, User $by): void
    {
        DB::transaction(function () use ($until, $by) {
            self::whereKey($this->getKey())->lockForUpdate()->first();
            $lastDay = $this->load('subscriptions')->lastDay();
            $from = $lastDay?->gte(Subscription::today()) ? $lastDay->addDay() : Subscription::today();
            if (($this->isOpen() && $lastDay === null) || $until->lt($from)) {
                throw ValidationException::withMessages(['ends_on' => __('Choose a later date than the present last day.')]);
            }
            $this->addPeriod($from, $until, $by);
        });
    }

    /** Closes the course for the student from now on. Progress and earlier periods are kept. */
    public function stop(User $by): void
    {
        DB::transaction(fn () => $this->load('subscriptions')->subscriptions
            ->filter(fn (Subscription $period) => $period->stopped_at === null && ! $period->hasEnded())
            ->each->update(['stopped_at' => now(), 'stopped_by' => $by->getKey()]));
        $this->load('subscriptions');
    }

    private function addPeriod(CarbonInterface $from, ?CarbonInterface $until, User $by): void
    {
        $this->subscriptions()->create([
            'starts_on' => $from->toDateString(), 'ends_on' => $until?->toDateString(), 'given_by' => $by->getKey(),
        ]);
        $this->load('subscriptions');
    }

    public function scopeActive(Builder $query): void
    {
        $query->whereHas('subscriptions', fn (Builder $query) => $query->current());
    }

    /** Enrollments that let the student in: access is current and the course has not gone back to draft. */
    public function scopeOpen(Builder $query): void
    {
        $query->active()->whereRelation('course', 'status', '!=', CourseStatus::Draft);
    }

    /** Adds lectures_total, lectures_done and last_activity_at. */
    public function scopeWithProgress(Builder $query): void
    {
        $query->addSelect([
            'lectures_total' => Lecture::published()->selectRaw('count(*)')->whereColumn('lectures.course_id', 'enrollments.course_id'),
            'lectures_done' => Lecture::published()->selectRaw('count(*)')->whereColumn('lectures.course_id', 'enrollments.course_id')
                ->join('lecture_progress', 'lecture_progress.lecture_id', '=', 'lectures.id')
                ->whereColumn('lecture_progress.student_id', 'enrollments.student_id')
                ->whereNotNull('lecture_progress.completed_at'),
            'last_activity_at' => LectureProgress::selectRaw('max(lecture_progress.updated_at)')
                ->join('lectures', 'lectures.id', '=', 'lecture_progress.lecture_id')
                ->whereColumn('lectures.course_id', 'enrollments.course_id')
                ->whereColumn('lecture_progress.student_id', 'enrollments.student_id'),
        ])->withCasts(['lectures_total' => 'integer', 'lectures_done' => 'integer', 'last_activity_at' => 'datetime']);
    }

    /** Needs withProgress(). */
    public function percent(): int
    {
        return $this->lectures_total ? (int) floor(100 * $this->lectures_done / $this->lectures_total) : 0;
    }

    public function isOpen(): bool
    {
        return $this->state() === AccessState::Active;
    }

    public function state(): AccessState
    {
        $running = $this->subscriptions->whereNull('stopped_at');

        return match (true) {
            $running->contains(fn (Subscription $period) => $period->isCurrent()) => AccessState::Active,
            $running->contains(fn (Subscription $period) => ! $period->hasEnded()) => AccessState::Upcoming,
            $this->subscriptions->sortBy('created_at')->last()?->stopped_at !== null => AccessState::Stopped,
            default => AccessState::Ended,
        };
    }

    /** The last day of access over all periods; empty when it never ends. */
    public function lastDay(): ?CarbonInterface
    {
        $running = $this->subscriptions->whereNull('stopped_at');

        return $running->contains('ends_on', null) ? null : $running->max('ends_on');
    }

    public function firstDay(): ?CarbonInterface
    {
        return $this->subscriptions->whereNull('stopped_at')->min('starts_on');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /** The study files of the course. */
    public function materials(): HasMany
    {
        return $this->hasMany(Material::class, 'course_id', 'course_id');
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class)->orderBy('starts_on');
    }
}
