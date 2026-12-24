<?php

namespace App\Filament\Support;

use App\Enums\PaymentStatus;
use App\Enums\RejectionReason;
use App\Filament\Resources\Payments\PaymentResource;
use App\Models\Payment;
use App\Models\Subscription;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;

/** What financial staff can decide about a payment. */
class PaymentActions
{
    public static function approve(): Action
    {
        $endless = fn (Payment $record) => ($access = $record->runningAccess()) !== null && $access->lastDay() === null;

        return Action::make('approve')->label(__('Approve'))->icon(Heroicon::OutlinedCheckCircle)->color('success')
            ->authorize('update')->visible(fn (Payment $record) => $record->status === PaymentStatus::Pending)
            ->modalHeading(__('Approve this payment'))->modalSubmitActionLabel(__('Approve and open the course'))->modalWidth('xl')
            ->modalDescription(fn (Payment $record) => __('First look in your InstaPay account and make sure that the transfer :reference has arrived. A receipt alone is not proof.', ['reference' => $record->reference]))
            ->fillForm(fn (Payment $record) => ['received' => $record->price_egp, 'ends_on' => $record->suggestedLastDay()?->toDateString()])
            ->schema([
                TextInput::make('received')->label(__('Money received'))->numeric()->required()->minValue(0.01)->maxValue(1000000)->step('0.01')->suffix(__('EGP'))
                    ->helperText(fn (Payment $record) => __('The price is :price. Change this only if another amount arrived.', ['price' => $record->price()])),
                DatePicker::make('ends_on')->label(__('Last day'))->hidden($endless)
                    ->minDate(fn (Payment $record) => $record->runningAccess()?->lastDay() ?? Subscription::today())
                    ->helperText(fn (Payment $record) => ($day = $record->runningAccess()?->lastDay())
                        ? __('The student already has this course until :date. The new days follow after it.', ['date' => $day->translatedFormat('j F Y')])
                        : __('The course opens today. An empty last day means it stays open.')),
            ])
            ->action(fn (Action $action, Payment $record, array $data) => AccessActions::orExplain($action, fn () => $record->approve(
                auth()->user(), $data['received'], filled($data['ends_on'] ?? null) ? CarbonImmutable::parse($data['ends_on']) : null)))
            ->successNotificationTitle(__('Payment approved. The course is open, and an email is on its way to the student'))
            ->successRedirectUrl(self::page(...));
    }

    public static function reject(): Action
    {
        return Action::make('reject')->label(__('Do not accept'))->icon(Heroicon::OutlinedXCircle)->color('danger')
            ->authorize('update')->visible(fn (Payment $record) => $record->status === PaymentStatus::Pending)
            ->modalHeading(__('Do not accept this payment'))->modalSubmitActionLabel(__('Send to the student'))->modalWidth('xl')
            ->modalDescription(__('The course stays closed. The student reads the reason and can send the payment again.'))
            ->schema([
                Select::make('reason')->label(__('Reason'))->options(RejectionReason::class)->required()->live(),
                Textarea::make('note')->label(__('Explain it to the student'))->rows(3)->maxLength(1000)
                    ->required(fn (Get $get) => $get('reason') === RejectionReason::Other)->extraInputAttributes(['dir' => 'auto']),
            ])
            ->action(fn (Action $action, Payment $record, array $data) => AccessActions::orExplain($action,
                fn () => $record->reject(auth()->user(), $data['reason'], $data['note'] ?? null)))
            ->successNotificationTitle(__('The student is told by email'))
            ->successRedirectUrl(self::page(...));
    }

    public static function reverse(): Action
    {
        return Action::make('reverse')->label(__('Take back the approval'))->icon(Heroicon::OutlinedArrowUturnLeft)->color('gray')
            ->authorize('update')->visible(fn (Payment $record) => $record->status === PaymentStatus::Approved)
            ->modalHeading(__('Take back the approval'))->modalSubmitActionLabel(__('Take it back'))->modalWidth('xl')
            ->modalDescription(__('Use this if the payment was approved by mistake. The access it opened is closed, and the payment no longer counts as money received. Both decisions stay on record.'))
            ->schema([
                Textarea::make('note')->label(__('Explain it to the student'))->rows(3)->required()->maxLength(1000)->extraInputAttributes(['dir' => 'auto']),
            ])
            ->action(fn (Action $action, Payment $record, array $data) => AccessActions::orExplain($action, fn () => $record->reverse(auth()->user(), $data['note'])))
            ->successNotificationTitle(__('Approval taken back. The student is told by email'))
            ->successRedirectUrl(self::page(...));
    }

    /** Opened again after a decision, so that the menu and every detail show it. */
    private static function page(Payment $record): string
    {
        return PaymentResource::getUrl('view', ['record' => $record]);
    }

    public static function whatsapp(): Action
    {
        return Action::make('whatsapp')->label(__('Write on WhatsApp'))->icon(Heroicon::OutlinedChatBubbleLeftRight)->color('gray')
            ->visible(fn (Payment $record) => PaymentResource::whatsappUrl($record) !== null)
            ->url(fn (Payment $record) => PaymentResource::whatsappUrl($record), shouldOpenInNewTab: true);
    }
}
