<?php

namespace App\Filament\Resources\Staff\Pages;

use App\Enums\Role;
use App\Filament\Resources\Staff\StaffResource;
use App\Filament\Support\AccountActions;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

class EditStaff extends EditRecord
{
    protected static string $resource = StaffResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        return [...$data, 'roles' => $this->getRecord()->getRoleNames()->diff([Role::Student->value])->values()->all()];
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $record->updateDetails(Arr::only($data, ['name', 'email', 'phone']));
        if (isset($data['roles']) && ! $record->is(auth()->user())) {
            $kept = $record->hasRole(Role::Student) ? [Role::Student->value] : [];
            $wanted = [...$data['roles'], ...$kept];
            if ($record->getRoleNames()->sort()->values()->all() !== collect($wanted)->sort()->values()->all()) {
                $record->syncRoles($wanted);
            }
        }

        return $record;
    }

    protected function getHeaderActions(): array
    {
        return [AccountActions::invitation(), AccountActions::resetTwoStep(), AccountActions::activation()];
    }
}
