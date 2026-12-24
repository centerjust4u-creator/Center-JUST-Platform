<?php

namespace App\Models;

use App\Enums\PaymentStatus;
use App\Enums\RejectionReason;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/** One decision about a payment: who took it, when and why. Decisions are only ever added. */
class PaymentVerification extends Model
{
    use HasUuids;

    public const UPDATED_AT = null;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['decision' => PaymentStatus::class, 'reason' => RejectionReason::class];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Payment decisions cannot be changed.'));
        static::deleting(fn () => throw new LogicException('Payment decisions cannot be deleted.'));
    }

    /** The reason in the reader's language, followed by what staff wrote. */
    public function explanation(): ?string
    {
        $reason = $this->reason === RejectionReason::Other ? null : $this->reason?->getLabel();

        return implode(' ', array_filter([$reason, $this->note])) ?: null;
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }
}
