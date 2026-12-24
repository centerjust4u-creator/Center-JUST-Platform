<?php

namespace App\Reports;

use App\Enums\AccessState;
use App\Enums\PaymentStatus;
use App\Enums\Permission;
use App\Exams\Analysis;
use App\Exams\ResultFilters;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\ExamAttempt;
use App\Models\Payment;
use App\Models\Student;
use App\Models\Subscription;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/** Collects the rows of each report. Who may open which one is decided by ReportType. */
class ReportBuilder
{
    /**
     * @param  Builder<Course>|null  $courses  the only courses this person may see, or null for all
     * @param  array<string, ?string>  $chosen  year, subject, course, instructor, access, payment, from, until
     */
    public function __construct(private readonly User $reader, private readonly ?Builder $courses, private readonly array $chosen) {}

    public function build(ReportType $type): Report
    {
        return match ($type) {
            ReportType::Registrations => $this->registrations(),
            ReportType::CourseAccess => $this->courseAccess(),
            ReportType::ExamResults => $this->examResults(),
            ReportType::Payments => $this->payments(),
            ReportType::RevenueByCourse => $this->revenue(__('Course'), Column::Text, fn (object $row) => $row->course_id),
            ReportType::RevenueByMonth => $this->revenue(__('Month'), Column::Text, fn (object $row) => $this->day($row->approved_at)->format('Y-m')),
            ReportType::RevenueByDay => $this->revenue(__('Day'), Column::Date, fn (object $row) => $this->day($row->approved_at)->toDateString()),
            ReportType::Subscriptions => $this->subscriptions(),
            ReportType::Exams => $this->results(__('Exam'), $this->analysis()->exams()),
            ReportType::Courses => $this->results(__('Course'), $this->analysis()->courses()),
            ReportType::Subjects => $this->results(__('Subject'), $this->analysis()->subjects()),
            ReportType::Chapters => $this->results(__('Chapter'), $this->analysis()->chapters(), papers: false),
            ReportType::Topics => $this->results(__('Topic'), $this->analysis()->topics(), papers: false),
            ReportType::Instructors => $this->results(__('Instructor'), $this->analysis()->instructors($this->chosen['instructor'] ?? null)),
            ReportType::Students => $this->results(__('Student'), $this->analysis()->students()),
        };
    }

    private function registrations(): Report
    {
        $students = $this->between(Student::query(), 'created_at')->with(['user', 'academicYear'])
            ->when($this->chosen['year'] ?? null, fn (Builder $query, string $id) => $query->where('academic_year_id', $id))
            ->withCount(['enrollments as open_courses' => fn (Builder $query) => $query->active()]);

        return new Report([
            [__('Student'), Column::Text], [__('Email address'), Column::Text], [__('Phone number'), Column::Text], [__('Academic year'), Column::Text],
            [__('Registered on'), Column::Moment], [__('Email confirmed'), Column::Text], [__('Account'), Column::Text], [__('Open courses'), Column::Number],
        ], $students->orderBy('created_at')->orderBy('id')->lazy(500)->map(fn (Student $student) => [
            $student->user->name, $student->user->email, $student->user->phone, $student->academicYear->text('name'),
            $student->created_at, $student->user->email_verified_at ? __('Yes') : __('No'), $student->user->deactivated_at ? __('Deactivated') : __('Active'), $student->open_courses,
        ]));
    }

    private function courseAccess(): Report
    {
        $state = AccessState::tryFrom($this->chosen['access'] ?? '');
        $enrollments = Enrollment::query()->select('enrollments.*')->withProgress()->whereIn('course_id', $this->courses()->select('courses.id'))
            ->with(['student.user', 'student.academicYear', 'course', 'subscriptions'])
            ->when(isset($this->chosen['from']) || isset($this->chosen['until']), fn (Builder $query) => $query->whereHas('subscriptions', $this->startsBetween(...)))
            ->orderBy('enrollments.created_at')->orderBy('enrollments.id')->lazy(500)
            ->when($state !== null, fn ($rows) => $rows->filter(fn (Enrollment $enrollment) => $enrollment->state() === $state));

        return new Report([
            ...$this->studentColumns(), [__('Course'), Column::Text], [__('Access'), Column::Text], [__('First day'), Column::Date], [__('Last day'), Column::Date],
            [__('Lectures done'), Column::Number], [__('Lectures in all'), Column::Number], [__('Progress'), Column::Percent], [__('Last studied'), Column::Moment],
        ], $enrollments->map(fn (Enrollment $enrollment) => [
            ...$this->studentValues($enrollment->student), $enrollment->course->text('title'), $enrollment->state()->getLabel(), $enrollment->firstDay(), $enrollment->lastDay(),
            $enrollment->lectures_done, $enrollment->lectures_total, $enrollment->percent(), $enrollment->last_activity_at,
        ])->values());
    }

