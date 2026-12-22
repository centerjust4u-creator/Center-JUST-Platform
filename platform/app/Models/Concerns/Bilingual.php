<?php

namespace App\Models\Concerns;

trait Bilingual
{
    /** The current language's text of a field stored as {field}_en and {field}_ar; English if the Arabic is empty. */
    public function text(string $field): ?string
    {
        return $this->{$field.'_'.app()->getLocale()} ?: $this->{$field.'_en'};
    }
}
