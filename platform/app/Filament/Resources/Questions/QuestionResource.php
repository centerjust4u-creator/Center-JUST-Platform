<?php

namespace App\Filament\Resources\Questions;

use App\Enums\CourseStatus;
use App\Enums\Difficulty;
use App\Enums\QuestionType;
use App\Filament\Support\AdminMenu;
use App\Models\AcademicYear;
use App\Models\Question;
use App\Models\Subject;
use App\Models\Topic;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;
use UnitEnum;

class QuestionResource extends Resource
{
    protected static ?string $model = Question::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQuestionMarkCircle;

    protected static ?int $navigationSort = 6;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return AdminMenu::group(AdminMenu::Exams);
    }

    public static function getModelLabel(): string
    {
        return __('question');
    }

    public static function getPluralModelLabel(): string
    {
        return __('questions');
    }

    public static function getNavigationLabel(): string
    {
        return __('Question bank');
    }

    public static function hasRecordTitle(): bool
    {
        return true;
    }

    public static function getRecordTitle($record): ?string
    {
        return $record ? Str::limit($record->wording(), 60) : null;
    }

    public static function getEloquentQuery(): Builder
    {
        return self::mine(parent::getEloquentQuery());
    }

    /** @param Builder<Question> $query */
    private static function mine(Builder $query): Builder
    {
        return AdminMenu::isTeaching() ? $query->whereIn('subject_id', self::subjects()->select('id')) : $query->manageableBy(auth()->user());
    }

    /** The subjects this person may write questions for. @return Builder<Subject> */
    public static function subjects(): Builder
    {
        $user = auth()->user();

        return Subject::query()->when(AdminMenu::isTeaching() || $user->cannot('manage-courses'), fn (Builder $query) => $query->whereHas('courses', fn (Builder $query) => $query->taughtBy($user)));
    }

    /** @return array<string, string> */
    public static function subjectChoices(): array
    {
        return self::subjects()->orderBy('name_en')->get()->mapWithKeys(fn (Subject $subject) => [$subject->id => $subject->text('name')])->all();
    }

    public static function form(Schema $schema): Schema
    {
        return QuestionForm::configure($schema);
    }

    /** Shared with the window that picks questions for an exam. @return list<TextColumn> */
    public static function columns(): array
    {
        return [
            TextColumn::make('text')->label(__('Question'))->state(fn (Question $record) => $record->wording())
                ->limit(110)->wrap()->extraAttributes(['dir' => 'auto'])->searchable(['text_en', 'text_ar'])
                ->description(fn (Question $record) => collect([$record->subject->text('name'), $record->chapter?->text('name'), ...$record->topics->map->text('name')])->filter()->join(' · ')),
            TextColumn::make('type')->label(__('Type'))->badge()->color('gray')->visibleFrom('sm'),
            TextColumn::make('difficulty')->label(__('Difficulty'))->badge()->visibleFrom('md'),
            TextColumn::make('marks')->label(__('Marks'))->sortable()->visibleFrom('md'),
        ];
    }

    /**
     * @param  ?Closure(): Subject  $subject  when all questions are of one subject
     * @return list<SelectFilter>
     */
    public static function filters(?Closure $subject = null): array
    {
        $subjects = fn () => $subject ? Subject::whereKey($subject()) : self::subjects();

        return [
            SelectFilter::make('subject_id')->label(__('Subject'))->options(fn () => self::subjectChoices())->searchable()->visible($subject === null),
            SelectFilter::make('academic_year_id')->label(__('Academic year'))->visible($subject === null)
                ->options(fn () => AcademicYear::orderBy('position')->get()->mapWithKeys(fn (AcademicYear $year) => [$year->id => $year->text('name')]))
                ->query(fn (Builder $query, array $data) => $query->when($data['value'] ?? null, fn (Builder $query, string $year) => $query
                    ->where(fn (Builder $query) => $query->where('academic_year_id', $year)
                        ->orWhere(fn (Builder $query) => $query->whereNull('academic_year_id')->whereHas('subject.academicYears', fn (Builder $query) => $query->whereKey($year)))))),
            SelectFilter::make('chapter_id')->label(__('Chapter'))->searchable()
                ->options(fn () => $subjects()->with('chapters')->orderBy('name_en')->get()
                    ->mapWithKeys(fn (Subject $subject) => [$subject->text('name') => $subject->chapters->mapWithKeys(fn ($chapter) => [$chapter->id => $chapter->text('name')])->all()])->filter()),
            SelectFilter::make('topic')->label(__('Topic'))->searchable()
                ->options(fn () => Topic::whereHas('chapter', fn (Builder $query) => $query->whereIn('subject_id', $subjects()->select('id')))->with('chapter')->orderBy('position')->get()
                    ->groupBy(fn (Topic $topic) => $topic->chapter->text('name'))->map(fn ($topics) => $topics->mapWithKeys(fn (Topic $topic) => [$topic->id => $topic->text('name')])))
                ->query(fn (Builder $query, array $data) => $query->when($data['value'] ?? null, fn (Builder $query, string $topic) => $query->whereHas('topics', fn (Builder $query) => $query->whereKey($topic)))),
            SelectFilter::make('type')->label(__('Type'))->options(QuestionType::class),
            SelectFilter::make('difficulty')->label(__('Difficulty'))->options(Difficulty::class),
        ];
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['subject', 'chapter', 'topics'])->withCount('examQuestions'))
            ->columns([...self::columns(), TextColumn::make('status')->label(__('Publication'))->badge()])
            ->filters([...self::filters(), SelectFilter::make('status')->label(__('Publication'))->options(CourseStatus::class)], FiltersLayout::AboveContentCollapsible)
            ->filtersFormColumns(['sm' => 2, 'lg' => 4])
            ->recordActions([
                EditAction::make(),
                ActionGroup::make([
                    Action::make('copy')->label(__('Duplicate'))->icon(Heroicon::OutlinedDocumentDuplicate)->authorize('update')
                        ->action(fn (Question $record) => redirect(self::getUrl('edit', ['record' => $record->load(['options', 'topics'])->copy(auth()->user())]))),
                    self::change('archive', __('Archive'), Heroicon::OutlinedArchiveBox, CourseStatus::Archived),
                    self::change('restore', __('Use it again'), Heroicon::OutlinedArrowUturnLeft, CourseStatus::Published),
                    DeleteAction::make()->visible(fn (Question $record) => $record->exam_questions_count === 0)
                        ->modalDescription(__('Only a question that no exam uses can be deleted. This cannot be undone.')),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    self::bulk('publish', __('Publish'), Heroicon::OutlinedEye, CourseStatus::Published),
                    self::bulk('archive', __('Archive'), Heroicon::OutlinedArchiveBox, CourseStatus::Archived),
                ]),
            ])
            ->emptyStateHeading(__('No questions here yet'))
            ->emptyStateDescription(__('Add a question, or import many at once from an Excel file.'));
    }

    private static function change(string $name, string $label, Heroicon $icon, CourseStatus $status): Action
    {
        return Action::make($name)->label($label)->icon($icon)->authorize('update')
            ->visible(fn (Question $record) => ($record->status === CourseStatus::Archived) === ($status !== CourseStatus::Archived))
            ->action(fn (Question $record) => $record->update(['status' => $status]))
            ->successNotificationTitle(__('The questions are updated'));
    }

    private static function bulk(string $name, string $label, Heroicon $icon, CourseStatus $status): BulkAction
    {
        return BulkAction::make($name)->label($label)->icon($icon)
            ->requiresConfirmation()->deselectRecordsAfterCompletion()
            ->authorizeIndividualRecords('update')
            ->action(fn (Collection $records) => $records->each->update(['status' => $status]))
            ->successNotificationTitle(__('The questions are updated'));
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListQuestions::route('/'),
            'create' => Pages\CreateQuestion::route('/create'),
            'edit' => Pages\EditQuestion::route('/{record}/edit'),
        ];
    }
}
