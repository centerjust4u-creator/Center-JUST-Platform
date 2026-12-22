<?php

namespace App\Filament\Resources\Students\Pages;

use App\Filament\Resources\Students\StudentResource;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

class EditStudent extends EditRecord
{
    protected static string $resource = StudentResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        return [...$data, ...$this->getRecord()->user->only('name', 'email', 'phone')];
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $record->update(Arr::only($data, 'academic_year_id'));
        $record->user->updateDetails(Arr::only($data, ['name', 'email', 'phone']));

        return $record;
    }

    protected function getRedirectUrl(): string
    {
        return StudentResource::getUrl('view', ['record' => $this->getRecord()]);
    }
}
