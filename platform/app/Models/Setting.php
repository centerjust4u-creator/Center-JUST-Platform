<?php

namespace App\Models;

use App\Models\Concerns\RecordsChanges;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/** Values the owner controls, such as the contact email. Not for passwords or keys: those belong in .env. */
class Setting extends Model
{
    use HasUuids, RecordsChanges;

    protected $table = 'system_settings';

    protected $guarded = [];

    public static function read(string $key): ?string
    {
        return once(fn () => self::pluck('value', 'key'))->get($key);
    }
}
