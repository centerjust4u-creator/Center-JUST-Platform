<?php

namespace App\Filament\Resources\Payments\Pages;

use App\Enums\PaymentStatus;
use App\Filament\Resources\Payments\PaymentResource;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListPayments extends ListRecords
{
    protected static string $resource = PaymentResource::class;

    public function getTitle(): string
    {
        return __('Payments');
    }

    public function getTabs(): array
    {
        $only = fn (PaymentStatus ...$statuses) => fn (Builder $query) => $query->whereIn('status', $statuses);

        return [
            'pending' => Tab::make(__('To check'))->modifyQueryUsing($only(PaymentStatus::Pending)),
            'approved' => Tab::make(__('Approved'))->modifyQueryUsing($only(PaymentStatus::Approved)),
            'refused' => Tab::make(__('Not accepted'))->modifyQueryUsing($only(PaymentStatus::Rejected, PaymentStatus::Reversed)),
            'all' => Tab::make(__('All')),
        ];
    }
}
