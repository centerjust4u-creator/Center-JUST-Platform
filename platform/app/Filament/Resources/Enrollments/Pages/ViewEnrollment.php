<?php

namespace App\Filament\Resources\Enrollments\Pages;

use App\Filament\Resources\Enrollments\EnrollmentResource;
use App\Filament\Resources\Inquiries\InquiryResource;
use App\Filament\Support\AccessActions;
use Filament\Resources\Pages\ViewRecord;

class ViewEnrollment extends ViewRecord
{
    protected static string $resource = EnrollmentResource::class;

    public function getTitle(): string
    {
        return EnrollmentResource::getRecordTitle($this->getRecord());
    }

    protected function getHeaderActions(): array
    {
        return [InquiryResource::writeAction(), AccessActions::extend(), AccessActions::stop()];
    }
}
