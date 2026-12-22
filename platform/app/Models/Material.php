<?php

namespace App\Models;

use App\Models\Concerns\Bilingual;
use App\Models\Concerns\HasPosition;
use App\Models\Concerns\RecordsChanges;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** A study file. The file itself is on the private "uploads" disk and only leaves it through LearningFileController. */
class Material extends Model
{
    use Bilingual, HasPosition, HasUuids, RecordsChanges;

    /** The file types we accept, by ending. */
    public const TYPES = [
        'pdf' => 'application/pdf',
        'doc' => 'application/msword',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'ppt' => 'application/vnd.ms-powerpoint',
        'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        'xls' => 'application/vnd.ms-excel',
        'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'jpg' => 'image/jpeg',
        'png' => 'image/png',
        'webp' => 'image/webp',
    ];

    /** Types every browser can show without another program. */
    private const VIEWABLE = ['pdf', 'jpg', 'png', 'webp'];

    protected $guarded = [];

    protected $attributes = ['is_published' => true, 'can_download' => true];

    protected function casts(): array
    {
        return ['is_published' => 'boolean', 'can_download' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::saving(function (self $material) {
            if ($material->isDirty('path')) {
                $material->size_bytes = Storage::disk('uploads')->size($material->path);
            }
            // A Word or PowerPoint file cannot be read online, so without a download it would be useless.
            if (! $material->canBeViewed()) {
                $material->can_download = true;
            }
        });
        static::updated(function (self $material) {
            if ($material->wasChanged('path')) {
                Storage::disk('uploads')->delete($material->getPrevious()['path']);
            }
        });
        static::deleted(fn (self $material) => Storage::disk('uploads')->delete($material->path));
    }

    /** What a student with access to the course may see. */
    public function scopeOpen(Builder $query): void
    {
        $query->where($this->qualifyColumn('is_published'), true)
            ->where(fn (Builder $query) => $query->whereNull('lecture_id')->orWhereHas('lecture', fn (Builder $query) => $query->open()));
    }

    public function isOpen(): bool
    {
        return $this->is_published && ($this->lecture_id === null || $this->lecture->isOpen());
    }

    /** The kind of file, such as "pdf". */
    public function type(): string
    {
        return Str::lower(pathinfo($this->path, PATHINFO_EXTENSION));
    }

    public function canBeViewed(): bool
    {
        return in_array($this->type(), self::VIEWABLE, true);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function lecture(): BelongsTo
    {
        return $this->belongsTo(Lecture::class);
    }
}
