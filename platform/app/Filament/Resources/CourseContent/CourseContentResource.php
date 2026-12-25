<?php

namespace App\Filament\Resources\CourseContent;

use App\Enums\Permission;
use App\Filament\Support\AdminMenu;
use App\Filament\Support\Fields;
use App\Models\Course;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

/** The lectures and materials of each course: all courses for administrators, their own for instructors. */
class CourseContentResource extends Resource
{
    protected static ?string $model = Course::class;

    protected static ?string $slug = 'content';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPlayCircle;

    protected static ?int $navigationSort = 4;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return self::isTeaching() ? null : AdminMenu::Teaching;
    }

    public static function getModelLabel(): string
    {
        return __('course');
    }

    public static function getPluralModelLabel(): string
    {
        return self::getNavigationLabel();
    }

    public static function getNavigationLabel(): string
    {
        return self::isTeaching() ? __('My courses') : __('Lectures and materials');
    }

    public static function hasRecordTitle(): bool
    {
        return true;
    }

    public static function getRecordTitle($record): ?string
    {
        return $record?->text('title');
    }

    private static function isTeaching(): bool
    {
        return Filament::getCurrentPanel()?->getId() === 'teach';
    }

    /** The course policy answers for the course itself. Here only its content is changed, which more people may do. */
    public static function getAuthorizationResponse(string|UnitEnum $action, ?Model $record = null): Response
    {
        $user = auth()->user();
        $allowed = match ($action) {
            'viewAny' => $user->can(Permission::ManageCourses) || $user->teaches(),
            'view' => $record !== null && $user->can('manageContent', $record),
            default => false,
        };

        return $allowed ? Response::allow() : Response::deny();
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['academicYear', 'instructors'])
            ->when(self::isTeaching(), fn (Builder $query) => $query->taughtBy(auth()->user()), fn (Builder $query) => $query->manageableBy(auth()->user()));
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make(__('How it works'))->compact()->collapsible()->components([
                TextEntry::make('help')->hiddenLabel()
                    ->state([
                        __('Lectures: add each lecture, then press "Video" beside it. Drag them into the order students should follow.'),
                        __('Study materials: PDF, Word, PowerPoint, Excel or pictures, for one lecture or the whole course.'),
                        __('Quizzes: add a quiz, choose its questions from the question bank, then publish it.'),
                        __('Games and activities: one HTML file for each game. Students play it inside the course.'),
                    ])->bulleted(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('position')
            ->modifyQueryUsing(fn (Builder $query) => $query->withCount([
                'lectures', 'materials', 'enrollments' => fn (Builder $query) => $query->active(),
                'lectures as lectures_published_count' => fn (Builder $query) => $query->published(),
            ]))
            ->columns([
                Fields::nameColumn(__('Course'), 'title')->description(fn (Course $record) => $record->academicYear->text('name')),
                TextColumn::make('lectures_published_count')->label(__('Lectures'))
                    ->formatStateUsing(fn (Course $record) => __(':published of :total published', ['published' => $record->lectures_published_count, 'total' => $record->lectures_count])),
                TextColumn::make('materials_count')->label(__('Study materials'))->visibleFrom('sm'),
                TextColumn::make('enrollments_count')->label(__('Students'))->visibleFrom('sm'),
                TextColumn::make('status')->label(__('Publication'))->badge()->visibleFrom('md'),
            ])
            ->filters([
                SelectFilter::make('academic_year_id')->label(__('Academic year'))->visible(! self::isTeaching())
                    ->relationship('academicYear', 'name_'.app()->getLocale(), fn (Builder $query) => $query->orderBy('position')),
            ])
            ->recordActions([Action::make('open')->label(__('Lectures and materials'))->icon(Heroicon::OutlinedPencilSquare)->url(fn (Course $record) => self::getUrl('view', ['record' => $record]))])
            ->recordUrl(fn (Course $record) => self::getUrl('view', ['record' => $record]))
            ->emptyStateHeading(__('No courses yet'))
            ->emptyStateDescription(self::isTeaching() ? __('The center has not given you a course yet.') : null);
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\LecturesRelationManager::class,
            RelationManagers\MaterialsRelationManager::class,
            RelationManagers\QuizzesRelationManager::class,
            RelationManagers\GamesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListCourseContent::route('/'), 'view' => Pages\ManageCourseContent::route('/{record}')];
    }
}
