<?php

namespace App\Filament\Resources\CourseContent\RelationManagers;

use App\Enums\AnswerReview;
use App\Enums\CourseStatus;
use App\Filament\Resources\Exams\ExamResource;
use App\Filament\Support\Fields;
use App\Models\Exam;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** The quizzes of a course. A quiz is a short exam: its questions, its other settings and its publication are on its own page. */
class QuizzesRelationManager extends ContentRelationManager
{
    protected static string $relationship = 'quizzes';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('Quizzes');
    }

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return parent::canViewForRecord($ownerRecord, $pageClass) && auth()->user()->can('create', Exam::class);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            ...$this->titles(),
            TextInput::make('duration_minutes')->label(__('Duration in minutes'))->integer()->minValue(1)->maxValue(600)->default(15)->required(),
            TextInput::make('attempts_allowed')->label(__('Attempts for each student'))->integer()->minValue(1)->maxValue(50)->default(1)->required(),
        ]);
    }

    public function table(Table $table): Table
    {
        $page = fn (Exam $record) => ExamResource::getUrl('edit', ['record' => $record]);

        return $table
            ->modelLabel(__('quiz'))->pluralModelLabel(__('quizzes'))->heading(__('Quizzes'))
            ->description(__('Students see the quiz after you add its questions and publish it.'))
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['course', 'questions', 'rules'])->withCount([
                'attempts as handed_in' => fn (Builder $query) => $query->counted()->whereNotNull('submitted_at'),
                'attempts as started',
            ]))
            ->columns([
                Fields::nameColumn(__('Quiz'), 'title')->sortable(false)
                    ->description(fn (Exam $record) => __(':count minutes', ['count' => $record->duration_minutes])),
                TextColumn::make('size')->label(__('Questions'))->state(fn (Exam $record) => $record->questionCount())->visibleFrom('sm'),
                TextColumn::make('handed_in')->label(__('Handed in'))->visibleFrom('md'),
                TextColumn::make('status')->label(__('Publication'))->badge(),
            ])
            ->recordUrl($page)
            // The questions are chosen on the quiz's own page, so that opens at once.
            ->headerActions([
                $this->createAction()->createAnother(false)
                    ->mutateDataUsing(fn (array $data) => [...$data, 'is_quiz' => true, 'release_automatically' => true, 'review' => AnswerReview::WithResult, 'created_by' => auth()->id()])
                    ->successRedirectUrl(fn (Exam $record) => $page($record).'#questions'),
            ])
            ->recordActions([
                ExamResource::resultsAction(),
                Action::make('open')->label(__('Open the quiz'))->icon(Heroicon::OutlinedPencilSquare)->url($page),
                DeleteAction::make()->iconButton()->tooltip(__('Delete'))
                    ->visible(fn (Exam $record) => $record->status === CourseStatus::Draft && $record->started === 0)
                    ->modalDescription(__('The quiz is deleted. Its questions stay in the question bank. This cannot be undone.')),
            ])
            ->emptyStateHeading(__('No quizzes yet'))
            ->emptyStateDescription(__('Add the first quiz, then choose its questions.'));
    }
}
