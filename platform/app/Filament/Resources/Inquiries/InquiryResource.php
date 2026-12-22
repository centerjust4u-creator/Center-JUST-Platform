<?php

namespace App\Filament\Resources\Inquiries;

use App\Enums\InquiryTopic;
use App\Filament\Support\AdminMenu;
use App\Filament\Support\Fields;
use App\Models\Inquiry;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;
use UnitEnum;

/** Students' requests for a place, and messages from the contact form. */
class InquiryResource extends Resource
{
    protected static ?string $model = Inquiry::class;

    protected static ?string $slug = 'requests';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInbox;

    protected static string|UnitEnum|null $navigationGroup = AdminMenu::Students;

    protected static ?int $navigationSort = 1;

    public static function getModelLabel(): string
    {
        return __('request');
    }

    public static function getPluralModelLabel(): string
    {
        return __('requests');
    }

    public static function getNavigationLabel(): string
    {
        return __('Requests and messages');
    }

    public static function getNavigationBadge(): ?string
    {
        return (string) Inquiry::whereNull('handled_at')->count() ?: null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return __('Waiting for an answer');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['course', 'academicYear', 'handler']);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make(__('Who is asking'))->columns(['sm' => 2, 'lg' => 3])->components([
                TextEntry::make('name')->label(__('Full name'))->weight('bold'),
                TextEntry::make('phone')->label(__('Phone number'))->placeholder(__('Not given'))->copyable()->extraAttributes(['dir' => 'ltr', 'class' => 'cj-ltr']),
                TextEntry::make('email')->label(__('Email address'))->copyable()->extraAttributes(['dir' => 'ltr', 'class' => 'cj-ltr']),
                TextEntry::make('locale')->label(__('Language'))->formatStateUsing(fn (string $state) => $state === 'ar' ? 'العربية' : 'English'),
                TextEntry::make('user_id')->label(__('Account'))->state(fn (Inquiry $record) => $record->user_id ? __('Has an account') : __('No account')),
            ]),
            Section::make(__('What they ask for'))->columns(['sm' => 2, 'lg' => 3])->components([
                TextEntry::make('topic')->label(__('Subject of the message')),
                TextEntry::make('course')->label(__('Course'))->state(fn (Inquiry $record) => $record->course?->text('title'))->placeholder('-'),
                TextEntry::make('year')->label(__('Academic year'))->state(fn (Inquiry $record) => $record->academicYear?->text('name'))->placeholder('-'),
                TextEntry::make('study_mode')->label(__('Study mode'))->placeholder(__('No preference')),
                TextEntry::make('created_at')->label(__('Sent'))->dateTime(),
                self::freeText('message')->label(__('Message'))->placeholder(__('No message')),
            ]),
            Section::make(__('Our answer'))->columns(['sm' => 2, 'lg' => 3])->components([
                self::stateEntry(),
                TextEntry::make('handled_at')->label(__('Answered on'))->dateTime()->placeholder('-'),
                TextEntry::make('handler.name')->label(__('Answered by'))->placeholder('-'),
                self::freeText('staff_note')->label(__('Our private note'))->placeholder(__('No note yet')),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')->label(__('Full name'))->weight('medium')->searchable(['name', 'email', 'phone'])->wrap(),
                TextColumn::make('topic')->label(__('About'))->wrap()
                    ->description(fn (Inquiry $record) => $record->course?->text('title')),
                TextColumn::make('phone')->label(__('Phone number'))->placeholder('-')->extraAttributes(['dir' => 'ltr', 'class' => 'cj-ltr'])->visibleFrom('md'),
                TextColumn::make('created_at')->label(__('Sent'))->dateTime()->sortable()->visibleFrom('sm'),
                TextColumn::make('handled_at')->label(__('State'))->badge()->sortable()
                    ->state(fn (Inquiry $record) => self::state($record))->color(fn (Inquiry $record) => self::color($record)),
            ])
            ->filters([
                SelectFilter::make('topic')->label(__('About'))->options(InquiryTopic::class),
                SelectFilter::make('course_id')->label(__('Course'))
                    ->relationship('course', 'title_en')->getOptionLabelFromRecordUsing(fn ($record) => $record->text('title')),
            ])
            ->recordActions([ViewAction::make()])
            ->toolbarActions([
                BulkAction::make('markAnswered')->label(__('Mark as answered'))->icon(Heroicon::OutlinedCheckCircle)->color('success')
                    ->requiresConfirmation()->deselectRecordsAfterCompletion()
                    ->authorizeIndividualRecords('update')
                    ->action(fn (Collection $records) => $records->whereNull('handled_at')->each->markAnswered(auth()->user()))
                    ->successNotificationTitle(__('Marked as answered')),
            ])
            ->emptyStateIcon(Heroicon::OutlinedInbox)
            ->emptyStateHeading(__('Nothing here'))
            ->emptyStateDescription(__('New course requests and messages from the website appear here.'));
    }

    public static function whatsappAction(): Action
    {
        return Action::make('whatsapp')->label(__('Reply on WhatsApp'))->icon(Heroicon::OutlinedChatBubbleLeftRight)->color('success')
            ->visible(fn (Inquiry $record) => Fields::whatsappUrl($record->phone) !== null)
            ->url(fn (Inquiry $record) => Fields::whatsappUrl($record->phone), shouldOpenInNewTab: true);
    }

    public static function emailAction(): Action
    {
        return Action::make('email')->label(__('Reply by email'))->icon(Heroicon::OutlinedEnvelope)->color('gray')
            ->url(fn (Inquiry $record) => 'https://mail.google.com/mail/?'.http_build_query([
                'view' => 'cm', 'fs' => 1, 'to' => $record->email, 'su' => 'CENTER JUST',
            ]), shouldOpenInNewTab: true);
    }

    public static function answeredAction(): Action
    {
        return Action::make('answered')->label(__('Mark as answered'))->icon(Heroicon::OutlinedCheckCircle)->color('primary')
            ->authorize('update')->visible(fn (Inquiry $record) => $record->handled_at === null)
            ->requiresConfirmation()
            ->modalDescription(__('The student will see "Answered" beside this request. This does not open the course or confirm a payment.'))
            ->action(fn (Inquiry $record) => $record->markAnswered(auth()->user()))
            ->successNotificationTitle(__('Marked as answered'));
    }

    public static function waitingAction(): Action
    {
        return Action::make('waiting')->label(__('Mark as waiting again'))->icon(Heroicon::OutlinedArrowUturnLeft)->color('gray')
            ->authorize('update')->visible(fn (Inquiry $record) => $record->handled_at !== null)
            ->requiresConfirmation()
            ->action(fn (Inquiry $record) => $record->markWaiting())
            ->successNotificationTitle(__('Marked as waiting'));
    }

    public static function noteAction(): Action
    {
        return Action::make('note')->label(__('Write a private note'))->icon(Heroicon::OutlinedPencilSquare)->color('gray')
            ->authorize('update')
            ->fillForm(fn (Inquiry $record) => ['staff_note' => $record->staff_note])
            ->schema([
                Textarea::make('staff_note')->label(__('Our private note'))->rows(5)->maxLength(5000)
                    ->helperText(__('Only staff can read this.'))->extraInputAttributes(['dir' => 'auto']),
            ])
            ->action(fn (Inquiry $record, array $data) => $record->update($data))
            ->successNotificationTitle(__('Note saved'));
    }

    public static function state(Inquiry $record): string
    {
        return $record->handled_at ? __('Answered') : __('Waiting');
    }

    public static function color(Inquiry $record): string
    {
        return $record->handled_at ? 'success' : 'warning';
    }

    /** Text exactly as the person typed it, line breaks included. */
    private static function freeText(string $name): TextEntry
    {
        return TextEntry::make($name)->columnSpanFull()->extraAttributes(['dir' => 'auto'])
            ->formatStateUsing(fn (string $state) => new HtmlString(nl2br(e($state))));
    }

    private static function stateEntry(): TextEntry
    {
        return TextEntry::make('state')->label(__('State'))->badge()
            ->state(fn (Inquiry $record) => self::state($record))->color(fn (Inquiry $record) => self::color($record));
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListInquiries::route('/'),
            'view' => Pages\ViewInquiry::route('/{record}'),
        ];
    }
}
