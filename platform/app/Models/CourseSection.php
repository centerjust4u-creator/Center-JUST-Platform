<?php

namespace App\Models;

use App\Models\Concerns\Bilingual;
use App\Models\Concerns\HasPosition;
use App\Models\Concerns\RecordsChanges;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CourseSection extends Model
{
    use Bilingual, HasPosition, HasUuids, RecordsChanges;

    protected $guarded = [];

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function lectures(): HasMany
    {
        return $this->hasMany(Lecture::class)->orderBy('position');
    }
}
