<?php

namespace App\Filament\Resources\Courses;

use App\Enums\CourseLanguage;
use App\Enums\CourseStatus;
use App\Enums\Term;
use App\Filament\Support\AdminMenu;
use App\Filament\Support\Fields;
use App\Models\AcademicYear;
use App\Models\Course;
use App\Models\Instructor;
use App\Models\Subject;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use UnitEnum;

class CourseResource extends Resource
{
    protected static ?string $model = Course::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|UnitEnum|null $navigationGroup = AdminMenu::Teaching;

    protected static ?int $navigationSort = 3;

    public static function getModelLabel(): string
    {
        return __('course');
    }

    public static function getPluralModelLabel(): string
    {
        return __('courses');
    }

    public static function getNavigationLabel(): string
    {
        return __('Courses');
    }

    public static function hasRecordTitle(): bool
    {
        return true;
    }

    public static function getRecordTitle($record): ?string
    {
        return $record?->text('title');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make(__('Course details'))->columns(2)->components([
                ...Fields::titles(fn (Get $get) => $get('language')),
                Select::make('academic_year_id')->label(__('Academic year'))->required()->live()
                    ->options(fn (?Course $record) => AcademicYear::where('is_active', true)->orWhere('id', $record?->academic_year_id)
                        ->orderBy('position')->get()->mapWithKeys(fn ($year) => [$year->id => $year->text('name')]))
                    ->afterStateUpdated(function (Get $get, Set $set, ?Course $record) {
                        if (! array_key_exists($get('subject_id') ?? '', self::subjects($get('academic_year_id'), $record))) {
                            $set('subject_id', null);
                        }
                    }),
                Select::make('subject_id')->label(__('Subject'))->required()->searchable()
                    ->options(fn (Get $get, ?Course $record) => self::subjects($get('academic_year_id'), $record))
                    ->placeholder(fn (Get $get) => blank($get('academic_year_id')) ? __('Choose the academic year first') : null)
                    ->helperText(__('Only subjects of the chosen year are listed. Add a missing one under "Subjects and chapters".')),
                Select::make('term')->label(__('Term'))->options(Term::class)->placeholder(__('Not decided yet'))
                    ->helperText(__('The website lists the courses of each year under First Term and Second Term.')),
                Select::make('language')->label(__('Language'))->options(CourseLanguage::class)->default(CourseLanguage::English)->required()->selectablePlaceholder(false)->live()
                    ->helperText(__('The language the course is taught in. On the Courses page, each year has a tab for each language. A course taught in Arabic shows its Arabic title on the English pages too. Only such a course needs Arabic titles.')),
                ...Fields::texts('description', __('English description'), __('Arabic description')),
                Select::make('instructors')->label(__('Instructors'))->multiple()->preload()->columnSpanFull()
                    ->relationship('instructors', 'name_en', fn ($query) => $query->orderBy('position'))
                    ->getOptionLabelFromRecordUsing(fn (Instructor $record) => $record->text('name'))
                    ->helperText(__('An instructor with a sign-in may work only on the courses chosen here.')),
            ]),
            Section::make(__('Price and dates'))->columns(2)->components([
                TextInput::make('price_egp')->label(__('Price in Egyptian pounds'))->numeric()->minValue(0)->maxValue(1000000)->step('0.01')->suffix(__('EGP'))
                    ->helperText(__('Students can pay for a course on the website once it has a price. Leave it empty and the website says "On request".')),
                TextInput::make('access_days')->label(__('Days of access after joining'))->integer()->minValue(1)->maxValue(3650)
                    ->helperText(__('Leave it empty if you have not decided yet.')),
                DatePicker::make('starts_on')->label(__('Start date')),
                DatePicker::make('ends_on')->label(__('End date'))->afterOrEqual('starts_on')
                    ->validationMessages(['after_or_equal' => __('The end date must not be before the start date.')]),
            ]),
            Section::make(__('On the website'))->columns(2)->components([
                Radio::make('status')->label(__('Publication'))->options(CourseStatus::class)->default(CourseStatus::Draft)->required()
                    ->descriptions([
                        CourseStatus::Draft->value => __('Only staff can see it.'),
                        CourseStatus::Published->value => __('Everyone can see it on the website.'),
                        CourseStatus::Archived->value => __('Hidden from the website. Its records are kept.'),
                    ]),
                Section::make()->contained(false)->components([
                    Toggle::make('is_enrollment_open')->label(__('Registration is open'))->default(false)
                        ->helperText(__('Students can join: they pay the price, or ask for a place if there is no price yet.')),
                    Toggle::make('is_featured')->label(__('Show on the home page'))->default(false)
                        ->helperText(__('The home page shows the first three.')),
                ]),
            ]),
        ]);
    }

    /** @return array<string, string> */
    private static function subjects(?string $yearId, ?Course $record): array
    {
        if (blank($yearId)) {
            return [];
        }

        return Subject::whereRelation('academicYears', 'academic_years.id', $yearId)
            ->where(fn (Builder $query) => $query->where('is_active', true)->orWhere('id', $record?->subject_id))
            ->byName()->get()->mapWithKeys(fn (Subject $subject) => [$subject->id => $subject->text('name')])->all();
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('position')
            ->reorderable('position')
            ->modifyQueryUsing(fn ($query) => $query->with(['academicYear', 'subject', 'instructors']))
            ->columns([
                Fields::nameColumn(__('Course'), 'title')
                    ->description(fn (Course $record) => $record->yearAndTerm()),
                TextColumn::make('teachers')->label(__('Instructors'))->placeholder(__('Not chosen yet'))->wrap()->visibleFrom('xl')
                    ->state(fn (Course $record) => $record->instructors->map->text('name')->all()),
                TextColumn::make('price_egp')->label(__('Price'))->sortable()->placeholder(__('Not set'))->visibleFrom('sm')
                    ->formatStateUsing(fn ($state) => __(':price EGP', ['price' => number_format((float) $state)])),
                TextColumn::make('starts_on')->label(__('Starts'))->date()->sortable()->placeholder(__('Not set'))->visibleFrom('2xl'),
                IconColumn::make('is_enrollment_open')->label(__('Registration'))->boolean()->visibleFrom('md'),
                TextColumn::make('status')->label(__('Publication'))->badge()->sortable(),
            ])
            ->filters([
                SelectFilter::make('academic_year_id')->label(__('Academic year'))
                    ->options(fn () => AcademicYear::orderBy('position')->get()->mapWithKeys(fn ($year) => [$year->id => $year->text('name')])),
                SelectFilter::make('term')->label(__('Term'))->options(Term::class),
                SelectFilter::make('language')->label(__('Language'))->options(CourseLanguage::class),
                SelectFilter::make('status')->label(__('Publication'))->options(CourseStatus::class),
                TernaryFilter::make('is_enrollment_open')->label(__('Registration is open')),
                Filter::make('incomplete')->label(__('Price, date or instructor missing'))
                    ->query(fn (Builder $query) => $query->incomplete()),
            ])
            ->recordActions([self::websiteAction()->iconButton()->tooltip(__('See its page')), EditAction::make()])
            ->toolbarActions([
                BulkActionGroup::make([
                    self::bulk('firstTerm', __('Move to First Term'), Heroicon::OutlinedCalendar, ['term' => Term::First]),
                    self::bulk('secondTerm', __('Move to Second Term'), Heroicon::OutlinedCalendarDays, ['term' => Term::Second]),
                    self::bulk('englishCourses', __('Move to English Courses'), Heroicon::OutlinedLanguage, ['language' => CourseLanguage::English]),
                    self::bulk('arabicCourses', __('Move to Arabic Courses'), Heroicon::OutlinedLanguage, ['language' => CourseLanguage::Arabic]),
                    self::bulk('publish', __('Publish'), Heroicon::OutlinedEye, ['status' => CourseStatus::Published]),
                    self::bulk('archive', __('Archive'), Heroicon::OutlinedArchiveBox, ['status' => CourseStatus::Archived]),
                    self::bulk('openRegistration', __('Open registration'), Heroicon::OutlinedLockOpen, ['is_enrollment_open' => true]),
                    self::bulk('closeRegistration', __('Close registration'), Heroicon::OutlinedLockClosed, ['is_enrollment_open' => false]),
                ]),
            ]);
    }

    /** @param array<string, mixed> $change */
    private static function bulk(string $name, string $label, Heroicon $icon, array $change): BulkAction
    {
        return BulkAction::make($name)->label($label)->icon($icon)
            ->requiresConfirmation()->deselectRecordsAfterCompletion()
            ->authorizeIndividualRecords('update')
            ->action(fn (Collection $records) => $records->each->update($change))
            ->successNotificationTitle(__('The courses are updated'));
    }

    public static function websiteAction(): Action
    {
        return Action::make('website')->label(__('See its page'))->icon(Heroicon::OutlinedArrowTopRightOnSquare)->color('gray')
            ->url(fn (Course $record) => route('course', $record), shouldOpenInNewTab: true);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCourses::route('/'),
            'create' => Pages\CreateCourse::route('/create'),
            'edit' => Pages\EditCourse::route('/{record}/edit'),
        ];
    }
}
