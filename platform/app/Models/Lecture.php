<?php

namespace App\Models;

use App\Enums\CourseStatus;
use App\Models\Concerns\Bilingual;
use App\Models\Concerns\HasPosition;
use App\Models\Concerns\RecordsChanges;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Lecture extends Model
{
    use Bilingual, HasPosition, HasUuids, RecordsChanges;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['status' => CourseStatus::class, 'available_from' => 'datetime'];
    }

    public function scopePublished(Builder $query): void
    {
        $query->where($this->qualifyColumn('status'), CourseStatus::Published);
    }

    /** Published, and its opening date has come. */
    public function scopeOpen(Builder $query): void
    {
        $query->published()->where(fn (Builder $query) => $query
            ->whereNull($this->qualifyColumn('available_from'))->orWhere($this->qualifyColumn('available_from'), '<=', now()));
    }

    public function isOpen(): bool
    {
        return $this->status === CourseStatus::Published && ! $this->available_from?->isFuture();
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(CourseSection::class, 'course_section_id');
    }

    public function video(): BelongsTo
    {
        return $this->belongsTo(VideoAsset::class, 'video_asset_id');
    }

    public function materials(): HasMany
    {
        return $this->hasMany(Material::class)->orderBy('position');
    }

    public function progress(): HasMany
    {
        return $this->hasMany(LectureProgress::class);
    }
}
