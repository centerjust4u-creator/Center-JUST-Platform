<?php

namespace App\Filament\Resources\Payments\Pages;

use App\Filament\Resources\Payments\PaymentResource;
use App\Filament\Support\PaymentActions;
use Filament\Resources\Pages\ViewRecord;

class ViewPayment extends ViewRecord
{
    protected static string $resource = PaymentResource::class;

    public function getTitle(): string
    {
        return $this->getRecord()->student->user->name.' - '.$this->getRecord()->course->text('title');
    }

    public function getBreadcrumb(): string
    {
        return $this->getRecord()->student->user->name;
    }

    protected function getHeaderActions(): array
    {
        return [PaymentActions::approve(), PaymentActions::reject(), PaymentActions::whatsapp(), PaymentActions::reverse()];
    }
}
