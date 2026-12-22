<?php

namespace App\Models;

use App\Models\Concerns\Bilingual;
use App\Models\Concerns\HasPosition;
use App\Models\Concerns\RecordsChanges;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Topic extends Model
{
    use Bilingual, HasPosition, HasUuids, RecordsChanges;

    protected $guarded = [];

    protected static function booted(): void
    {
        static::deleting(fn (self $topic) => ExamRule::deleteOfDrafts('topic_id', $topic->getKey()));
    }

    public function chapter(): BelongsTo
    {
        return $this->belongsTo(Chapter::class);
    }
}
