<?php

namespace App\Filament\Resources\Questions\Pages;

use App\Filament\Resources\Questions\QuestionForm;
use App\Filament\Resources\Questions\QuestionResource;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditQuestion extends EditRecord
{
    protected static string $resource = QuestionResource::class;

    public function getSubheading(): ?string
    {
        return $this->getRecord()->examQuestions()->whereRelation('exam', 'status', '!=', 'draft')->exists()
            ? __('Published exams keep the version of this question they were published with.') : null;
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        return [...$data, ...QuestionForm::fill($this->getRecord()->load(['options', 'topics']))];
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return QuestionForm::save($record, $data, auth()->user());
    }

    protected function getRedirectUrl(): string
    {
        return QuestionResource::getUrl();
    }
}
