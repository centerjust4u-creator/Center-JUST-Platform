<?php

namespace App\Filament\Teach\Widgets;

use App\Enums\AttemptState;
use App\Filament\Resources\CourseContent\CourseContentResource;
use App\Filament\Resources\Enrollments\EnrollmentResource;
use App\Filament\Resources\ExamResults\ExamResultResource;
use App\Filament\Resources\Inquiries\InquiryResource;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lecture;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class TeachingOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected static bool $isLazy = false;

    protected ?string $pollingInterval = null;

    protected function getStats(): array
    {
        $mine = fn ($query) => $query->taughtBy(auth()->user());
        $lectures = Lecture::whereHas('course', $mine);
        $drafts = $lectures->clone()->where('status', 'draft')->count();
        $students = Enrollment::active()->whereHas('course', $mine)->select('enrollments.*')->withProgress()->get();

        return [
            Stat::make(__('My courses'), Course::taughtBy(auth()->user())->count())
                ->icon(Heroicon::OutlinedRectangleStack)->url(CourseContentResource::getUrl()),
            Stat::make(__('Published lectures'), $lectures->clone()->published()->count())
                ->description(__(':count drafts', ['count' => $drafts]))
                ->icon(Heroicon::OutlinedPlayCircle)->url(CourseContentResource::getUrl()),
            Stat::make(__('Students studying now'), $students->unique('student_id')->count())
                ->description(__('Average progress: :percent%', ['percent' => (int) round($students->avg(fn (Enrollment $record) => $record->percent()) ?? 0)]))
                ->icon(Heroicon::OutlinedAcademicCap)->url(EnrollmentResource::getUrl()),
            ...(ExamResultResource::canViewAny() ? [Stat::make(__('Papers to mark'), $waiting = ExamResultResource::getEloquentQuery()->waitingForMarks()->count())
                ->description($waiting ? __('Open them and give the marks') : __('Everything is marked'))
                ->icon(Heroicon::OutlinedCheckBadge)->color($waiting ? 'warning' : 'success')
                ->url(ExamResultResource::getUrl('index', $waiting ? ['filters' => ['state' => ['value' => AttemptState::WaitingForMarks->value]]] : []))] : []),
            Stat::make(__('Questions waiting'), $asked = InquiryResource::getEloquentQuery()->whereNull('handled_at')->count())
                ->description($asked ? __('Open them and reply') : __('Everything is answered'))
                ->icon(Heroicon::OutlinedInbox)->color($asked ? 'warning' : 'success')->url(InquiryResource::getUrl()),
        ];
    }
}
