<?php

namespace App\Models;

use App\Enums\CourseStatus;
use App\Enums\Permission;
use App\Models\Concerns\Bilingual;
use App\Models\Concerns\HasPosition;
use App\Models\Concerns\HasSlug;
use App\Models\Concerns\RecordsChanges;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Course extends Model
{
    use Bilingual, HasPosition, HasSlug, HasUuids, RecordsChanges;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'status' => CourseStatus::class,
            'price_egp' => 'decimal:2',
            'starts_on' => 'date',
            'ends_on' => 'date',
            'is_enrollment_open' => 'boolean',
            'is_featured' => 'boolean',
        ];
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

    public function sections(): HasMany
    {
        return $this->hasMany(CourseSection::class)->orderBy('position');
    }

    public function lectures(): HasMany
    {
        return $this->hasMany(Lecture::class);
    }

    public function materials(): HasMany
    {
        return $this->hasMany(Material::class)->orderBy('position');
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public function exams(): HasMany
    {
        return $this->hasMany(Exam::class);
    }

    public function instructors(): BelongsToMany
    {
        return $this->belongsToMany(Instructor::class, 'instructor_assignments')->using(InstructorAssignment::class);
    }
}
