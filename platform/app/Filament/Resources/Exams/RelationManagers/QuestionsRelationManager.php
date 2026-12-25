<?php

namespace App\Filament\Resources\Exams\RelationManagers;

use App\Filament\Resources\Exams\QuestionPicker;
use App\Filament\Resources\Exams\RuleFields;
use App\Models\ExamQuestion;
use App\Models\Question;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\TableSelect;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\TextInputColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/** The questions of an exam whose author chooses them. */
class QuestionsRelationManager extends ExamPartRelationManager
{
    protected static string $relationship = 'questions';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('Questions');
    }

    public function table(Table $table): Table
    {
        $may = fn () => $this->mayChange();
        $wording = fn (ExamQuestion $record) => $record->content ? $record->wording() : $record->question->wording();

        return $table
            ->modelLabel(__('question'))->pluralModelLabel(__('questions'))->heading(fn () => $this->getOwnerRecord()->is_quiz ? __('Questions of this quiz') : __('Questions of this exam'))
            ->defaultSort('position')->reorderable('position')
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['exam', 'question.chapter', 'question.topics']))
            ->columns([
                TextColumn::make('text')->label(__('Question'))->state($wording)->limit(140)->wrap()->extraAttributes(['dir' => 'auto'])
                    ->description(fn (ExamQuestion $record) => collect([$record->question->chapter?->text('name'), ...$record->question->topics->map->text('name')])->filter()->join(' · ')),
                TextColumn::make('type')->label(__('Type'))->badge()->color('gray')->visibleFrom('sm')->state(fn (ExamQuestion $record) => $record->type ?? $record->question->type),
                TextColumn::make('question.difficulty')->label(__('Difficulty'))->badge()->visibleFrom('md'),
                TextInputColumn::make('marks')->label(__('Marks'))->type('number')->step('0.25')->rules(['required', 'numeric', 'min:0.25', 'max:1000'])->width('7rem')
                    ->disabled(fn () => ! $this->mayChange())
                    ->afterStateUpdated(fn () => $this->dispatch('exam-changed')),
            ])
            ->headerActions([
                Action::make('choose')->label(__('Choose questions'))->icon(Heroicon::OutlinedPlus)->authorize($may)
                    ->modalWidth('7xl')->modalSubmitActionLabel(__('Add the chosen questions'))
                    ->schema([
                        TableSelect::make('questions')->hiddenLabel()->multiple()->required()->tableConfiguration(QuestionPicker::class)
                            ->tableArguments(fn () => ['exam' => $this->getOwnerRecord()->getKey()])
                            ->validationMessages(['required' => __('Choose at least one question.')]),
                    ])
                    ->action(fn (array $data) => $this->add(Question::usableIn($this->getOwnerRecord()->course)->whereKey($data['questions'])->get())),
                Action::make('suggest')->label(__('Choose for me'))->icon(Heroicon::OutlinedSparkles)->color('gray')->authorize($may)
                    ->modalDescription(__('The system picks at random from the question bank. You can then remove or add questions.'))
                    ->modalSubmitActionLabel(__('Add'))->modalWidth('3xl')
                    ->schema(fn () => [Grid::make(2)->components(RuleFields::all($this->getOwnerRecord(), marksRequired: false))])
                    ->action(function (array $data) {
                        $rule = RuleFields::rule($this->getOwnerRecord(), $data);
                        $this->add(RuleFields::unused($rule)->inRandomOrder()->limit((int) $data['count'])->get(),
                            filled($data['marks']) ? (float) $data['marks'] : null, (int) $data['count']);
                    }),
            ])
            ->recordActions([
                DeleteAction::make()->label(__('Remove'))->visible($may)->requiresConfirmation(false)->successNotificationTitle(null)
                    ->after(fn () => $this->dispatch('exam-changed')),
            ])
            ->toolbarActions([
                BulkAction::make('remove')->label(__('Remove'))->icon(Heroicon::OutlinedTrash)->color('danger')->authorize($may)->deselectRecordsAfterCompletion()
                    ->action(function (Collection $records) {
                        $records->each->delete();
                        $this->dispatch('exam-changed');
                    }),
            ])
            ->paginated([50, 100, 'all'])->defaultPaginationPageOption(50)
            ->emptyStateHeading(__('No questions yet'))
            ->emptyStateDescription(__('Choose questions from the question bank, or let the system choose for you.'));
    }

    /** @param Collection<int, Question> $questions */
    private function add(Collection $questions, ?float $marks = null, ?int $wanted = null): void
    {
        $exam = $this->getOwnerRecord();
        $added = DB::transaction(function () use ($exam, $questions, $marks) {
            $present = $exam->questions()->pluck('question_id');
            $position = (int) $exam->questions()->max('position');
            $new = $questions->whereNotIn('id', $present);
            foreach ($new as $question) {
                (new ExamQuestion(['exam_id' => $exam->id, 'question_id' => $question->id, 'marks' => $marks ?? $question->marks, 'position' => ++$position]))->setRelation('exam', $exam)->save();
            }

            return $new->count();
        });
        $few = $wanted !== null && $added < $wanted;
        Notification::make()->status($few ? 'warning' : 'success')->title(__(':count questions added', ['count' => $added]))
            ->body($few ? __('The question bank has no more questions of this kind.') : null)->send();
        $this->dispatch('exam-changed');
    }
}
