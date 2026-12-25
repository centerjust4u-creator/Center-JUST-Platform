<?php

namespace App\Filament\Resources\Exams\Pages;

use App\Enums\CourseStatus;
use App\Filament\Resources\CourseContent\CourseContentResource;
use App\Filament\Resources\Exams\ExamResource;
use App\Models\Exam;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\On;

/** The settings of an exam, its questions below, and the buttons that publish it and its results. */
class EditExam extends EditRecord
{
    protected static string $resource = ExamResource::class;

    public function getTitle(): string
    {
        return $this->getRecord()->text('title');
    }

    /** A quiz belongs to its course, so the way back leads there and not to the list of exams. */
    public function getBreadcrumbs(): array
    {
        $exam = $this->getRecord();
        if (! $exam->is_quiz || ! CourseContentResource::canView($exam->course)) {
            return parent::getBreadcrumbs();
        }

        return [
            CourseContentResource::getUrl() => CourseContentResource::getNavigationLabel(),
            CourseContentResource::getUrl('view', ['record' => $exam->course]) => $exam->course->text('title'),
            __('Quiz'),
        ];
    }

    /** The lists below changed: this draws the heading again with the new number of questions and marks. */
    #[On('exam-changed')]
    public function refreshHeading(): void {}

    public function getSubheading(): ?string
    {
        $exam = $this->getRecord()->load(['questions', 'rules']);

        return collect([
            $exam->status->getLabel(),
            __(':count questions', ['count' => $exam->questionCount()]),
            __(':marks marks', ['marks' => $exam->totalMarks()]),
            $exam->status === CourseStatus::Published ? ($exam->is_quiz ? __('The questions are fixed, because the quiz is published.') : __('The questions are fixed, because the exam is published.')) : null,
            $exam->results_published_at ? __('The results are published.') : null,
        ])->filter()->join(' · ');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('publish')->label(fn (Exam $record) => $record->is_quiz ? __('Publish the quiz') : __('Publish the exam'))->icon(Heroicon::OutlinedEye)
                ->authorize('update')->visible(fn (Exam $record) => $record->status === CourseStatus::Draft)
                ->requiresConfirmation()
                ->modalDescription(fn (Exam $record) => $record->is_quiz
                    ? __('Students of this course will see the quiz. Its questions, duration and passing score are then fixed, even if you change the question bank later.')
                    : __('Students of this course will see the exam. Its questions, duration and passing score are then fixed, even if you change the question bank later.'))
                ->action(function (Action $action) {
                    // What was just typed belongs to the exam too.
                    $this->save(shouldRedirect: false, shouldSendSavedNotification: false);
                    $this->change($action, fn (Exam $exam) => $exam->publish());
                })
                ->successNotificationTitle(fn (Exam $record) => $record->is_quiz ? __('The quiz is published') : __('The exam is published')),
            Action::make('publishResults')->label(__('Publish the results'))->icon(Heroicon::OutlinedMegaphone)
                ->authorize('update')
                ->visible(fn (Exam $record) => $record->status !== CourseStatus::Draft && ! $record->release_automatically && $record->results_published_at === null)
                ->requiresConfirmation()
                ->modalDescription(fn (Exam $record) => ($waiting = $record->attempts()->waitingForMarks()->count())
                    ? __(':count papers still wait for marks. Their students see the result as soon as you have marked them.', ['count' => $waiting])
                    : ($record->is_quiz ? __('Every student who took this quiz can see their result.') : __('Every student who took this exam can see their result.')))
                ->action(fn (Exam $record) => $record->update(['results_published_at' => now()]))
                ->successNotificationTitle(__('The results are published')),
            ExamResource::resultsAction(),
            Action::make('preview')->label(__('See it as a student'))->icon(Heroicon::OutlinedArrowTopRightOnSquare)->color('gray')
                ->url(fn (Exam $record) => route('learn.exam.preview', $record), shouldOpenInNewTab: true),
            ActionGroup::make([
                Action::make('hideResults')->label(__('Hide the results again'))->icon(Heroicon::OutlinedEyeSlash)
                    ->authorize('update')->visible(fn (Exam $record) => $record->results_published_at !== null && ! $record->release_automatically)
                    ->requiresConfirmation()->modalDescription(__('Students can no longer open their result until you publish it again.'))
                    ->action(fn (Exam $record) => $record->update(['results_published_at' => null])),
                Action::make('draft')->label(__('Back to draft'))->icon(Heroicon::OutlinedPencilSquare)
                    ->authorize('update')->visible(fn (Exam $record) => $record->status !== CourseStatus::Draft && $record->attempts()->doesntExist())
                    ->requiresConfirmation()->modalDescription(fn (Exam $record) => $record->is_quiz
                        ? __('Students no longer see the quiz, and you can change everything. This works only until the first student starts.')
                        : __('Students no longer see the exam, and you can change everything. This works only until the first student starts.'))
                    ->action(fn (Action $action) => $this->change($action, fn (Exam $exam) => $exam->backToDraft())),
                Action::make('archive')->label(__('Archive'))->icon(Heroicon::OutlinedArchiveBox)
                    ->authorize('update')->visible(fn (Exam $record) => $record->status === CourseStatus::Published)
                    ->requiresConfirmation()->modalDescription(fn (Exam $record) => $record->is_quiz
                        ? __('No student can start this quiz any more. Papers and results are kept, and students can still see their results.')
                        : __('No student can start this exam any more. Papers and results are kept, and students can still see their results.'))
                    ->action(fn (Action $action) => $this->change($action, fn (Exam $exam) => $exam->update(['status' => CourseStatus::Archived]))),
                Action::make('restore')->label(__('Use it again'))->icon(Heroicon::OutlinedArrowUturnLeft)
                    ->authorize('update')->visible(fn (Exam $record) => $record->status === CourseStatus::Archived)
                    ->action(fn (Action $action) => $this->change($action, fn (Exam $exam) => $exam->update(['status' => CourseStatus::Published]))),
            ])->label(__('More'))->color('gray')->button(),
        ];
    }

    private function change(Action $action, \Closure $change): void
    {
        try {
            $change($this->getRecord());
        } catch (ValidationException $refused) {
            Notification::make()->danger()->title($refused->getMessage())->persistent()->send();
            $action->halt();
        }
        // The page is loaded again, because other fields and lists can be changed now.
        $action->redirect(ExamResource::getUrl('edit', ['record' => $this->getRecord()]));
    }
}
