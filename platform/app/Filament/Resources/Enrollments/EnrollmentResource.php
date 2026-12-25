<?php

namespace App\Filament\Resources\Enrollments;

use App\Enums\AccessState;
use App\Filament\Support\AccessActions;
use App\Filament\Support\AdminMenu;
use App\Models\Course;
use App\Models\Enrollment;
use BackedEnum;
use Filament\Actions\ActionGroup;
use Filament\Actions\ViewAction;
use Filament\Facades\Filament;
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
use UnitEnum;

/** Who may open which course, and how far they are. Instructors get the same list for their own courses, without the buttons. */
class EnrollmentResource extends Resource
{
    protected static ?string $model = Enrollment::class;

    protected static ?string $slug = 'course-access';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return self::isTeaching() ? null : AdminMenu::Students;
    }

    public static function getNavigationSort(): ?int
    {
        // After "My courses" for an instructor, after "Students" for an administrator.
        return self::isTeaching() ? 5 : 3;
    }

    public static function getModelLabel(): string
    {
        return __('student in a course');
    }

    public static function getPluralModelLabel(): string
    {
        return self::getNavigationLabel();
    }

    public static function getNavigationLabel(): string
    {
        return self::isTeaching() ? __('My students') : __('Course access');
    }

    public static function hasRecordTitle(): bool
    {
        return true;
    }

    public static function getRecordTitle($record): ?string
    {
        return $record ? $record->student->user->name.' - '.$record->course->text('title') : null;
    }

    /** The instructors' pages always show only their own courses, whatever else the person may do. */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->select('enrollments.*')->withProgress()
            ->with(['student.user', 'student.academicYear', 'course', 'subscriptions.giver'])
            ->when(self::isTeaching(), fn (Builder $query) => $query->whereHas('course', fn (Builder $query) => $query->taughtBy(auth()->user())));
    }

    private static function isTeaching(): bool
    {
        return Filament::getCurrentPanel()?->getId() === 'teach';
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make(__('Student and course'))->columns(['sm' => 2, 'lg' => 3])->components([
                TextEntry::make('student.user.name')->label(__('Student'))->weight('bold'),
                TextEntry::make('course_title')->label(__('Course'))->state(fn (Enrollment $record) => $record->course->text('title')),
                TextEntry::make('year')->label(__('Academic year'))->state(fn (Enrollment $record) => $record->student->academicYear->text('name')),
                TextEntry::make('state')->label(__('Access'))->badge()->state(fn (Enrollment $record) => $record->state()),
                TextEntry::make('until')->label(__('Last day'))->state(fn (Enrollment $record) => $record->lastDay())->date()->placeholder(__('No end date')),
                TextEntry::make('last_activity_at')->label(__('Last studied'))->since()->placeholder(__('Not yet')),
            ]),
            ViewEntry::make('lectures')->view('admin.student-progress'),
            ViewEntry::make('periods')->view('admin.access-periods')->visible(! self::isTeaching()),
        ]);
    }

    /** @return list<TextColumn> */
    public static function columns(bool $student = true): array
    {
        return [
            TextColumn::make('student.user.name')->label(__('Student'))->weight('medium')->wrap()->visible($student)
                ->searchable(query: fn (Builder $query, string $search) => $query->whereHas('student.user',
                    fn (Builder $query) => $query->where('name', $query->getConnection()->getDriverName() === 'pgsql' ? 'ilike' : 'like', "%$search%")))
                ->description(fn (Enrollment $record) => $record->course->text('title')),
            TextColumn::make('course_title')->label(__('Course'))->weight('medium')->wrap()->visible(! $student)->state(fn (Enrollment $record) => $record->course->text('title')),
            TextColumn::make('state')->label(__('Access'))->badge()->state(fn (Enrollment $record) => $record->state()),
            TextColumn::make('until')->label(__('Last day'))->state(fn (Enrollment $record) => $record->lastDay())->date()->placeholder(__('No end date'))->visibleFrom('md'),
            TextColumn::make('percent')->label(__('Progress'))->state(fn (Enrollment $record) => $record->percent())->suffix('%')
                ->description(fn (Enrollment $record) => __(':done of :total lectures', ['done' => $record->lectures_done, 'total' => $record->lectures_total])),
            TextColumn::make('last_activity_at')->label(__('Last studied'))->since()->sortable()->placeholder(__('Not yet'))->visibleFrom('lg'),
        ];
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns(self::columns())
            ->filters([
                SelectFilter::make('course_id')->label(__('Course'))
                    ->options(fn () => Course::when(self::isTeaching(), fn (Builder $query) => $query->taughtBy(auth()->user()))
                        ->with('academicYear')->orderBy('position')->get()->mapWithKeys(fn (Course $course) => [$course->id => $course->titleAndYear()])),
                SelectFilter::make('state')->label(__('Access'))
                    ->options([AccessState::Active->value => __('Open today'), AccessState::Ended->value => __('Not open today')])
                    ->query(fn (Builder $query, array $data) => match ($data['value'] ?? null) {
                        AccessState::Active->value => $query->active(),
                        AccessState::Ended->value => $query->whereDoesntHave('subscriptions', fn (Builder $query) => $query->current()),
                        default => $query,
                    }),
            ])
            ->recordActions([ViewAction::make(), ActionGroup::make([AccessActions::extend(), AccessActions::stop()])])
            ->emptyStateHeading(__('No students have a course yet'))
            ->emptyStateDescription(self::isTeaching() ? __('Students appear here when the center opens one of your courses for them.') : __('Open a course for a student and it appears here.'));
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListEnrollments::route('/'), 'view' => Pages\ViewEnrollment::route('/{record}')];
    }
}
