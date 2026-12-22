<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** Gives a new record its web address, made from the English name. Renaming keeps it, so shared links go on working. */
trait HasSlug
{
    protected static function bootHasSlug(): void
    {
        static::creating(function (Model $model) {
            if ($model->slug) {
                return;
            }
            $base = Str::limit(Str::slug($model->title_en ?? $model->name_en), 200, '') ?: Str::lower(class_basename($model));
            $slug = $base;
            for ($number = 2; static::where('slug', $slug)->exists(); $number++) {
                $slug = "$base-$number";
            }
            $model->slug = $slug;
        });
    }
}
