<?php

namespace App\Models;

use App\Enums\InquiryTopic;
use App\Enums\StudyMode;
use App\Models\Concerns\RecordsChanges;
use App\Notifications\InquiryReceived;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Notification;

/** A message from the contact form, or a student's request for a place in a course. */
class Inquiry extends Model
{
    use HasUuids, RecordsChanges;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'topic' => InquiryTopic::class,
            'study_mode' => StudyMode::class,
            'handled_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::created(function (Inquiry $inquiry) {
            if ($email = Setting::read('contact_email')) {
                Notification::route('mail', $email)->notify(new InquiryReceived($inquiry));
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    public function markAnswered(User $by): void
    {
        $this->update(['handled_at' => now(), 'handled_by' => $by->getKey()]);
    }

    public function markWaiting(): void
    {
        $this->update(['handled_at' => null, 'handled_by' => null]);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }
}
