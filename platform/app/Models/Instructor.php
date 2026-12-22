<?php

namespace App\Models;

use App\Models\Concerns\Bilingual;
use App\Models\Concerns\HasPosition;
use App\Models\Concerns\RecordsChanges;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Storage;

class Instructor extends Model
{
    use Bilingual, HasPosition, HasUuids, RecordsChanges;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['is_published' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::updated(function (self $instructor) {
            if ($instructor->wasChanged('photo_path') && ($old = $instructor->getPrevious()['photo_path'] ?? null)) {
                Storage::disk('uploads')->delete($old);
            }
        });
    }

    /** Changes with the photo, so that browsers do not keep showing the earlier one. */
    public function photoUrl(): ?string
    {
        return $this->photo_path ? route('instructor.photo', ['instructor' => $this, 'v' => substr(md5($this->photo_path), 0, 8)]) : null;
    }

    public function scopePublished(Builder $query): void
    {
        $query->where('is_published', true)->orderBy('position');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function courses(): BelongsToMany
    {
        return $this->belongsToMany(Course::class, 'instructor_assignments')->using(InstructorAssignment::class);
    }
}
