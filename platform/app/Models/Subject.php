<?php

namespace App\Models;

use App\Models\Concerns\Bilingual;
use App\Models\Concerns\RecordsChanges;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Subject extends Model
{
    use Bilingual, HasUuids, RecordsChanges;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function academicYears(): BelongsToMany
    {
        return $this->belongsToMany(AcademicYear::class, 'academic_year_subjects');
    }

    public function courses(): HasMany
    {
        return $this->hasMany(Course::class);
    }
}
