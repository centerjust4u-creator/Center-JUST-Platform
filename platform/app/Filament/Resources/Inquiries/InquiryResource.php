<?php

namespace App\Filament\Resources\Inquiries;

use App\Enums\InquiryTopic;
use App\Enums\Permission;
use App\Filament\Support\AdminMenu;
use App\Filament\Support\Fields;
use App\Models\Enrollment;
use App\Models\Inquiry;
use App\Models\Student;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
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

/**
 * Requests for a place, messages from the contact form and from students, and our answers.
 * In the instructors' pages: only questions about their own courses, without the students' addresses and numbers.
 */
class InquiryResource extends Resource
{
    protected static ?string $model = Inquiry::class;

    protected static ?string $slug = 'requests';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInbox;

    protected static ?int $navigationSort = 1;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return AdminMenu::group(AdminMenu::Students);
    }

    public static function getNavigationSort(): ?int
    {
        return AdminMenu::isTeaching() ? 6 : 1;
    }

    public static function hasRecordTitle(): bool
    {
        return true;
    }

    public static function getRecordTitle($record): ?string
    {
        return $record?->name;
    }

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
        return AdminMenu::isTeaching() ? __('Messages') : __('Requests and messages');
    }

    public static function getNavigationBadge(): ?string
    {
        return (string) self::getEloquentQuery()->whereNull('handled_at')->count() ?: null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return __('Waiting for an answer');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['course', 'academicYear', 'handler', 'user'])
            ->when(AdminMenu::isTeaching(), fn (Builder $query) => $query->aboutCoursesOf(auth()->user()));
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make(__('Who is asking'))->columns(['sm' => 2, 'lg' => 3])->visible(! AdminMenu::isTeaching())->components([
                TextEntry::make('name')->label(__('Full name'))->weight('bold'),
                TextEntry::make('phone')->label(__('Phone number'))->placeholder(__('Not given'))->copyable()->extraAttributes(['dir' => 'ltr', 'class' => 'cj-ltr']),
                TextEntry::make('email')->label(__('Email address'))->copyable()->extraAttributes(['dir' => 'ltr', 'class' => 'cj-ltr']),
                TextEntry::make('locale')->label(__('Language'))->formatStateUsing(fn (string $state) => $state === 'ar' ? 'العربية' : 'English'),
                TextEntry::make('user_id')->label(__('Account'))->state(fn (Inquiry $record) => $record->user_id ? __('Has an account') : __('No account')),
            ]),
            Section::make(__('Conversation'))->visible(fn (Inquiry $record) => $record->messages->isNotEmpty())
                ->components([ViewEntry::make('conversation')->hiddenLabel()->view('admin.conversation')]),
            Section::make(__('What they ask for'))->visible(fn (Inquiry $record) => $record->topic !== InquiryTopic::FromCenter)->columns(['sm' => 2, 'lg' => 3])->components([
                TextEntry::make('topic')->label(__('Subject of the message')),
                TextEntry::make('course')->label(__('Course'))->state(fn (Inquiry $record) => $record->course?->text('title'))->placeholder('-'),
                TextEntry::make('year')->label(__('Academic year'))->state(fn (Inquiry $record) => $record->academicYear?->text('name'))->placeholder('-'),
                TextEntry::make('study_mode')->label(__('Study mode'))->placeholder(__('No preference')),
                TextEntry::make('created_at')->label(__('Sent'))->dateTime(),
                self::freeText('message')->label(__('Message'))->placeholder(__('No message'))->visible(fn (Inquiry $record) => $record->messages->isEmpty()),
            ]),
            Section::make(__('Our answer'))->columns(['sm' => 2, 'lg' => 3])->components([
                self::stateEntry(),
                TextEntry::make('handled_at')->label(__('Answered on'))->dateTime()->placeholder('-'),
                TextEntry::make('handler.name')->label(__('Answered by'))->placeholder('-'),
                self::freeText('staff_note')->label(__('Our private note'))->placeholder(__('No note yet'))->visible(! AdminMenu::isTeaching()),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')->label(__('Full name'))->weight('medium')->searchable(AdminMenu::isTeaching() ? ['name'] : ['name', 'email', 'phone'])->wrap(),
                TextColumn::make('topic')->label(__('About'))->wrap()
                    ->description(fn (Inquiry $record) => $record->course?->text('title')),
                TextColumn::make('phone')->label(__('Phone number'))->placeholder('-')->extraAttributes(['dir' => 'ltr', 'class' => 'cj-ltr'])->visibleFrom('md')->visible(! AdminMenu::isTeaching()),
                TextColumn::make('created_at')->label(__('Sent'))->dateTime()->sortable()->visibleFrom('sm'),
                TextColumn::make('handled_at')->label(__('State'))->badge()->sortable()
                    ->state(fn (Inquiry $record) => self::state($record))->color(fn (Inquiry $record) => self::color($record)),
            ])
            ->filters([
                SelectFilter::make('topic')->label(__('About'))->options(InquiryTopic::class)->visible(! AdminMenu::isTeaching()),
                SelectFilter::make('course_id')->label(__('Course'))
                    ->relationship('course', 'title_en', fn (Builder $query) => $query->with('academicYear')->when(AdminMenu::isTeaching(), fn (Builder $query) => $query->taughtBy(auth()->user())))->getOptionLabelFromRecordUsing(fn ($record) => $record->titleAndYear()),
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

    public static function answerAction(): Action
    {
        return Action::make('answer')->label(__('Write an answer'))->icon(Heroicon::OutlinedPaperAirplane)
            ->authorize('update')
            ->modalDescription(fn (Inquiry $record) => $record->user?->student !== null
                ? __('The student gets your answer by email and in the learning portal, and can write again.')
                : __('Your answer goes out by email. If the person replies, the reply comes to the center\'s mailbox.'))
            ->modalSubmitActionLabel(__('Send the answer'))
            ->schema([self::body()])
            ->action(fn (Inquiry $record, array $data) => $record->answer($data['body'], auth()->user()))
            ->successNotificationTitle(__('Your answer is on its way'));
    }

    /** Begins a conversation with one student; from an instructor it is about the course. */
    public static function writeAction(): Action
    {
        $student = fn (Student|Enrollment $record) => $record instanceof Enrollment ? $record->student : $record;

        return Action::make('write')->label(__('Write to the student'))->icon(Heroicon::OutlinedPencilSquare)->color('gray')
            ->authorize(fn (Student|Enrollment $record) => auth()->user()->can(Permission::ManageSupport)
                || ($record instanceof Enrollment && auth()->user()->teaches() && $record->course()->taughtBy(auth()->user())->exists()))
            ->visible(fn (Student|Enrollment $record) => $student($record)->user->deactivated_at === null)
            ->modalDescription(__('The student gets your message by email and in the learning portal, and can answer.'))
            ->modalSubmitActionLabel(__('Send message'))
            ->schema([self::body()])
            ->action(fn (Student|Enrollment $record, array $data) => Inquiry::begin($student($record)->user, $data['body'], auth()->user(), $record instanceof Enrollment ? $record->course : null))
            ->successNotificationTitle(__('Your message is on its way'));
    }

    private static function body(): Textarea
    {
        return Textarea::make('body')->label(__('Your message'))->required()->rows(7)->maxLength(5000)->extraInputAttributes(['dir' => 'auto']);
    }

    public static function whatsappAction(): Action
    {
        return Action::make('whatsapp')->label(__('Reply on WhatsApp'))->icon(Heroicon::OutlinedChatBubbleLeftRight)->color('success')
            ->visible(fn (Inquiry $record) => ! AdminMenu::isTeaching() && Fields::whatsappUrl($record->phone) !== null)
            ->url(fn (Inquiry $record) => Fields::whatsappUrl($record->phone), shouldOpenInNewTab: true);
    }

    public static function emailAction(): Action
    {
        return Action::make('email')->label(__('Reply by email'))->icon(Heroicon::OutlinedEnvelope)->color('gray')->visible(! AdminMenu::isTeaching())
            ->url(fn (Inquiry $record) => 'https://mail.google.com/mail/?'.http_build_query([
                'view' => 'cm', 'fs' => 1, 'to' => $record->email, 'su' => 'CENTER JUST',
            ]), shouldOpenInNewTab: true);
    }

    public static function answeredAction(): Action
    {
        return Action::make('answered')->label(__('Mark as answered'))->icon(Heroicon::OutlinedCheckCircle)->color('gray')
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
            ->authorize('update')->visible(! AdminMenu::isTeaching())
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
