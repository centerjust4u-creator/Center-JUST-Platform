<?php

namespace App\Exams;

use App\Models\Chapter;
use App\Models\Course;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\Instructor;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Topic;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/** Averages over marked papers. Every attempt counts, except cancelled ones. */
class Analysis
{
    /** @param Builder<ExamAttempt> $attempts the marked papers to look at */
    public function __construct(private readonly Builder $attempts) {}

    /** @return array{papers: int, students: int, average: ?float, passed: ?float} */
    public function overview(): array
    {
        $row = $this->attempts->clone()->toBase()->selectRaw('count(*) as papers, count(distinct student_id) as students, avg(percent) as average, 100 * avg(case when passed then 1 else 0 end) as passed')->first();

        return ['papers' => (int) $row->papers, 'students' => (int) $row->students, 'average' => $row->average === null ? null : (float) $row->average, 'passed' => $row->passed === null ? null : (float) $row->passed];
    }

    /** @return Collection<int, array{name: string, papers: int, average: float, passed: float}> */
    public function exams(): Collection
    {
        $names = fn (Collection $ids) => Exam::with('course')->findMany($ids)->mapWithKeys(fn (Exam $exam) => [$exam->id => $exam->text('title').' ('.$exam->course->text('title').')']);

        return $this->papers($this->attempts->clone()->toBase(), 'exam_attempts.exam_id', $names);
    }

    /** @return Collection<int, array{name: string, papers: int, average: float, passed: float}> */
    public function subjects(): Collection
    {
        $query = $this->attempts->clone()->toBase()->join('exams', 'exams.id', '=', 'exam_attempts.exam_id')->join('courses', 'courses.id', '=', 'exams.course_id');

        return $this->papers($query, 'courses.subject_id', fn (Collection $ids) => Subject::findMany($ids)->mapWithKeys(fn (Subject $subject) => [$subject->id => $subject->text('name')]));
    }

    /** @return Collection<int, array{name: string, papers: int, average: float, passed: float}> */
    public function courses(): Collection
    {
        $query = $this->attempts->clone()->toBase()->join('exams', 'exams.id', '=', 'exam_attempts.exam_id');

        return $this->papers($query, 'exams.course_id', fn (Collection $ids) => Course::findMany($ids)->mapWithKeys(fn (Course $course) => [$course->id => $course->text('title')]));
    }

    /**
     * A paper counts for every instructor of its course.
     *
     * @param  string|null  $only  one instructor, without the colleagues who share a course
     * @return Collection<int, array{name: string, papers: int, average: float, passed: float}>
     */
    public function instructors(?string $only = null): Collection
    {
        $query = $this->attempts->clone()->toBase()->join('exams', 'exams.id', '=', 'exam_attempts.exam_id')
            ->join('instructor_assignments', 'instructor_assignments.course_id', '=', 'exams.course_id')
            ->when($only, fn ($query) => $query->where('instructor_assignments.instructor_id', $only));

        return $this->papers($query, 'instructor_assignments.instructor_id', fn (Collection $ids) => Instructor::findMany($ids)->mapWithKeys(fn (Instructor $instructor) => [$instructor->id => $instructor->text('name')]));
    }

    /** @return Collection<int, array{name: string, papers: int, average: float, passed: float}> */
    public function students(): Collection
    {
        return $this->papers($this->attempts->clone()->toBase(), 'exam_attempts.student_id',
            fn (Collection $ids) => Student::with('user')->findMany($ids)->mapWithKeys(fn (Student $student) => [$student->id => $student->user->name]));
    }

    /** @return Collection<int, array{name: string, answers: int, average: float}> */
    public function chapters(): Collection
    {
        return $this->answers('questions.chapter_id', fn (Collection $ids) => Chapter::with('subject')->findMany($ids)->mapWithKeys(fn (Chapter $chapter) => [$chapter->id => $chapter->text('name').' ('.$chapter->subject->text('name').')']));
    }

    /** A question with two topics counts for both. @return Collection<int, array{name: string, answers: int, average: float}> */
    public function topics(): Collection
    {
        return $this->answers('question_topics.topic_id', fn (Collection $ids) => Topic::with('chapter')->findMany($ids)->mapWithKeys(fn (Topic $topic) => [$topic->id => $topic->text('name').' ('.$topic->chapter->text('name').')']));
    }

    /** By month in Egypt, oldest first. @return Collection<int, array{name: string, papers: int, average: float, passed: float}> */
    public function months(): Collection
    {
        return $this->attempts->clone()->toBase()->orderBy('submitted_at')->get(['submitted_at', 'percent', 'passed'])
            ->groupBy(fn (object $row) => Carbon::parse($row->submitted_at, 'UTC')->timezone(config('app.display_timezone'))->format('Y-m'))
            ->map(fn (Collection $rows, string $month) => [
                'name' => Carbon::parse("$month-01")->translatedFormat('F Y'), 'papers' => $rows->count(),
                'average' => (float) $rows->avg('percent'), 'passed' => 100 * $rows->avg(fn (object $row) => $row->passed ? 1 : 0),
            ])->values();
    }

    private function papers(QueryBuilder $query, string $by, \Closure $names): Collection
    {
        $rows = $query->groupBy($by)->selectRaw("$by as id, count(*) as papers, avg(exam_attempts.percent) as average, 100 * avg(case when exam_attempts.passed then 1 else 0 end) as passed")->get();

        return $this->named($rows, $names, fn (object $row) => ['papers' => (int) $row->papers, 'average' => (float) $row->average, 'passed' => (float) $row->passed]);
    }

    private function answers(string $by, \Closure $names): Collection
    {
        $rows = $this->attempts->clone()->toBase()
            ->join('student_answers', 'student_answers.exam_attempt_id', '=', 'exam_attempts.id')
            ->join('exam_questions', 'exam_questions.id', '=', 'student_answers.exam_question_id')
            ->join('questions', 'questions.id', '=', 'exam_questions.question_id')
            ->when($by === 'question_topics.topic_id', fn ($query) => $query->join('question_topics', 'question_topics.question_id', '=', 'questions.id'))
            ->whereNotNull($by)->groupBy($by)
            ->selectRaw("$by as id, count(*) as answers, 100 * sum(student_answers.marks_awarded) / sum(exam_questions.marks) as average")->get();

        return $this->named($rows, $names, fn (object $row) => ['answers' => (int) $row->answers, 'average' => (float) $row->average]);
    }

    /** The weakest first, because that is where help is needed. */
    private function named(Collection $rows, \Closure $names, \Closure $values): Collection
    {
        $names = $names($rows->pluck('id'));

        return $rows->map(fn (object $row) => ['name' => $names[$row->id], ...$values($row)])->sortBy('average')->values();
    }
}
