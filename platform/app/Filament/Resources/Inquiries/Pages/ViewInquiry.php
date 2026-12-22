<?php

namespace App\Filament\Resources\Inquiries\Pages;

use App\Filament\Resources\Inquiries\InquiryResource;
use App\Filament\Support\AccessActions;
use Filament\Resources\Pages\ViewRecord;

class ViewInquiry extends ViewRecord
{
    protected static string $resource = InquiryResource::class;

    public function getTitle(): string
    {
        return $this->getRecord()->topic->label().' - '.$this->getRecord()->name;
    }

    public function getBreadcrumb(): string
    {
        return $this->getRecord()->name;
    }

    protected function getHeaderActions(): array
    {
        return [
            AccessActions::giveRequested(),
            InquiryResource::whatsappAction(),
            InquiryResource::emailAction(),
            InquiryResource::noteAction(),
            InquiryResource::answeredAction(),
            InquiryResource::waitingAction(),
        ];
    }
}
