<?php

namespace App\Filament\Resources\Exams\Pages;

use App\Filament\Resources\Exams\ExamResource;
use Filament\Resources\Pages\CreateRecord;

class CreateExam extends CreateRecord
{
    protected static string $resource = ExamResource::class;

    protected static bool $canCreateAnother = false;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return [...$data, 'created_by' => auth()->id()];
    }

    /** The questions are added on the exam's own page. */
    protected function getRedirectUrl(): string
    {
        return ExamResource::getUrl('edit', ['record' => $this->getRecord()]).'#questions';
    }
}
