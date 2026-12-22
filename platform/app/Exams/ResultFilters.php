<?php

namespace App\Exams;

use App\Models\ExamAttempt;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/** The same choices narrow the list of results and the analysis. */
class ResultFilters
{
    /**
     * @param  Builder<ExamAttempt>  $attempts
     * @param  array<string, ?string>  $chosen  year, subject, course, instructor, exam, student, from, until
     */
    public static function apply(Builder $attempts, array $chosen): Builder
    {
        $day = fn (string $date) => CarbonImmutable::parse($date, config('app.display_timezone'))->startOfDay()->utc();

        return $attempts
            ->when($chosen['year'] ?? null, fn (Builder $query, string $id) => $query->whereRelation('exam.course', 'academic_year_id', $id))
            ->when($chosen['subject'] ?? null, fn (Builder $query, string $id) => $query->whereRelation('exam.course', 'subject_id', $id))
            ->when($chosen['course'] ?? null, fn (Builder $query, string $id) => $query->whereRelation('exam', 'course_id', $id))
            ->when($chosen['instructor'] ?? null, fn (Builder $query, string $id) => $query->whereHas('exam.course.instructors', fn (Builder $query) => $query->whereKey($id)))
            ->when($chosen['exam'] ?? null, fn (Builder $query, string $id) => $query->where('exam_id', $id))
            ->when($chosen['student'] ?? null, fn (Builder $query, string $id) => $query->where('student_id', $id))
            ->when($chosen['from'] ?? null, fn (Builder $query, string $date) => $query->where('submitted_at', '>=', $day($date)))
            ->when($chosen['until'] ?? null, fn (Builder $query, string $date) => $query->where('submitted_at', '<', $day($date)->addDay()));
    }
}
