<?php

namespace App\Filament\Resources\Students\Pages;

use App\Filament\Resources\Inquiries\InquiryResource;
use App\Filament\Resources\Students\StudentResource;
use App\Filament\Support\AccountActions;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewStudent extends ViewRecord
{
    protected static string $resource = StudentResource::class;

    protected function getHeaderActions(): array
    {
        return [InquiryResource::writeAction(), EditAction::make(), AccountActions::invitation(), AccountActions::activation()];
    }
}
