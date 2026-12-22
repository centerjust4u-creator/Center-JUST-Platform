<?php

namespace App\Filament\Resources\Students\Pages;

use App\Actions\Staff\CreateAccount;
use App\Enums\Role;
use App\Filament\Resources\Students\StudentResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

class CreateStudent extends CreateRecord
{
    protected static string $resource = StudentResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return app(CreateAccount::class)(Arr::except($data, 'academic_year_id'), [Role::Student], $data['academic_year_id'])->student;
    }
}
