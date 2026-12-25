<?php

namespace App\Filament\Resources\Exams;

use App\Enums\AnswerReview;
use App\Enums\CourseStatus;
use App\Enums\QuestionSelection;
use App\Filament\Resources\ExamResults\ExamResultResource;
use App\Filament\Support\AdminMenu;
use App\Filament\Support\Fields;
use App\Models\Course;
use App\Models\Exam;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class ExamResource extends Resource
{
    protected static ?string $model = Exam::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static ?int $navigationSort = 7;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return AdminMenu::group(AdminMenu::Exams);
    }

    public static function getModelLabel(): string
    {
        return __('exam');
    }

    public static function getPluralModelLabel(): string
    {
        return __('exams');
    }

    public static function getNavigationLabel(): string
    {
        return __('Exams');
    }

    public static function hasRecordTitle(): bool
    {
        return true;
    }

    public static function getRecordTitle($record): ?string
    {
        return $record?->text('title');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->whereIn('course_id', Fields::courses()->select('id'));
    }

    public static function form(Schema $schema): Schema
    {
        $locked = fn (?Exam $record) => $record !== null && $record->status !== CourseStatus::Draft;

        return $schema->columns(1)->components([
            Section::make(fn (?Exam $record) => $record?->is_quiz ? __('Quiz details') : __('Exam details'))->columns(2)->components([
                Select::make('course_id')->label(__('Course'))->required()->searchable()->live()->columnSpanFull()
                    ->options(fn () => Fields::courseChoices())->disabledOn('edit')
                    ->helperText(__('The subject and the academic year are those of the course.')),
                ...Fields::titles(fn (Get $get) => Course::find($get('course_id'))?->language),
                ...Fields::texts('instructions', __('Instructions in English'), __('Instructions in Arabic')),
            ]),
            Section::make(__('Time and attempts'))->columns(['sm' => 2, 'lg' => 3])->components([
                TextInput::make('duration_minutes')->label(__('Duration in minutes'))->integer()->minValue(1)->maxValue(600)->default(60)->required()->disabled($locked),
                TextInput::make('attempts_allowed')->label(__('Attempts for each student'))->integer()->minValue(1)->maxValue(50)->default(1)->required(),
                TextInput::make('pass_percent')->label(__('Passing score'))->integer()->minValue(0)->maxValue(100)->default(50)->required()->suffix('%')->disabled($locked),
                DateTimePicker::make('opens_at')->label(__('Opens on'))->seconds(false)->helperText(__('Egypt time. Empty means as soon as it is published.')),
                DateTimePicker::make('closes_at')->label(__('Closes on'))->seconds(false)->after('opens_at')
                    ->required(fn (Get $get) => self::review($get) === AnswerReview::AfterClose)
                    ->validationMessages([
                        'after' => __('The closing time must be after the opening time.'),
                        'required' => __('Choose a closing time, because the correct answers appear after that. Or choose another moment for the correct answers below.'),
                    ])
                    ->helperText(__('Egypt time. At this moment every paper is handed in, also of students who started late.')),
            ]),
            Section::make(__('Questions'))->columns(2)->components([
                Radio::make('selection')->label(__('How are the questions chosen?'))->options(QuestionSelection::class)->default(QuestionSelection::Manual)->required()->live()
                    ->disabled(fn (?Exam $record) => $locked($record) || $record?->questions()->exists() || $record?->rules()->exists())
                    ->helperText(fn (string $operation) => $operation === 'create' ? __('You add the questions on the next page.') : null),
                Section::make()->contained(false)->components([
                    Toggle::make('draw_for_each')->label(__('Draw new questions for each attempt'))->default(true)->disabled($locked)
                        ->visible(fn (Get $get) => in_array($get('selection'), [QuestionSelection::Random, QuestionSelection::Random->value], true))
                        ->helperText(__('Turned off, the draw happens once and every student gets the same questions.')),
                    Toggle::make('shuffle_questions')->label(__('Mix the order of the questions'))->default(true)->disabled($locked),
                    Toggle::make('shuffle_options')->label(__('Mix the order of the choices'))->default(true)->disabled($locked),
                ]),
            ]),
            Section::make(__('Results'))->columns(2)->components([
                Radio::make('release_automatically')->label(__('When do students see their result?'))->default(false)->required()->boolean(__('As soon as it is marked'), __('When I publish the results'))
                    ->descriptions([1 => __('At once, or after you have marked the written answers.'), 0 => __('All together. You press "Publish the results".')]),
                Radio::make('review')->label(__('When do they see the correct answers?'))->options(AnswerReview::class)->default(AnswerReview::AfterClose)->required()->live(),
            ]),
        ]);
    }

    private static function review(Get $get): ?AnswerReview
    {
        $review = $get('review');

        return $review instanceof AnswerReview ? $review : AnswerReview::tryFrom((string) $review);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            // Quizzes are on the page of their course.
            ->modifyQueryUsing(fn (Builder $query) => $query->where('is_quiz', false)->with(['course', 'questions', 'rules'])->withCount([
                'attempts as handed_in' => fn (Builder $query) => $query->counted()->whereNotNull('submitted_at'),
                'attempts as waiting' => fn (Builder $query) => $query->waitingForMarks(),
                'attempts as started',
            ]))
            ->columns([
                Fields::nameColumn(__('Exam'), 'title')->description(fn (Exam $record) => $record->course->text('title')),
                TextColumn::make('size')->label(__('Questions'))->state(fn (Exam $record) => $record->questionCount())
                    ->description(fn (Exam $record) => __(':marks marks', ['marks' => $record->totalMarks()]))->visibleFrom('md'),
                TextColumn::make('opens_at')->label(__('Opens on'))->dateTime()->sortable()->placeholder(__('At once'))->visibleFrom('lg'),
                TextColumn::make('closes_at')->label(__('Closes on'))->dateTime()->sortable()->placeholder(__('No end date'))->visibleFrom('lg'),
                TextColumn::make('handed_in')->label(__('Handed in'))->visibleFrom('sm')
                    ->description(fn (Exam $record) => $record->waiting ? __(':count to mark', ['count' => $record->waiting]) : null),
                TextColumn::make('status')->label(__('Publication'))->badge(),
            ])
            ->filters([
                SelectFilter::make('course_id')->label(__('Course'))->options(fn () => Fields::courseChoices())->searchable(),
                SelectFilter::make('status')->label(__('Publication'))->options(CourseStatus::class),
            ])
            ->recordActions([
                self::resultsAction(),
                EditAction::make()->label(__('Open the exam')),
                DeleteAction::make()->iconButton()->tooltip(__('Delete'))
                    ->visible(fn (Exam $record) => $record->status === CourseStatus::Draft && $record->started === 0)
                    ->modalDescription(__('The exam is deleted. Its questions stay in the question bank. This cannot be undone.')),
            ])
            ->emptyStateHeading(__('No exams yet'))
            ->emptyStateDescription(__('Create an exam, then add its questions.'));
    }

    public static function resultsAction(): Action
    {
        return Action::make('results')->label(__('Results'))->icon(Heroicon::OutlinedChartBar)->color('gray')
            ->visible(fn (Exam $record) => $record->status !== CourseStatus::Draft && ExamResultResource::canViewAny())
            ->url(fn (Exam $record) => ExamResultResource::getUrl('index', ['filters' => ['exam_id' => ['value' => $record->id]]]));
    }

    public static function getRelations(): array
    {
        return [RelationManagers\QuestionsRelationManager::class, RelationManagers\RulesRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListExams::route('/'),
            'create' => Pages\CreateExam::route('/create'),
            'edit' => Pages\EditExam::route('/{record}/edit'),
        ];
    }
}
