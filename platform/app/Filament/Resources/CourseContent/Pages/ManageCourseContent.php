<?php

namespace App\Filament\Resources\CourseContent\Pages;

use App\Filament\Resources\CourseContent\CourseContentResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

class ManageCourseContent extends ViewRecord
{
    protected static string $resource = CourseContentResource::class;

    public function getTitle(): string
    {
        return $this->getRecord()->text('title');
    }

    public function getBreadcrumb(): string
    {
        return __('Lectures and materials');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('preview')->label(__('See it as a student'))->icon(Heroicon::OutlinedEye)->color('gray')
                ->url(route('learn.course', $this->getRecord()), shouldOpenInNewTab: true),
        ];
    }
}
