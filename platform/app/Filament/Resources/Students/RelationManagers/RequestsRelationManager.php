<?php

namespace App\Filament\Resources\Students\RelationManagers;

use App\Filament\Resources\Inquiries\InquiryResource;
use App\Models\Inquiry;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class RequestsRelationManager extends RelationManager
{
    protected static string $relationship = 'requests';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('Requests and messages');
    }

    public function table(Table $table): Table
    {
        return $table
            ->modelLabel(__('request'))
            ->pluralModelLabel(__('requests'))
            ->heading(__('Requests and messages'))
            ->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn ($query) => $query->with('course'))
            ->columns([
                TextColumn::make('topic')->label(__('About'))->wrap()->description(fn (Inquiry $record) => $record->course?->text('title')),
                TextColumn::make('created_at')->label(__('Sent'))->dateTime()->sortable(),
                TextColumn::make('state')->label(__('State'))->badge()
                    ->state(fn (Inquiry $record) => InquiryResource::state($record))->color(fn (Inquiry $record) => InquiryResource::color($record)),
            ])
            ->recordUrl(fn (Inquiry $record) => InquiryResource::getUrl('view', ['record' => $record]))
            ->emptyStateHeading(__('This student has not sent a request yet'));
    }
}
