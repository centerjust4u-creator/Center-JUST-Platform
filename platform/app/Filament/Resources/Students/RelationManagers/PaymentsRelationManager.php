<?php

namespace App\Filament\Resources\Students\RelationManagers;

use App\Filament\Resources\Payments\PaymentResource;
use App\Models\Payment;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/** Shown only to people who may see payments. */
class PaymentsRelationManager extends RelationManager
{
    protected static string $relationship = 'payments';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('Payments');
    }

    public function table(Table $table): Table
    {
        return $table
            ->modelLabel(__('payment'))->pluralModelLabel(__('payments'))
            ->heading(__('Payments'))
            ->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn ($query) => $query->with('course'))
            ->columns(PaymentResource::columns(student: false))
            ->recordUrl(fn (Payment $record) => PaymentResource::getUrl('view', ['record' => $record]))
            ->emptyStateHeading(__('This student has not sent a payment yet'));
    }
}
