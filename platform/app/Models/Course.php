<?php

namespace App\Models;

use App\Enums\CourseLanguage;
use App\Enums\CourseStatus;
use App\Enums\Permission;
use App\Enums\Term;
use App\Models\Concerns\Bilingual;
use App\Models\Concerns\HasPosition;
use App\Models\Concerns\HasSlug;
use App\Models\Concerns\RecordsChanges;
use App\Payments\Instapay;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Course extends Model
{
    use Bilingual {
        text as private bilingualText;
    }
    use HasPosition, HasSlug, HasUuids, RecordsChanges;

    protected $guarded = [];

    protected $attributes = ['language' => 'english'];

    protected static function booted(): void
    {
        static::saved(function (self $course) {
            if ($course->wasRecentlyCreated || $course->wasChanged(['language', 'subject_id'])) {
                $course->subject()->first()?->followCourses();
            }
        });
    }

    protected function casts(): array
    {
        return [
            'status' => CourseStatus::class,
            'term' => Term::class,
            'language' => CourseLanguage::class,
            'price_egp' => 'decimal:2',
            'starts_on' => 'date',
            'ends_on' => 'date',
            'is_enrollment_open' => 'boolean',
            'is_featured' => 'boolean',
        ];
    }

    /** A course taught in Arabic keeps its Arabic name on the English pages too, as the owner asked. */
    public function text(string $field): ?string
    {
        return $field === 'title' && $this->language === CourseLanguage::Arabic && $this->title_ar ? $this->title_ar : $this->bilingualText($field);
    }

    /** The name of its subject, in Arabic wherever the name of the course is. */
    public function subjectName(): string
    {
        return $this->language === CourseLanguage::Arabic && $this->subject->name_ar ? $this->subject->name_ar : $this->subject->text('name');
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /** Courses the public may see: published, in a year that is still active. */
    public function scopePublished(Builder $query): void
    {
        $query->where('status', CourseStatus::Published)
            ->whereRelation('academicYear', 'is_active', true)
            ->orderBy('position');
    }

    /** What this person may choose from: a signed-in student only the courses of their own year, everyone else every year. */
    public function scopeForYearOf(Builder $query, ?User $user): void
    {
        if ($user?->student) {
            $query->where('academic_year_id', $user->student->academic_year_id);
        }
    }

    /** The same for one course. A student also keeps every course the center has opened for them, whatever its year. */
    public function isFor(?User $user): bool
    {
        return ! $user?->student || $this->academic_year_id === $user->student->academic_year_id
            || $user->student->enrollments()->where('course_id', $this->getKey())->exists();
    }

    /** Courses still missing something a student needs to know before joining. */
    public function scopeIncomplete(Builder $query): void
    {
        $query->where('status', '!=', CourseStatus::Archived)->where(fn (Builder $query) => $query
            ->whereNull('price_egp')->orWhereNull('starts_on')->orWhereDoesntHave('instructors'));
    }

    public function isPublic(): bool
    {
        return $this->status === CourseStatus::Published && $this->academicYear->is_active;
    }

    /** Whether a student can pay for it on the website: it has a price, registration is open and we have said where to send the money. */
    public function acceptsPayments(): bool
    {
        return $this->is_enrollment_open && $this->price_egp > 0 && $this->isPublic()
            && ! $this->ends_on?->lt(Subscription::today()) && Instapay::isReady();
    }

    /** The last day of access for someone who joins on this day; empty when nobody has decided it. */
    public function usualLastDay(CarbonInterface $from): ?CarbonInterface
    {
        // The days are counted from the start of the course, so that paying early costs nothing.
        return $this->access_days
            ? CarbonImmutable::parse(max($from->toDateString(), $this->starts_on?->toDateString()))->addDays($this->access_days - 1)
            : ($this->ends_on?->gte($from) ? $this->ends_on->toImmutable() : null);
    }

    /** First Year · First Term, or only the year while the term is not decided. A course taught in Arabic says so, as it can share its name with an English one. */
    public function yearAndTerm(): string
    {
        return implode(' · ', array_filter([$this->academicYear->text('name'), $this->term?->getLabel(),
            $this->language === CourseLanguage::Arabic ? __('Taught in Arabic') : null]));
    }

    /** For lists of choices: two years can have a course of the same name. */
    public function titleAndYear(): string
    {
        return $this->text('title').' ('.$this->yearAndTerm().')';
    }

    public function price(): ?string
    {
        return $this->price_egp === null ? null : self::pounds($this->price_egp);
    }

    /** 1,500 EGP, or 1,500.50 EGP when there are piastres. */
    public static function pounds(string $amount): string
    {
        return __(':price EGP', ['price' => number_format((float) $amount, fmod((float) $amount, 1) ? 2 : 0)]);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    /** The courses whose lectures and materials this person may change. CoursePolicy::manageContent says the same for one course. */
    public function scopeManageableBy(Builder $query, User $user): void
    {
        if (! $user->can(Permission::ManageCourses)) {
            $query->taughtBy($user);
        }
    }

    public function scopeTaughtBy(Builder $query, User $user): void
    {
        $query->whereHas('instructors', fn (Builder $query) => $query->where('user_id', $user->getKey()));
    }

    public function lectures(): HasMany
    {
        return $this->hasMany(Lecture::class)->orderBy('position');
    }

    public function materials(): HasMany
    {
        return $this->hasMany(Material::class)->orderBy('position');
    }

    public function games(): HasMany
    {
        return $this->hasMany(Game::class)->orderBy('position');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public function exams(): HasMany
    {
        return $this->hasMany(Exam::class);
    }

    /** The short exams that belong on the page of the course, in the order they were made. */
    public function quizzes(): HasMany
    {
        return $this->exams()->where('is_quiz', true)->orderBy('created_at')->orderBy('id');
    }

    public function instructors(): BelongsToMany
    {
        return $this->belongsToMany(Instructor::class, 'instructor_assignments')->using(InstructorAssignment::class);
    }
}
