<?php

namespace App\Models\Concerns;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;

/** Writes an audit log entry whenever a record is created, changed or deleted. */
trait RecordsChanges
{
    protected static function bootRecordsChanges(): void
    {
        static::created(fn (Model $model) => AuditLog::record('created', $model));
        static::deleted(fn (Model $model) => AuditLog::record('deleted', $model));
        static::updated(function (Model $model) {
            $changes = [];
            foreach (array_keys($model->getChanges()) as $field) {
                if ($field === 'updated_at' || $field === 'remember_token') {
                    continue;
                }
                $changes[$field] = in_array($field, $model->getHidden(), true)
                    ? 'changed'
                    : ['from' => $model->getPrevious()[$field] ?? null, 'to' => $model->getAttributes()[$field]];
            }
            if ($changes !== []) {
                AuditLog::record('updated', $model, $changes);
            }
        });
    }
}
