<?php

namespace App\Filament\Resources\Inquiries\Pages;

use App\Filament\Resources\Inquiries\InquiryResource;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListInquiries extends ListRecords
{
    protected static string $resource = InquiryResource::class;

    public function getTitle(): string
    {
        return InquiryResource::getNavigationLabel();
    }

    public function getTabs(): array
    {
        return [
            'waiting' => Tab::make(__('Waiting'))->modifyQueryUsing(fn (Builder $query) => $query->whereNull('handled_at')),
            'answered' => Tab::make(__('Answered'))->modifyQueryUsing(fn (Builder $query) => $query->whereNotNull('handled_at')),
            'all' => Tab::make(__('All')),
        ];
    }
}
