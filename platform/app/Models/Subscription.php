<?php

namespace App\Models;

use App\Enums\AccessState;
use App\Models\Concerns\RecordsChanges;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One period during which a student can open a course. Renewing adds another one. */
class Subscription extends Model
{
    use HasUuids, RecordsChanges;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['starts_on' => 'immutable_date', 'ends_on' => 'immutable_date', 'stopped_at' => 'datetime', 'reminded_at' => 'datetime'];
    }

    /** Today in Egypt, which decides when a period begins and ends. */
    public static function today(): CarbonImmutable
    {
        return CarbonImmutable::parse(now(config('app.display_timezone'))->toDateString());
    }

    public function scopeCurrent(Builder $query): void
    {
        $today = self::today()->toDateString();
        $query->whereNull('stopped_at')->where('starts_on', '<=', $today)
            ->where(fn (Builder $query) => $query->whereNull('ends_on')->orWhere('ends_on', '>=', $today));
    }

    public function isCurrent(): bool
    {
        return $this->stopped_at === null && $this->starts_on->lte(self::today()) && ! $this->hasEnded();
    }

    public function hasEnded(): bool
    {
        return $this->ends_on !== null && $this->ends_on->lt(self::today());
    }

    /** The state of this one period; Enrollment::state looks at all of them together. */
    public function state(): AccessState
    {
        return match (true) {
            $this->stopped_at !== null => AccessState::Stopped,
            $this->hasEnded() => AccessState::Ended,
            $this->isCurrent() => AccessState::Active,
            default => AccessState::Upcoming,
        };
    }

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }

    public function giver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'given_by');
    }
}
