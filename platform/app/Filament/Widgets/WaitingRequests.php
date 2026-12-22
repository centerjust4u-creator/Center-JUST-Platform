<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Inquiries\InquiryResource;
use App\Models\Inquiry;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class WaitingRequests extends TableWidget
{
    protected static ?int $sort = 2;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return InquiryResource::canViewAny();
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(Inquiry::query()->whereNull('handled_at')->with('course')->latest()->limit(5))
            ->heading(__('Newest requests waiting for you'))
            ->paginated(false)
            ->columns([
                TextColumn::make('name')->label(__('Full name'))->weight('medium')->wrap(),
                TextColumn::make('topic')->label(__('About'))->wrap()->description(fn (Inquiry $record) => $record->course?->text('title')),
                TextColumn::make('created_at')->label(__('Sent'))->since()->visibleFrom('sm'),
            ])
            ->headerActions([
                Action::make('all')->label(__('See all requests'))->link()->url(InquiryResource::getUrl()),
            ])
            ->recordUrl(fn (Inquiry $record) => InquiryResource::getUrl('view', ['record' => $record]))
            ->emptyStateIcon(Heroicon::OutlinedCheckCircle)
            ->emptyStateHeading(__('No requests are waiting'))
            ->emptyStateDescription(__('New course requests and messages from the website appear here.'));
    }
}
