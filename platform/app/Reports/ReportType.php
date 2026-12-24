<?php

namespace App\Reports;

use App\Enums\Permission;
use App\Models\Enrollment;
use App\Models\ExamAttempt;
use App\Models\User;
use Filament\Support\Contracts\HasLabel;

enum ReportType: string implements HasLabel
{
    case Registrations = 'registrations';
    case CourseAccess = 'course-access';
    case ExamResults = 'exam-results';
    case Payments = 'payments';
    case RevenueByCourse = 'revenue-by-course';
    case RevenueByMonth = 'revenue-by-month';
    case RevenueByDay = 'revenue-by-day';
    case Subscriptions = 'subscriptions';
    case Exams = 'exams';
    case Courses = 'courses';
    case Subjects = 'subjects';
    case Chapters = 'chapters';
    case Topics = 'topics';
    case Instructors = 'instructors';
    case Students = 'students';

    public function getLabel(): string
    {
        return match ($this) {
            self::Registrations => __('Registered students'),
            self::CourseAccess => __('Students in courses, with progress'),
            self::ExamResults => __('Exam results of each student'),
            self::Payments => __('Payments'),
            self::RevenueByCourse => __('Money received by course'),
            self::RevenueByMonth => __('Money received by month'),
            self::RevenueByDay => __('Money received by day'),
            self::Subscriptions => __('Periods of access'),
            self::Exams => __('Results by exam'),
            self::Courses => __('Results by course'),
            self::Subjects => __('Results by subject'),
            self::Chapters => __('Results by chapter'),
            self::Topics => __('Results by topic'),
            self::Instructors => __('Results by instructor'),
            self::Students => __('Results by student'),
        };
    }

    public function group(): string
    {
        return match ($this) {
            self::Registrations, self::CourseAccess, self::ExamResults => __('Students'),
            self::Payments, self::RevenueByCourse, self::RevenueByMonth, self::RevenueByDay, self::Subscriptions => __('Money'),
            default => __('Teaching'),
        };
    }

    /** One line under the title that says what is counted. */
    public function explanation(): string
    {
        return match ($this) {
            self::Registrations => __('Everyone who has a student account. The dates choose the day of registration.'),
            self::CourseAccess => __('One line for each student and course. The dates choose the first day of access.'),
            self::ExamResults => __('Every paper that was handed in, except cancelled ones. The dates choose the day it was handed in.'),
            self::Payments => __('Every payment that students sent, whatever was decided. The dates choose the day it was sent.'),
            self::RevenueByCourse, self::RevenueByMonth, self::RevenueByDay => __('Approved payments only, with the amount that arrived. Approvals that were taken back are not counted. The dates choose the day of approval.'),
            self::Subscriptions => __('Every period during which a student may open a course. The dates choose its first day.'),
            self::Chapters, self::Topics => __('From papers that are fully marked. The weakest results come first. The dates choose the day a paper was handed in.'),
            self::Instructors => __('From papers that are fully marked, in the courses of each instructor. A course with two instructors counts for both.'),
            default => __('From papers that are fully marked. The weakest results come first. The dates choose the day a paper was handed in.'),
        };
    }

    /** The choices that can narrow this report. "from" and "until" are always there. @return list<string> */
    public function filters(): array
    {
        return match ($this) {
            self::Registrations => ['year'],
            self::CourseAccess, self::Subscriptions => ['year', 'subject', 'course', 'instructor', 'access'],
            self::Payments => ['year', 'subject', 'course', 'instructor', 'payment'],
            default => ['year', 'subject', 'course', 'instructor'],
        };
    }

    /** In the instructors' pages every report holds only their own courses. */
    public function isAllowed(User $user, bool $teaching): bool
    {
        return match ($this) {
            self::Registrations => ! $teaching && $user->canAny([Permission::ViewStudents, Permission::ManageStudents]),
            self::CourseAccess => $user->can('viewAny', Enrollment::class),
            self::Payments, self::RevenueByCourse, self::RevenueByMonth, self::RevenueByDay, self::Subscriptions => ! $teaching && $user->can(Permission::ViewFinancialReports),
            self::Instructors => ! $teaching && $user->can('viewAny', ExamAttempt::class),
            default => $user->can('viewAny', ExamAttempt::class),
        };
    }

    /** @return list<self> */
    public static function allowed(User $user, bool $teaching): array
    {
        return array_values(array_filter(self::cases(), fn (self $type) => $type->isAllowed($user, $teaching)));
    }
}
