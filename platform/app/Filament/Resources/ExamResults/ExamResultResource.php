<?php

namespace App\Filament\Resources\ExamResults;

use App\Enums\AttemptState;
use App\Exams\ResultFilters;
use App\Filament\Support\AdminMenu;
use App\Filament\Support\Fields;
use App\Models\AcademicYear;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\Instructor;
use App\Models\Subject;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/** The students' papers: who took which exam, the marks, and what still waits to be marked. */
class ExamResultResource extends Resource
{
    protected static ?string $model = ExamAttempt::class;

    protected static ?string $slug = 'exam-results';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCheckBadge;

    protected static ?int $navigationSort = 8;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return AdminMenu::group(AdminMenu::Exams);
    }

    public static function getModelLabel(): string
    {
        return __('exam paper');
    }

    public static function getPluralModelLabel(): string
    {
        return self::getNavigationLabel();
    }

    public static function getNavigationLabel(): string
    {
        return __('Marking and results');
    }

    public static function getNavigationBadge(): ?string
    {
        return (string) self::getEloquentQuery()->waitingForMarks()->count() ?: null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return __('Waiting for your marks');
    }

    public static function hasRecordTitle(): bool
    {
        return true;
    }

    public static function getRecordTitle($record): ?string
    {
        return $record ? $record->student->user->name.' - '.$record->exam->text('title') : null;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->whereHas('exam', fn (Builder $query) => $query->whereIn('course_id', Fields::courses()->select('id')))
            ->with(['student.user', 'exam.course']);
    }

    /** The choices of the filters, here and on the analysis page. @return array<string, array<string, string>> */
    public static function choices(): array
    {
        $courses = Fields::courses()->get();

        return [
            'year' => AcademicYear::whereKey($courses->pluck('academic_year_id'))->orderBy('position')->get()->mapWithKeys(fn (AcademicYear $year) => [$year->id => $year->text('name')])->all(),
            'subject' => Subject::whereKey($courses->pluck('subject_id'))->orderBy('name_en')->get()->mapWithKeys(fn (Subject $subject) => [$subject->id => $subject->text('name')])->all(),
            'course' => Fields::courseChoices(),
            'instructor' => Instructor::whereHas('courses')->orderBy('position')->get()->mapWithKeys(fn (Instructor $instructor) => [$instructor->id => $instructor->text('name')])->all(),
            'exam' => Exam::whereIn('course_id', $courses->pluck('id'))->where('status', '!=', 'draft')->latest()->get()->mapWithKeys(fn (Exam $exam) => [$exam->id => $exam->text('title')])->all(),
        ];
    }

    public static function table(Table $table): Table
    {
        $by = fn (string $name, string $filter, string $label) => SelectFilter::make($name)->label($label)->searchable()->options(fn () => once(fn () => self::choices())[$filter])
            ->query(fn (Builder $query, array $data) => ResultFilters::apply($query, [$filter => $data['value'] ?? null]));

        return $table
            ->defaultSort('started_at', 'desc')
            ->columns([
                TextColumn::make('student.user.name')->label(__('Student'))->weight('medium')->wrap()
                    ->searchable(query: fn (Builder $query, string $search) => $query->whereHas('student.user',
                        fn (Builder $query) => $query->where('name', $query->getConnection()->getDriverName() === 'pgsql' ? 'ilike' : 'like', "%$search%")))
                    ->description(fn (ExamAttempt $record) => $record->exam->text('title')),
                TextColumn::make('number')->label(__('Attempt'))->visibleFrom('lg'),
                TextColumn::make('submitted_at')->label(__('Handed in'))->dateTime()->sortable()->placeholder('-')->visibleFrom('md'),
                TextColumn::make('percent')->label(__('Score'))->sortable()->placeholder('-')
                    ->formatStateUsing(fn (ExamAttempt $record) => self::score($record))
                    ->description(fn (ExamAttempt $record) => $record->passed === null ? null : ($record->passed ? __('Passed') : __('Not passed'))),
                TextColumn::make('state')->label(__('State'))->badge()->state(fn (ExamAttempt $record) => $record->state())->visibleFrom('sm'),
            ])
            ->filters([
                SelectFilter::make('state')->label(__('State'))
                    ->options(collect(AttemptState::cases())->mapWithKeys(fn (AttemptState $state) => [$state->value => $state->getLabel()]))
                    ->query(fn (Builder $query, array $data) => match (AttemptState::tryFrom($data['value'] ?? '')) {
                        AttemptState::InProgress => $query->running(),
                        AttemptState::WaitingForMarks => $query->waitingForMarks(),
                        AttemptState::Marked => $query->marked(),
                        AttemptState::Cancelled => $query->whereNotNull('cancelled_at'),
                        null => $query,
                    }),
                $by('exam_id', 'exam', __('Exam')),
                $by('course', 'course', __('Course')),
                $by('subject', 'subject', __('Subject')),
                $by('year', 'year', __('Academic year')),
                $by('instructor', 'instructor', __('Instructor'))->visible(! AdminMenu::isTeaching()),
                Filter::make('dates')->schema([
                    DatePicker::make('from')->label(__('Handed in from')),
                    DatePicker::make('until')->label(__('Handed in until')),
                ])->query(fn (Builder $query, array $data) => ResultFilters::apply($query, $data)),
            ])
            ->recordActions([
                Action::make('open')->icon(Heroicon::OutlinedPencilSquare)
                    ->label(fn (ExamAttempt $record) => $record->state() === AttemptState::WaitingForMarks && auth()->user()->can('grade', $record) ? __('Mark') : __('Open the paper'))
                    ->visible(fn (ExamAttempt $record) => $record->submitted_at !== null)
                    ->url(fn (ExamAttempt $record) => self::getUrl('view', ['record' => $record])),
                self::cancelAction()->iconButton()->tooltip(__('Cancel this attempt')),
            ])
            ->emptyStateHeading(__('No papers here yet'))
            ->emptyStateDescription(__('When students take an exam, their papers appear here.'));
    }

    public static function score(ExamAttempt $attempt): string
    {
        return __(':score of :total (:percent%)', ['score' => $attempt->score, 'total' => $attempt->total_marks, 'percent' => round($attempt->percent, 1)]);
    }

    public static function cancelAction(): Action
    {
        return Action::make('cancel')->label(__('Cancel this attempt'))->icon(Heroicon::OutlinedNoSymbol)->color('danger')
            ->authorize('cancel')->visible(fn (ExamAttempt $record) => $record->cancelled_at === null)
            ->requiresConfirmation()
            ->modalDescription(__('For example after a power cut. The attempt no longer counts and the student can start again while the exam is open. The paper is kept, but this cannot be undone.'))
            ->action(fn (ExamAttempt $record) => $record->cancel(auth()->user()))
            ->successNotificationTitle(__('The attempt is cancelled'));
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListExamResults::route('/'), 'view' => Pages\MarkPaper::route('/{record}')];
    }
}
