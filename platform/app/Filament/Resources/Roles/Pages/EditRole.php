<?php

namespace App\Filament\Resources\Roles\Pages;

use App\Enums\Permission;
use App\Filament\Resources\Roles\RoleResource;
use App\Models\AuditLog;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditRole extends EditRecord
{
    protected static string $resource = RoleResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        return [...$data, 'permissions' => $this->getRecord()->permissions->pluck('name')->all()];
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $wanted = collect($data['permissions'])->filter(fn (string $name) => Permission::from($name)->canBeGiven());
        $before = $record->permissions->pluck('name');
        $record->syncPermissions($wanted->all());
        $changes = array_filter([
            'permissions-added' => $wanted->diff($before)->values()->all(),
            'permissions-removed' => $before->diff($wanted)->values()->all(),
        ]);
        if ($changes) {
            AuditLog::record('permissions-changed', $record, $changes);
        }

        return $record;
    }
}
