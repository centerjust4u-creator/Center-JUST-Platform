<?php

namespace App\Models;

use App\Enums\InquiryTopic;
use App\Enums\NoticeKind;
use App\Enums\PaymentStatus;
use App\Enums\RejectionReason;
use App\Enums\StudyMode;
use App\Models\Concerns\RecordsChanges;
use App\Notifications\PaymentDecided;
use App\Notifications\PaymentReceived;
use App\Rules\PhoneNumber;
use Carbon\CarbonInterface;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/** A transfer a student says they made for a course. Only a member of staff can approve it, and only approval opens the course. */
class Payment extends Model
{
    use HasUuids, RecordsChanges;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'status' => PaymentStatus::class,
            'price_egp' => 'decimal:2',
            'received_egp' => 'decimal:2',
            'study_mode' => StudyMode::class,
        ];
    }

    /** One spelling for each transaction number: no spaces or signs, capitals, and 012 for ٠١٢. */
    public static function cleanReference(string $typed): string
    {
        return Str::upper(preg_replace('/[^A-Za-z0-9]/', '', PhoneNumber::latinDigits($typed)));
    }

    /**
     * Saves what the student sent, to be checked by staff.
     *
     * @param  array{reference: string, study_mode?: ?string, message?: ?string}  $details
     */
    public static function submit(Student $student, Course $course, array $details, UploadedFile $receipt): self
    {
        $path = $receipt->store('payments', 'uploads');
        try {
            $payment = DB::transaction(function () use ($student, $course, $details, $receipt, $path) {
                // The student's row is locked so that two clicks cannot send the same payment twice.
                Student::whereKey($student->getKey())->lockForUpdate()->first();
                if ($student->payments()->pending()->where('course_id', $course->getKey())->exists()) {
                    throw ValidationException::withMessages(['reference' => __('You have already sent a payment for this course. We are checking it.')]);
                }
                if (self::where('approved_reference', $details['reference'])->exists()
                    || $student->payments()->pending()->where('reference', $details['reference'])->exists()) {
                    throw ValidationException::withMessages(['reference' => __('This transaction number has already been used. Please check it, or contact us.')]);
                }
                $payment = $student->payments()->create([...$details, 'course_id' => $course->getKey(), 'status' => PaymentStatus::Pending, 'price_egp' => $course->price_egp]);
                $payment->proof()->create(['path' => $path, 'file_name' => Str::limit(basename($receipt->getClientOriginalName()), 200, '')]);

                return $payment;
            });
        } catch (Throwable $problem) {
            Storage::disk('uploads')->delete($path);
            throw $problem;
        }
        if ($email = Setting::read('contact_email')) {
            Notification::route('mail', $email)->notify(new PaymentReceived($payment));
        }

        return $payment;
    }

    /** Accepts the payment and opens the course until the last day, which is included. No last day means no end. */
    public function approve(User $by, string $received, ?CarbonInterface $until): void
    {
        $this->decide(PaymentStatus::Pending, PaymentStatus::Approved, $by, function () use ($by, $received, $until) {
            if ($this->twins()->where('status', PaymentStatus::Approved)->exists()) {
                $this->refuseSecondApproval();
            }
            $period = Enrollment::grant($this->student, $this->course, $until, $by);
            try {
                $this->update(['status' => PaymentStatus::Approved, 'received_egp' => $received, 'approved_reference' => $this->reference, 'subscription_id' => $period?->getKey()]);
            } catch (UniqueConstraintViolationException) {
                $this->refuseSecondApproval();
            }
            Inquiry::where(['topic' => InquiryTopic::PlaceRequest, 'user_id' => $this->student->user_id, 'course_id' => $this->course_id])
                ->whereNull('handled_at')->get()->each->markAnswered($by);
        });
    }

    public function reject(User $by, RejectionReason $reason, ?string $note = null): void
    {
        $this->decide(PaymentStatus::Pending, PaymentStatus::Rejected, $by,
            fn () => $this->update(['status' => PaymentStatus::Rejected]), $reason, $note);
    }

    /** Takes back an approval given by mistake, and closes the period of access it opened. Other periods stay. */
    public function reverse(User $by, string $note): void
    {
        $this->decide(PaymentStatus::Approved, PaymentStatus::Reversed, $by, function () use ($by) {
            $period = $this->subscription;
            if ($period && $period->stopped_at === null && ! $period->hasEnded()) {
                $period->update(['stopped_at' => now(), 'stopped_by' => $by->getKey()]);
            }
            $this->update(['status' => PaymentStatus::Reversed, 'approved_reference' => null]);
        }, note: $note);
    }

    private function decide(PaymentStatus $from, PaymentStatus $to, User $by, Closure $change, ?RejectionReason $reason = null, ?string $note = null): void
    {
        DB::transaction(function () use ($from, $to, $by, $change, $reason, $note) {
            // Locked and read again, so that two members of staff cannot decide at the same moment.
            $now = self::whereKey($this->getKey())->lockForUpdate()->firstOrFail();
            $this->setRawAttributes($now->getAttributes(), true);
            if ($this->status !== $from) {
                throw ValidationException::withMessages(['status' => __('Someone has already decided about this payment. Open it again to see the decision.')]);
            }
            $change();
            $this->decisions()->create(['decision' => $to, 'reason' => $reason, 'note' => $note, 'decided_by' => $by->getKey()]);
        });
        $this->load('decisions.decider');
        $this->student->user->notify(new PaymentDecided($this));
        Notice::tell($this->student->user, match ($to) {
            PaymentStatus::Approved => NoticeKind::PaymentApproved,
            PaymentStatus::Rejected => NoticeKind::PaymentRejected,
            PaymentStatus::Reversed => NoticeKind::PaymentReversed,
        }, ['course' => $this->course], route($to === PaymentStatus::Approved ? 'learn.courses' : 'learn.payments', absolute: false));
    }

    private function refuseSecondApproval(): never
    {
        throw ValidationException::withMessages(['reference' => __('Another payment with this transaction number is already approved.')]);
    }

    /** Other payments with the same transaction number: a repeated attempt, or one receipt used twice. */
    public function twins(): Builder
    {
        return self::where('reference', $this->reference)->whereKeyNot($this->getKey());
    }

    /** The access the student has to this course now, if it is open or about to open. */
    public function runningAccess(): ?Enrollment
    {
        $enrollment = $this->student->enrollments()->where('course_id', $this->course_id)->with('subscriptions')->first();

        return $enrollment?->isRunning() ? $enrollment : null;
    }

    /** What staff see filled in when they approve. */
    public function suggestedLastDay(): ?CarbonInterface
    {
        $access = $this->runningAccess();
        $present = $access?->lastDay();
        if ($access && $present === null) {
            return null;
        }
        $last = $this->course->usualLastDay($present?->addDay() ?? Subscription::today());

        return $present && ($last === null || $last->lt($present)) ? $present : $last;
    }

    public function scopePending(Builder $query): void
    {
        $query->where('status', PaymentStatus::Pending);
    }

    public function price(): string
    {
        return Course::pounds($this->price_egp);
    }

    public function received(): string
    {
        return Course::pounds($this->received_egp ?? $this->price_egp);
    }

    /** The newest decision, if there is one. */
    public function decision(): ?PaymentVerification
    {
        return $this->decisions->first();
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    public function proof(): HasOne
    {
        return $this->hasOne(PaymentProof::class);
    }

    public function decisions(): HasMany
    {
        return $this->hasMany(PaymentVerification::class)->orderByDesc('created_at')->orderByDesc('id');
    }
}
