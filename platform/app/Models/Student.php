<?php

namespace App\Models;

use App\Enums\PaymentStatus;
use App\Models\Concerns\RecordsChanges;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Student extends Model
{
    use HasUuids, RecordsChanges;

    protected $guarded = [];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function requests(): HasMany
    {
        return $this->hasMany(Inquiry::class, 'user_id', 'user_id');
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function videoAgreements(): HasMany
    {
        return $this->hasMany(VideoAgreement::class);
    }

    /** The newest payment of each course that is being checked, or was not accepted in the last two weeks. */
    public function paymentNews(): Collection
    {
        return $this->payments()->with(['course', 'decisions'])->latest()->latest('id')->get()->unique('course_id')
            ->filter(fn (Payment $payment) => $payment->status === PaymentStatus::Pending
                || ($payment->status === PaymentStatus::Rejected && $payment->decision()?->created_at->gt(now()->subWeeks(2))))->values();
    }

    public function progress(): HasMany
    {
        return $this->hasMany(LectureProgress::class);
    }

    public function examAttempts(): HasMany
    {
        return $this->hasMany(ExamAttempt::class);
    }

    /** Whether the student can open the lectures and materials of a course today. */
    public function canStudy(Course $course): bool
    {
        return $this->enrollments()->open()->where('course_id', $course->getKey())->exists();
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }
}
