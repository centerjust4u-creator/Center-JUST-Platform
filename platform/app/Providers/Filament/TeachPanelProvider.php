<?php

namespace App\Providers\Filament;

use App\Filament\Resources\CourseContent\CourseContentResource;
use App\Filament\Resources\Enrollments\EnrollmentResource;
use App\Filament\Support\PanelLook;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;

/** The instructors' own pages at /teach. They show only the courses assigned to the signed-in instructor. */
class TeachPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return PanelLook::apply($panel)
            ->id('teach')
            ->path('teach')
            ->resources([CourseContentResource::class, EnrollmentResource::class])
            ->discoverWidgets(in: app_path('Filament/Teach/Widgets'), for: 'App\\Filament\\Teach\\Widgets')
            ->pages([Dashboard::class]);
    }
}
