<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** How far one student is in one lecture. */
class LectureProgress extends Model
{
    use HasUuids;

    protected $table = 'lecture_progress';

    protected $guarded = [];

    protected $attributes = ['position_seconds' => 0];

    protected function casts(): array
    {
        return ['completed_at' => 'datetime'];
    }

    public function lecture(): BelongsTo
    {
        return $this->belongsTo(Lecture::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
