<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Model;

/** Puts a new record after the existing ones. */
trait HasPosition
{
    protected static function bootHasPosition(): void
    {
        static::creating(function (Model $model) {
            $model->position ??= (int) static::max('position') + 1;
        });
    }
}
