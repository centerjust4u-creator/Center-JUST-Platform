<?php

namespace App\Filament\Widgets;

use App\Enums\AttemptState;
use App\Enums\CourseStatus;
use App\Enums\PaymentStatus;
use App\Enums\Permission;
use App\Filament\Pages\Visitors;
use App\Filament\Resources\Courses\CourseResource;
use App\Filament\Resources\Enrollments\EnrollmentResource;
use App\Filament\Resources\ExamResults\ExamResultResource;
use App\Filament\Resources\Inquiries\InquiryResource;
use App\Filament\Resources\Instructors\InstructorResource;
use App\Filament\Resources\Payments\PaymentResource;
use App\Filament\Resources\Students\StudentResource;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Inquiry;
use App\Models\Instructor;
use App\Models\Payment;
use App\Models\Student;
use App\Models\Visit;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Number;

/** Real numbers from the database, each one only for people allowed to open its page. */
class Overview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected static bool $isLazy = false;

    protected ?string $pollingInterval = null;

    protected function getStats(): array
    {
        $stats = [];
        if (InquiryResource::canViewAny()) {
            $waiting = Inquiry::whereNull('handled_at')->count();
            $stats[] = Stat::make(__('Requests waiting'), $waiting)
                ->description($waiting ? __('Open them and reply') : __('Everything is answered'))
                ->icon(Heroicon::OutlinedInbox)->color($waiting ? 'warning' : 'success')->url(InquiryResource::getUrl());
        }
        if (PaymentResource::canViewAny()) {
            $waiting = Payment::pending()->count();
            $stats[] = Stat::make(__('Payments to check'), $waiting)
                ->description($waiting ? __('Open them and decide') : __('Everything is checked'))
                ->icon(Heroicon::OutlinedBanknotes)->color($waiting ? 'warning' : 'success')->url(PaymentResource::getUrl());
        }
        if (auth()->user()->can(Permission::ViewFinancialReports)) {
            $month = now(config('app.display_timezone'))->startOfMonth();
            $approved = Payment::where('status', PaymentStatus::Approved)
                ->whereHas('decisions', fn ($query) => $query->where('decision', PaymentStatus::Approved)->where('created_at', '>=', $month->clone()->utc()));
            $stats[] = Stat::make(__('Money received this month'), Course::pounds((string) $approved->sum('received_egp')))
                ->description(__(':count approved payments', ['count' => $approved->count()]))
                ->icon(Heroicon::OutlinedCheckBadge)->url(PaymentResource::getUrl('index', ['tab' => 'approved']));
        }
        if (Visitors::canAccess()) {
            $stats[] = Stat::make(__('Website visitors today'), Number::format(Visit::visitors(Visit::today())))
                ->description(__(':count in the last 30 days', ['count' => Number::format(Visit::visitors(Visit::today()->subDays(29)))]))
                ->icon(Heroicon::OutlinedGlobeAlt)->url(Visitors::getUrl());
        }
        if (StudentResource::canViewAny()) {
            $stats[] = Stat::make(__('Students'), Student::count())
                ->description(__(':count joined in the last 7 days', ['count' => Student::where('created_at', '>=', now()->subDays(7))->count()]))
                ->icon(Heroicon::OutlinedUsers)->url(StudentResource::getUrl());
        }
        if (EnrollmentResource::canViewAny()) {
            $stats[] = Stat::make(__('Students with an open course'), Enrollment::active()->distinct()->count('student_id'))
                ->description(__('See who can open which course'))
                ->icon(Heroicon::OutlinedAcademicCap)->url(EnrollmentResource::getUrl());
        }
        if (CourseResource::canViewAny()) {
            $incomplete = Course::incomplete()->count();
            $stats[] = Stat::make(__('Published courses'), Course::where('status', CourseStatus::Published)->count())
                ->description($incomplete ? __(':count need a price, a date or an instructor', ['count' => $incomplete]) : __('All details are filled in'))
                ->icon(Heroicon::OutlinedRectangleStack)->color($incomplete ? 'warning' : 'success')
                ->url(CourseResource::getUrl('index', $incomplete ? ['filters' => ['incomplete' => ['isActive' => true]]] : []));
        }
        if (ExamResultResource::canViewAny()) {
            $stats[] = Stat::make(__('Papers to mark'), $waiting = ExamResultResource::getEloquentQuery()->waitingForMarks()->count())
                ->description($waiting ? __('Open them and give the marks') : __('Everything is marked'))
                ->icon(Heroicon::OutlinedCheckBadge)->color($waiting ? 'warning' : 'success')
                ->url(ExamResultResource::getUrl('index', $waiting ? ['filters' => ['state' => ['value' => AttemptState::WaitingForMarks->value]]] : []));
        }
        if (InstructorResource::canViewAny()) {
            $hidden = Instructor::where('is_published', false)->count();
            $stats[] = Stat::make(__('Instructors on the website'), Instructor::where('is_published', true)->count())
                ->description(__(':count hidden', ['count' => $hidden]))
                ->icon(Heroicon::OutlinedUserGroup)->url(InstructorResource::getUrl());
        }

        return $stats;
    }
}
