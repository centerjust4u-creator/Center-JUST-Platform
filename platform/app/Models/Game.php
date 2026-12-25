<?php

namespace App\Models;

use App\Models\Concerns\Bilingual;
use App\Models\Concerns\HasPosition;
use App\Models\Concerns\HasUploadedFile;
use App\Models\Concerns\RecordsChanges;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * A game or activity: one HTML file with everything inside it. The code in it is a stranger's, so it only ever runs
 * in a closed frame that is cut off from our pages and from the internet. See GameController.
 */
class Game extends Model
{
    use Bilingual, HasPosition, HasUploadedFile, HasUuids, RecordsChanges;

    public const MAX_KILOBYTES = 20 * 1024;

    protected $guarded = [];

    protected $attributes = ['is_published' => true];

    protected function casts(): array
    {
        return ['is_published' => 'boolean'];
    }

    /** What a student with access to the course may see. */
    public function scopeOpen(Builder $query): void
    {
        $query->where('is_published', true);
    }

    /**
     * The file, with our small script before everything else in it. In the closed frame the browser refuses
     * localStorage, which stops many games at once; the script gives them one that keeps their best scores.
     */
    public function html(): string
    {
        $html = Storage::disk('uploads')->get($this->path);
        $script = '<script>'.file_get_contents(resource_path('games/storage.js')).'</script>';
        foreach (['/<head\b[^>]*>/i', '/<html\b[^>]*>/i', '/<!doctype\b[^>]*>/i'] as $start) {
            if (preg_match($start, $html, $found, PREG_OFFSET_CAPTURE)) {
                return substr_replace($html, $script, $found[0][1] + strlen($found[0][0]), 0);
            }
        }

        return $script.$html;
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }
}
