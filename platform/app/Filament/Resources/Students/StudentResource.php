<?php

namespace App\Filament\Resources\Students;

use App\Filament\Support\AccountActions;
use App\Filament\Support\AdminMenu;
use App\Filament\Support\Fields;
use App\Models\AcademicYear;
use App\Models\Student;
use BackedEnum;
use Filament\Actions\BulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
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
use UnitEnum;

class StudentResource extends Resource
{
    protected static ?string $model = Student::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string|UnitEnum|null $navigationGroup = AdminMenu::Students;

    protected static ?int $navigationSort = 2;

    public static function getModelLabel(): string
    {
        return __('student');
    }

    public static function getPluralModelLabel(): string
    {
        return __('students');
    }

    public static function getNavigationLabel(): string
    {
        return __('Students');
    }

    public static function hasRecordTitle(): bool
    {
        return true;
    }

    public static function getRecordTitle($record): ?string
    {
        return $record?->user->name;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['user', 'academicYear']);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make(__('Student details'))->columns(2)
                ->description(fn (string $operation) => $operation === 'create' ? __('The student receives an email with a link to choose a password.') : null)
                ->components([
                    ...Fields::person(),
                    Select::make('academic_year_id')->label(__('Academic year'))->required()->options(fn (?Student $record) => AcademicYear::where('is_active', true)
                        ->orWhere('id', $record?->academic_year_id)->orderBy('position')->get()->mapWithKeys(fn ($year) => [$year->id => $year->text('name')])),
                    Select::make('locale')->label(__('Language'))->options(['en' => 'English', 'ar' => 'العربية'])->default('en')->required()->visibleOn('create'),
                ]),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make(__('Student details'))->columns(['sm' => 2, 'lg' => 3])->components([
                TextEntry::make('user.name')->label(__('Full name'))->weight('bold'),
                TextEntry::make('user.phone')->label(__('Phone number'))->placeholder(__('Not given'))->copyable()->extraAttributes(['dir' => 'ltr', 'class' => 'cj-ltr'])
                    ->url(fn (Student $record) => Fields::whatsappUrl($record->user->phone), shouldOpenInNewTab: true),
                TextEntry::make('user.email')->label(__('Email address'))->copyable()->extraAttributes(['dir' => 'ltr', 'class' => 'cj-ltr']),
                TextEntry::make('year')->label(__('Academic year'))->state(fn (Student $record) => $record->academicYear->text('name')),
                TextEntry::make('created_at')->label(__('Joined'))->dateTime(),
                TextEntry::make('video_rule')->label(__('Accepted the rule for videos'))->dateTime()->placeholder(__('Not yet'))
                    ->state(fn (Student $record) => $record->videoAgreements()->max('created_at')),
                TextEntry::make('state')->label(__('State'))->badge()
                    ->state(fn (Student $record) => AccountActions::state($record->user))->color(fn (Student $record) => AccountActions::color($record->user)),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('user.name')->label(__('Full name'))->weight('medium')->wrap()->sortable()
                    ->searchable(query: fn (Builder $query, string $search) => $query->whereHas('user',
                        fn (Builder $query) => $query->whereAny(['name', 'email', 'phone'], $query->getConnection()->getDriverName() === 'pgsql' ? 'ilike' : 'like', "%$search%"))),
                TextColumn::make('user.phone')->label(__('Phone number'))->placeholder('-')->extraAttributes(['dir' => 'ltr', 'class' => 'cj-ltr'])->visibleFrom('md'),
                TextColumn::make('user.email')->label(__('Email address'))->visibleFrom('lg'),
                TextColumn::make('year')->label(__('Academic year'))->state(fn (Student $record) => $record->academicYear->text('name')),
                TextColumn::make('created_at')->label(__('Joined'))->date()->sortable()->visibleFrom('lg'),
                TextColumn::make('state')->label(__('State'))->badge()->visibleFrom('sm')
                    ->state(fn (Student $record) => AccountActions::state($record->user))->color(fn (Student $record) => AccountActions::color($record->user)),
            ])
            ->filters([
                SelectFilter::make('academic_year_id')->label(__('Academic year'))
                    ->options(fn () => AcademicYear::orderBy('position')->get()->mapWithKeys(fn ($year) => [$year->id => $year->text('name')])),
                SelectFilter::make('state')->label(__('State'))
                    ->options(['active' => __('Active'), 'unconfirmed' => __('Email not confirmed'), 'deactivated' => __('Deactivated')])
                    ->query(fn (Builder $query, array $data) => match ($data['value'] ?? null) {
                        'active' => $query->whereHas('user', fn ($query) => $query->whereNull('deactivated_at')->whereNotNull('email_verified_at')),
                        'unconfirmed' => $query->whereHas('user', fn ($query) => $query->whereNull('deactivated_at')->whereNull('email_verified_at')),
                        'deactivated' => $query->whereHas('user', fn ($query) => $query->whereNotNull('deactivated_at')),
                        default => $query,
                    }),
            ])
            ->recordActions([ViewAction::make(), EditAction::make()])
            ->toolbarActions([
                BulkAction::make('changeYear')->label(__('Change academic year'))->icon(Heroicon::OutlinedAcademicCap)
                    ->modalDescription(__('They will see only the courses of the new year. Courses already open for them stay open.'))
                    ->schema([Select::make('academic_year_id')->label(__('New academic year'))->required()
                        ->options(fn () => AcademicYear::active()->get()->mapWithKeys(fn ($year) => [$year->id => $year->text('name')]))])
                    ->authorizeIndividualRecords('update')->deselectRecordsAfterCompletion()
                    ->action(fn (Collection $records, array $data) => $records->each->update($data))
                    ->successNotificationTitle(__('The academic year is changed')),
            ])
            ->emptyStateHeading(__('No students yet'))
            ->emptyStateDescription(__('Students who register on the website appear here.'));
    }

    public static function getRelations(): array
    {
        return [RelationManagers\EnrollmentsRelationManager::class, RelationManagers\PaymentsRelationManager::class, RelationManagers\RequestsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListStudents::route('/'),
            'create' => Pages\CreateStudent::route('/create'),
            'view' => Pages\ViewStudent::route('/{record}'),
            'edit' => Pages\EditStudent::route('/{record}/edit'),
        ];
    }
}
