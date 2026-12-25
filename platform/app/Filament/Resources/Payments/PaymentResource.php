<?php

namespace App\Filament\Resources\Payments;

use App\Enums\PaymentStatus;
use App\Filament\Support\AdminMenu;
use App\Filament\Support\Fields;
use App\Models\Course;
use App\Models\Payment;
use BackedEnum;
use Filament\Actions\ViewAction;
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
use Illuminate\Support\HtmlString;
use UnitEnum;

/** The transfers students say they made. Approving one opens the course; see PaymentActions. */
class PaymentResource extends Resource
{
    protected static ?string $model = Payment::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static string|UnitEnum|null $navigationGroup = AdminMenu::Payments;

    protected static ?int $navigationSort = 1;

    public static function getModelLabel(): string
    {
        return __('payment');
    }

    public static function getPluralModelLabel(): string
    {
        return __('payments');
    }

    public static function getNavigationLabel(): string
    {
        return __('Payments');
    }

    public static function getNavigationBadge(): ?string
    {
        return (string) Payment::pending()->count() ?: null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return __('Waiting to be checked');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['student.user', 'course', 'proof', 'decisions.decider', 'subscription']);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->columns(['lg' => 2])->components([
            Section::make(__('Payment'))->columns(2)->components([
                TextEntry::make('warning')->hiddenLabel()->columnSpanFull()->color('danger')->weight('bold')->icon(Heroicon::OutlinedExclamationTriangle)
                    ->state(fn (Payment $record) => self::warning($record))->visible(fn (Payment $record) => self::warning($record) !== null),
                TextEntry::make('status')->label(__('State'))->badge(),
                TextEntry::make('price_egp')->label(__('Price'))->weight('bold')->state(fn (Payment $record) => $record->price()),
                TextEntry::make('reference')->label(__('Transaction number'))->weight('bold')->copyable()->extraAttributes(['dir' => 'ltr', 'class' => 'cj-ltr']),
                TextEntry::make('received_egp')->label(__('Money received'))->state(fn (Payment $record) => $record->received_egp === null ? null : $record->received())->placeholder(__('Not confirmed')),
                TextEntry::make('course_title')->label(__('Course'))->state(fn (Payment $record) => $record->course->text('title')),
                TextEntry::make('created_at')->label(__('Sent'))->dateTime(),
                TextEntry::make('student.user.name')->label(__('Student'))->weight('bold'),
                TextEntry::make('student.user.phone')->label(__('Phone number'))->placeholder(__('Not given'))->copyable()->extraAttributes(['dir' => 'ltr', 'class' => 'cj-ltr']),
                TextEntry::make('student.user.email')->label(__('Email address'))->copyable()->extraAttributes(['dir' => 'ltr', 'class' => 'cj-ltr']),
                TextEntry::make('study_mode')->label(__('Study mode'))->placeholder(__('No preference')),
                TextEntry::make('period')->label(__('Access opened by this payment'))->columnSpanFull()->placeholder(__('None'))
                    ->state(fn (Payment $record) => ($period = $record->subscription) ? $period->starts_on->translatedFormat('j F Y').' - '.($period->ends_on?->translatedFormat('j F Y') ?? __('No end date')) : null),
                TextEntry::make('message')->label(__('Message'))->columnSpanFull()->placeholder(__('No message'))->extraAttributes(['dir' => 'auto'])
                    ->formatStateUsing(fn (string $state) => new HtmlString(nl2br(e($state)))),
            ]),
            Section::make(__('Receipt'))->components([ViewEntry::make('receipt')->hiddenLabel()->view('admin.payment-receipt')]),
            Section::make(__('Decisions'))->columnSpanFull()->visible(fn (Payment $record) => $record->decisions->isNotEmpty())
                ->components([ViewEntry::make('history')->hiddenLabel()->view('admin.payment-decisions')]),
        ]);
    }

    /** Something to look at before deciding. */
    private static function warning(Payment $record): ?string
    {
        $twins = $record->twins()->with('student.user')->get();

        return match (true) {
            $record->status !== PaymentStatus::Pending => null,
            ($twin = $twins->firstWhere('status', PaymentStatus::Approved)) !== null => __('This transaction number is already approved for :student.', ['student' => $twin->student->user->name]),
            ($twin = $twins->first(fn (Payment $twin) => $twin->student_id !== $record->student_id)) !== null => __('Another student, :student, sent the same transaction number.', ['student' => $twin->student->user->name]),
            default => null,
        };
    }

    /** @return list<TextColumn> */
    public static function columns(bool $student = true): array
    {
        $like = fn (Builder $query) => $query->getConnection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';

        return [
            TextColumn::make('student.user.name')->label(__('Student'))->weight('medium')->wrap()->visible($student)
                ->searchable(query: fn (Builder $query, string $search) => $query->whereHas('student.user',
                    fn (Builder $query) => $query->whereAny(['name', 'email', 'phone'], $like($query), "%$search%")))
                ->description(fn (Payment $record) => $record->course->text('title')),
            TextColumn::make('course_title')->label(__('Course'))->weight('medium')->wrap()->visible(! $student)->state(fn (Payment $record) => $record->course->text('title')),
            TextColumn::make('amount')->label(__('Amount'))->state(fn (Payment $record) => $record->received()),
            TextColumn::make('reference')->label(__('Transaction number'))->extraAttributes(['dir' => 'ltr', 'class' => 'cj-ltr'])->visibleFrom('md')
                ->searchable(query: fn (Builder $query, string $search) => ($clean = Payment::cleanReference($search)) === '' ? $query : $query->where('reference', 'like', "%$clean%")),
            TextColumn::make('created_at')->label(__('Sent'))->dateTime()->sortable()->visibleFrom('sm'),
            TextColumn::make('status')->label(__('State'))->badge(),
        ];
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns(self::columns())
            ->filters([
                SelectFilter::make('course_id')->label(__('Course'))
                    ->options(fn () => Course::with('academicYear')->orderBy('position')->get()->mapWithKeys(fn (Course $course) => [$course->id => $course->titleAndYear()])),
            ])
            ->recordActions([ViewAction::make()->label(__('Open'))])
            ->emptyStateIcon(Heroicon::OutlinedBanknotes)
            ->emptyStateHeading(__('Nothing here'))
            ->emptyStateDescription(__('Payments that students send from the website appear here.'));
    }

    public static function whatsappUrl(Payment $record): ?string
    {
        return Fields::whatsappUrl($record->student->user->phone);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListPayments::route('/'), 'view' => Pages\ViewPayment::route('/{record}')];
    }
}
