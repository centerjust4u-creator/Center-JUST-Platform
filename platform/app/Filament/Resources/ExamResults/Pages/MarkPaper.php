<?php

namespace App\Filament\Resources\ExamResults\Pages;

use App\Enums\AttemptState;
use App\Filament\Resources\ExamResults\ExamResultResource;
use App\Models\ExamAttempt;
use App\Models\StudentAnswer;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

/**
 * One student's paper. The answers that need a person come open, the others closed.
 *
 * @property-read Schema $form
 */
class MarkPaper extends Page
{
    use InteractsWithRecord;

    protected static string $resource = ExamResultResource::class;

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        abort_unless(auth()->user()->can('view', $this->record) && $this->record->submitted_at !== null, 404);
        $this->form->fill([
            'feedback' => $this->record->feedback,
            'answers' => $this->answers()->mapWithKeys(fn (StudentAnswer $answer) => [$answer->id => ['marks' => $answer->marks_awarded, 'feedback' => $answer->feedback]])->all(),
        ]);
    }

    /** @return Collection<int, StudentAnswer> */
    private function answers(): Collection
    {
        return once(fn () => $this->record->answers()->with(['examQuestion', 'gradings.grader'])->get());
    }

    private function mayMark(): bool
    {
        return $this->record->cancelled_at === null && auth()->user()->can('grade', $this->record);
    }

    public function getTitle(): string
    {
        return ExamResultResource::getRecordTitle($this->record);
    }

    public function getBreadcrumb(): string
    {
        return __('Paper');
    }

    protected function getHeaderActions(): array
    {
        return [ExamResultResource::cancelAction()->record($this->record)->after(fn () => $this->redirect(ExamResultResource::getUrl()))];
    }

    public function form(Schema $schema): Schema
    {
        $may = $this->mayMark();

        return $schema->statePath('data')->disabled(! $may)->components([
            ...$this->answers()->map(function (StudentAnswer $answer) {
                $question = $answer->examQuestion;

                return Section::make(__('Question :number', ['number' => $answer->position]).' · '.$question->type->getLabel())
                    ->description($answer->marks_awarded === null ? __('Waiting for your marks') : __(':marks of :max marks', ['marks' => $answer->marks_awarded, 'max' => $question->marks]))
                    ->collapsible()->collapsed($answer->marks_awarded !== null && $question->marksFor($answer->response) !== null)
                    ->columns(['sm' => 4])->components([
                        View::make('admin.paper-answer')->viewData(['answer' => $answer])->columnSpanFull(),
                        TextInput::make("answers.$answer->id.marks")->label(__('Marks'))->numeric()->minValue(0)->maxValue($question->marks)->step('0.25')->suffix(' / '.$question->marks)
                            ->validationMessages(['max' => __('The marks must be between 0 and :max.', ['max' => $question->marks]), 'min' => __('The marks must be between 0 and :max.', ['max' => $question->marks])]),
                        Textarea::make("answers.$answer->id.feedback")->label(__('Your comment to the student'))->rows(2)->autosize()->maxLength(5000)->extraInputAttributes(['dir' => 'auto'])->columnSpan(['sm' => 3]),
                    ]);
            })->all(),
            Section::make(__('Comment on the whole paper'))->components([
                Textarea::make('feedback')->hiddenLabel()->rows(3)->autosize()->maxLength(5000)->extraInputAttributes(['dir' => 'auto'])->placeholder(__('It can stay empty.')),
            ]),
        ]);
    }

    public function content(Schema $schema): Schema
    {
        $paper = $this->record;

        return $schema->components([
            Section::make()->columns(['sm' => 2, 'lg' => 4])->components([
                TextEntry::make('state')->label(__('State'))->badge()->state($paper->state()),
                TextEntry::make('score')->label(__('Score'))->weight('bold')->placeholder(__('Not complete yet'))->state($paper->score === null ? null : ExamResultResource::score($paper)),
                TextEntry::make('passed')->label(__('Passing score: :percent%', ['percent' => $paper->exam->pass_percent]))->placeholder('-')
                    ->state($paper->passed === null ? null : ($paper->passed ? __('Passed') : __('Not passed'))),
                TextEntry::make('submitted')->label(__('Handed in'))->state($paper->submitted_at)->dateTime()
                    ->helperText(__('Started :time', ['time' => $paper->started_at->timezone(config('app.display_timezone'))->translatedFormat('g:i a')]).($paper->ended_by_time ? ' · '.__('ended by the clock') : '')),
            ]),
            Form::make([EmbeddedSchema::make('form')])->id('form')->livewireSubmitHandler('save')->footer([
                Actions::make([
                    Action::make('save')->label(__('Save the marks'))->submit('save')->keyBindings(['mod+s']),
                    Action::make('next')->label(__('Save and open the next paper'))->color('gray')->action('saveAndNext')->visible($this->next() !== null),
                ])->visible($this->mayMark()),
            ]),
        ]);
    }

    /** The next paper of the same exam that waits for marks. */
    private function next(): ?ExamAttempt
    {
        return ExamAttempt::where('exam_id', $this->record->exam_id)->whereKeyNot($this->record->getKey())->waitingForMarks()->orderBy('submitted_at')->first();
    }

    public function save(): void
    {
        abort_unless($this->mayMark(), 403);
        $data = $this->form->getState();
        try {
            $this->record->grade($data['answers'], $data['feedback'], auth()->user());
        } catch (ValidationException $refused) {
            Notification::make()->danger()->title($refused->getMessage())->persistent()->send();

            return;
        }
        $left = $this->record->state() === AttemptState::WaitingForMarks;
        Notification::make()->status($left ? 'warning' : 'success')->title(__('The marks are saved'))
            ->body($left ? __('Some answers still have no marks, so the result is not complete.') : null)->send();
        $this->redirect(ExamResultResource::getUrl('view', ['record' => $this->record]));
    }

    public function saveAndNext(): void
    {
        $this->save();
        if ($next = $this->next()) {
            $this->redirect(ExamResultResource::getUrl('view', ['record' => $next]));
        }
    }
}