    private function examResults(): Report
    {
        $papers = $this->papers()->counted()->whereNotNull('submitted_at')->with(['student.user', 'student.academicYear', 'exam.course']);

        return new Report([
            ...$this->studentColumns(), [__('Exam'), Column::Text], [__('Course'), Column::Text], [__('Attempt'), Column::Number], [__('Handed in'), Column::Moment],
            [__('Marks'), Column::Number], [__('Total marks'), Column::Number], [__('Score'), Column::Percent], [__('Result'), Column::Text],
        ], $papers->orderBy('submitted_at')->orderBy('id')->lazy(500)->map(fn (ExamAttempt $paper) => [
            ...$this->studentValues($paper->student), $paper->exam->text('title'), $paper->exam->course->text('title'), $paper->number, $paper->submitted_at,
            $paper->score, $paper->total_marks, $paper->percent, $paper->passed === null ? __('Waiting for marks') : ($paper->passed ? __('Passed') : __('Not passed')),
        ]));
    }

    private function payments(): Report
    {
        $payments = $this->between(Payment::query(), 'created_at')->whereIn('course_id', $this->courses()->select('courses.id'))
            ->when(PaymentStatus::tryFrom($this->chosen['payment'] ?? ''), fn (Builder $query, PaymentStatus $status) => $query->where('status', $status))
            ->with(['student.user', 'course', 'decisions.decider']);

        return new Report([
            [__('Sent'), Column::Moment], [__('Student'), Column::Text], [__('Email address'), Column::Text], [__('Course'), Column::Text], [__('Price (EGP)'), Column::Money],
            [__('Received (EGP)'), Column::Money], [__('Transaction number'), Column::Text], [__('State'), Column::Text], [__('Decided on'), Column::Moment], [__('Decided by'), Column::Text], [__('Reason'), Column::Text],
        ], $payments->orderBy('created_at')->orderBy('id')->lazy(500)->map(fn (Payment $payment) => [
            $payment->created_at, $payment->student->user->name, $payment->student->user->email, $payment->course->text('title'), (float) $payment->price_egp,
            $payment->status === PaymentStatus::Approved ? (float) $payment->received_egp : null, $payment->reference, $payment->status->getLabel(),
            $payment->decision()?->created_at, $payment->decision()?->decider->name, $payment->decision()?->explanation(),
        ]));
    }

    /** @param \Closure(object): string $group the course, month or day of one payment */
    private function revenue(string $label, Column $column, \Closure $group): Report
    {
        $payments = Payment::query()->where('payments.status', PaymentStatus::Approved)->whereIn('course_id', $this->courses()->select('courses.id'))
            ->join('payment_verifications', fn ($join) => $join->on('payment_verifications.payment_id', '=', 'payments.id')->where('payment_verifications.decision', PaymentStatus::Approved->value));
        $groups = $this->between($payments, 'payment_verifications.created_at')->toBase()->orderBy('payment_verifications.created_at')
            ->get(['payments.course_id', 'payments.received_egp', 'payment_verifications.created_at as approved_at'])->groupBy($group);
        $titles = $column === Column::Text ? Course::findMany($groups->keys()->filter(fn (string $key) => strlen($key) === 36))->keyBy('id') : collect();
        $name = fn (string $key) => match (true) {
            $column === Column::Date => CarbonImmutable::parse($key),
            $titles->has($key) => $titles[$key]->text('title'),
            default => CarbonImmutable::parse("$key-01")->translatedFormat('F Y'),
        };
        $rows = $groups->map(fn (Collection $payments, string $key) => [$name($key), $payments->count(), round((float) $payments->sum('received_egp'), 2)])->values();

        return new Report([[$label, $column], [__('Payments'), Column::Number], [__('Received (EGP)'), Column::Money]],
            $titles->isNotEmpty() ? $rows->sortByDesc(2)->values() : $rows,
            [__('Total'), $rows->sum(1), round($rows->sum(2), 2)]);
    }

