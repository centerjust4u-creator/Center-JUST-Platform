<?php

namespace App\Filament\Resources\Questions\Pages;

use App\Enums\CourseStatus;
use App\Exams\QuestionSheet;
use App\Filament\Resources\Questions\QuestionResource;
use App\Models\Question;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ListQuestions extends ListRecords
{
    protected static string $resource = QuestionResource::class;

    private const XLSX = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
            ActionGroup::make([$this->template(), $this->import(), $this->export()])
                ->label('Excel')->icon(Heroicon::OutlinedTableCells)->button()->color('gray'),
        ];
    }

    private function template(): Action
    {
        return Action::make('template')->label(__('Download the empty Excel file'))->icon(Heroicon::OutlinedDocumentArrowDown)
            ->authorize(fn () => auth()->user()->can('create', Question::class))
            ->action(fn () => $this->download(QuestionSheet::template(), 'center-just-questions.xlsx'));
    }

    private function export(): Action
    {
        return Action::make('export')->label(__('Export the questions listed below'))->icon(Heroicon::OutlinedArrowDownTray)
            ->authorize(fn () => auth()->user()->can('viewAny', Question::class))
            ->requiresConfirmation()->modalDescription(__('The file holds the correct answers. Keep it private.'))->modalSubmitActionLabel(__('Export'))
            ->action(fn () => $this->download(QuestionSheet::export($this->getFilteredSortedTableQuery()), 'questions-'.now(config('app.display_timezone'))->format('Y-m-d').'.xlsx'));
    }

    private function import(): Action
    {
        return Action::make('import')->label(__('Import from Excel'))->icon(Heroicon::OutlinedArrowUpTray)
            ->authorize(fn () => auth()->user()->can('create', Question::class))
            ->modalDescription(__('Download the empty Excel file first, fill it in, then choose it here. If a row has a mistake, nothing is added and you see what to correct.'))
            ->modalSubmitActionLabel(__('Import'))->modalWidth('2xl')
            ->schema([
                Select::make('subject_id')->label(__('Subject'))->required()->searchable()->options(fn () => QuestionResource::subjectChoices()),
                FileUpload::make('file')->label(__('Excel file'))->required()->storeFiles(false)->acceptedFileTypes([self::XLSX])->rules(['extensions:xlsx'])->maxSize(5 * 1024)->previewable(false)
                    ->validationMessages(['extensions' => __('Please choose an Excel workbook (.xlsx).'), 'mimetypes' => __('Please choose an Excel workbook (.xlsx).')]),
                Radio::make('status')->label(__('Publication'))->required()->default(CourseStatus::Draft->value)
                    ->options([CourseStatus::Draft->value => __('Add as drafts, so that I can check them first'), CourseStatus::Published->value => __('Publish at once')]),
            ])
            ->action(function (Action $action, array $data) {
                $subject = QuestionResource::subjects()->findOrFail($data['subject_id']);
                try {
                    $result = QuestionSheet::import($data['file']->getRealPath(), $subject, CourseStatus::from($data['status']), auth()->user());
                } catch (ValidationException $refused) {
                    $problems = collect($refused->errors())->flatten();
                    Notification::make()->danger()->persistent()->title(__('Nothing was added. Please correct the file.'))
                        ->body($problems->take(8)->map(fn (string $problem) => e($problem))->join('<br>').($problems->count() > 8 ? '<br>'.__('and :count more.', ['count' => $problems->count() - 8]) : ''))->send();
                    $action->halt();
                }
                Notification::make()->success()->title(__(':count questions added', ['count' => $result['added']]))
                    ->body($result['skipped'] ? __(':count were already in the bank and were left out.', ['count' => $result['skipped']]) : null)->send();
            });
    }

    private function download(string $path, string $name)
    {
        return response()->download($path, Str::ascii($name), ['Content-Type' => self::XLSX])->deleteFileAfterSend();
    }
}
