<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/** A record with one file on the private "uploads" disk: knows its size, and takes the file away when it is replaced or deleted. */
trait HasUploadedFile
{
    protected static function bootHasUploadedFile(): void
    {
        static::saving(function (Model $model) {
            if ($model->isDirty('path')) {
                $model->size_bytes = Storage::disk('uploads')->size($model->path);
            }
        });
        static::updated(function (Model $model) {
            if ($model->wasChanged('path')) {
                Storage::disk('uploads')->delete($model->getPrevious()['path']);
            }
        });
        static::deleted(fn (Model $model) => Storage::disk('uploads')->delete($model->path));
    }
}
