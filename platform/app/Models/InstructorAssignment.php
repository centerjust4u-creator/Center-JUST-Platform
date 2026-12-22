<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

/** Which instructor teaches which course. Recorded, because it decides what the instructor may change. */
class InstructorAssignment extends Pivot
{
    protected $table = 'instructor_assignments';

    public $timestamps = false;

    protected static function booted(): void
    {
        static::created(fn (self $pivot) => $pivot->record('instructor-assigned'));
        static::deleted(fn (self $pivot) => $pivot->record('instructor-unassigned'));
    }

    private function record(string $action): void
    {
        AuditLog::record($action, Course::find($this->course_id), [
            'instructor' => Instructor::find($this->instructor_id)?->name_en,
        ]);
    }
}
