<?php

namespace App\Models;

use App\Enums\VideoStatus;
use App\Models\Concerns\RecordsChanges;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

/** One uploaded video. The file itself is on the private "uploads" disk and only leaves it through LearningFileController. */
class VideoAsset extends Model
{
    use HasUuids, RecordsChanges;

    /** The video types that every phone and computer can play. */
    public const TYPES = ['mp4' => 'video/mp4', 'webm' => 'video/webm'];

    /** 3 GB. */
    public const MAX_BYTES = 3 * 1024 ** 3;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['status' => VideoStatus::class];
    }

    protected static function booted(): void
    {
        static::deleted(fn (self $video) => Storage::disk('uploads')->delete($video->path));
    }

    /** Uploads that nobody finished. They would only take space. */
    public static function deleteAbandoned(): void
    {
        self::where('status', VideoStatus::Uploading)->where('updated_at', '<', now()->subDays(2))->doesntHave('lectures')->get()->each->delete();
    }

    public function scopeUnused(Builder $query): void
    {
        $query->doesntHave('lectures');
    }

    public function isReady(): bool
    {
        return $this->status === VideoStatus::Ready;
    }

    /** Such as "1:05:20". */
    public function length(): ?string
    {
        return match (true) {
            $this->duration_seconds === null => null,
            $this->duration_seconds >= 3600 => intdiv($this->duration_seconds, 3600).gmdate(':i:s', $this->duration_seconds),
            default => intdiv($this->duration_seconds, 60).gmdate(':s', $this->duration_seconds),
        };
    }

    public function lectures(): HasMany
    {
        return $this->hasMany(Lecture::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
