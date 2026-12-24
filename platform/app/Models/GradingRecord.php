<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/** Marks given by a person. Entries are only ever added. */
class GradingRecord extends Model
{
    use HasUuids;

    public const UPDATED_AT = null;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['marks' => 'float', 'marks_before' => 'float'];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Grading records cannot be changed.'));
        static::deleting(fn () => throw new LogicException('Grading records cannot be deleted.'));
    }

    public function grader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'graded_by');
    }
}
