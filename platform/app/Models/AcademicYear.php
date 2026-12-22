<?php

namespace App\Models;

use App\Models\Concerns\Bilingual;
use App\Models\Concerns\RecordsChanges;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AcademicYear extends Model
{
    use Bilingual, HasUuids, RecordsChanges;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true)->orderBy('position');
    }

    public function subjects(): BelongsToMany
    {
        return $this->belongsToMany(Subject::class, 'academic_year_subjects');
    }

    public function courses(): HasMany
    {
        return $this->hasMany(Course::class);
    }
}
