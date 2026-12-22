<?php

namespace App\Models;

use App\Enums\CourseStatus;
use App\Models\Concerns\Bilingual;
use App\Models\Concerns\RecordsChanges;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Course extends Model
{
    use Bilingual, HasUuids, RecordsChanges;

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

    public function instructors(): BelongsToMany
    {
        return $this->belongsToMany(Instructor::class, 'instructor_assignments');
    }
}
