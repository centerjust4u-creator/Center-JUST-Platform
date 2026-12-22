<?php

namespace App\Filament\Resources\Questions\Pages;

use App\Filament\Resources\Questions\QuestionForm;
use App\Filament\Resources\Questions\QuestionResource;
use App\Models\Question;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

class CreateQuestion extends CreateRecord
{
    protected static string $resource = QuestionResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return QuestionForm::save(new Question, $data, auth()->user());
    }

    /** "Save and add another" stays in the same chapter. */
    protected function preserveFormDataWhenCreatingAnother(array $data): array
    {
        return Arr::only($data, ['subject_id', 'academic_year_id', 'chapter_id', 'topics', 'type', 'difficulty', 'marks', 'status']);
    }

    protected function getRedirectUrl(): string
    {
        return QuestionResource::getUrl();
    }
}