    private function subscriptions(): Report
    {
        $state = AccessState::tryFrom($this->chosen['access'] ?? '');
        $periods = Subscription::query()->whereHas('enrollment', fn (Builder $query) => $query->whereIn('course_id', $this->courses()->select('courses.id')))
            ->where($this->startsBetween(...))->with(['enrollment.student.user', 'enrollment.course', 'giver'])
            ->orderBy('starts_on')->orderBy('id')->lazy(500)
            ->when($state !== null, fn ($rows) => $rows->filter(fn (Subscription $period) => $period->state() === $state));

        return new Report([
            [__('Student'), Column::Text], [__('Email address'), Column::Text], [__('Course'), Column::Text], [__('First day'), Column::Date], [__('Last day'), Column::Date],
            [__('State'), Column::Text], [__('Opened by'), Column::Text],
        ], $periods->map(fn (Subscription $period) => [
            $period->enrollment->student->user->name, $period->enrollment->student->user->email, $period->enrollment->course->text('title'),
            $period->starts_on, $period->ends_on, $period->state()->getLabel(), $period->giver?->name,
        ])->values());
    }

    /**
     * Chapters and topics are counted by answers, the others by papers.
     *
     * @param  Collection<int, array{name: string, average: float, papers?: int, answers?: int, passed?: float}>  $rows
     */
    private function results(string $label, Collection $rows, bool $papers = true): Report
    {
        return new Report([
            [$label, Column::Text], [($papers ? __('Papers') : __('Answers')), Column::Number], [__('Average score'), Column::Percent], ...($papers ? [[__('Pass rate'), Column::Percent]] : []),
        ], $rows->map(fn (array $row) => [$row['name'], $row['papers'] ?? $row['answers'], round($row['average'], 1), ...($papers ? [round($row['passed'], 1)] : [])]));
    }

    private function analysis(): Analysis
    {
        return new Analysis($this->papers()->marked());
    }

    /** @return Builder<ExamAttempt> */
    private function papers(): Builder
    {
        return ResultFilters::apply(ExamAttempt::query()->when($this->courses, fn (Builder $query, Builder $courses) => $query
            ->whereHas('exam', fn (Builder $query) => $query->whereIn('course_id', $courses->clone()->select('courses.id')))), $this->chosen);
    }

    /** The courses that fit the choices. @return Builder<Course> */
    private function courses(): Builder
    {
        return Course::query()
            ->when($this->courses, fn (Builder $query, Builder $courses) => $query->whereIn('id', $courses->clone()->select('courses.id')))
            ->when($this->chosen['year'] ?? null, fn (Builder $query, string $id) => $query->where('academic_year_id', $id))
            ->when($this->chosen['subject'] ?? null, fn (Builder $query, string $id) => $query->where('subject_id', $id))
            ->when($this->chosen['course'] ?? null, fn (Builder $query, string $id) => $query->whereKey($id))
            ->when($this->chosen['instructor'] ?? null, fn (Builder $query, string $id) => $query->whereHas('instructors', fn (Builder $query) => $query->whereKey($id)));
    }

    /** Whole days in Egypt. */
    private function between(Builder $query, string $column): Builder
    {
        $start = fn (string $date) => CarbonImmutable::parse($date, config('app.display_timezone'))->startOfDay();

        return $query
            ->when($this->chosen['from'] ?? null, fn (Builder $query, string $date) => $query->where($column, '>=', $start($date)->utc()))
            ->when($this->chosen['until'] ?? null, fn (Builder $query, string $date) => $query->where($column, '<', $start($date)->addDay()->utc()));
    }

    private function startsBetween(Builder $query): void
    {
        $query->when($this->chosen['from'] ?? null, fn (Builder $query, string $date) => $query->where('starts_on', '>=', substr($date, 0, 10)))
            ->when($this->chosen['until'] ?? null, fn (Builder $query, string $date) => $query->where('starts_on', '<=', substr($date, 0, 10)));
    }

    private function day(string $utc): CarbonImmutable
    {
        return CarbonImmutable::parse($utc, 'UTC')->timezone(config('app.display_timezone'));
    }

    /** Email addresses only for people who may see the student list. Without them, two students with one name look alike. */
    private function seesContacts(): bool
    {
        return $this->reader->canAny([Permission::ViewStudents, Permission::ManageStudents]);
    }

    /** @return list<array{string, Column}> */
    private function studentColumns(): array
    {
        return [[__('Student'), Column::Text], ...($this->seesContacts() ? [[__('Email address'), Column::Text]] : []), [__('Academic year'), Column::Text]];
    }

    /** @return list<string> */
    private function studentValues(Student $student): array
    {
        return [$student->user->name, ...($this->seesContacts() ? [$student->user->email] : []), $student->academicYear->text('name')];
    }
}
