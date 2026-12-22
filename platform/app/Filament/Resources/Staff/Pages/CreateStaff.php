<?php

namespace App\Filament\Resources\Staff\Pages;

use App\Actions\Staff\CreateAccount;
use App\Enums\Role;
use App\Filament\Resources\Staff\StaffResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

class CreateStaff extends CreateRecord
{
    protected static string $resource = StaffResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return app(CreateAccount::class)(Arr::except($data, 'roles'), array_map(Role::from(...), $data['roles']));
    }

    protected function getRedirectUrl(): string
    {
        return StaffResource::getUrl();
    }
}
