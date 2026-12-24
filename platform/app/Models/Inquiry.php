<?php

namespace App\Models;

use App\Enums\InquiryTopic;
use App\Enums\NoticeKind;
use App\Enums\StudyMode;
use App\Models\Concerns\RecordsChanges;
use App\Notifications\InquiryReceived;
use App\Notifications\MessageAnswered;
use App\Notifications\StudentQuestion;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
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
            if ($inquiry->topic !== InquiryTopic::FromCenter) {
                $inquiry->tellStaff();
            }
        });
    }

    /** The instructors of the course hear about its questions. Everything else, and a question nobody could see, goes to the center. */
    private function tellStaff(?string $further = null): void
    {
        $instructors = in_array($this->topic, InquiryTopic::forInstructors(), true) && $this->course_id
            ? User::whereNull('deactivated_at')->whereHas('instructor.courses', fn (Builder $query) => $query->whereKey($this->course_id))->get()->filter->teaches()
            : collect();
        if ($instructors->isNotEmpty()) {
            Notification::send($instructors, new StudentQuestion($this, $further ?? (string) $this->message));
        } elseif ($email = Setting::read('contact_email')) {
            Notification::route('mail', $email)->notify(new InquiryReceived($this, $further));
        }
    }

    /** Begins a conversation with a student. */
    public static function begin(User $student, string $body, User $by, ?Course $about = null): self
    {
        return DB::transaction(function () use ($student, $body, $by, $about) {
            $inquiry = self::create([
                'topic' => InquiryTopic::FromCenter, 'user_id' => $student->getKey(), 'course_id' => $about?->getKey(),
                'name' => $student->name, 'email' => $student->email, 'phone' => $student->phone, 'locale' => $student->locale,
            ]);
            $inquiry->answer($body, $by);

            return $inquiry;
        });
    }

    /** Our answer. The person gets it by email, and a student also in the learning portal. */
    public function answer(string $body, User $by): void
    {
        $message = DB::transaction(function () use ($body, $by) {
            $this->markAnswered($by);

            return $this->messages()->create(['user_id' => $by->getKey(), 'from_staff' => true, 'body' => $body]);
        });
        // The page that is open shows the new answer at once.
        $this->unsetRelation('messages')->unsetRelation('handler');
        $student = $this->user?->student !== null;
        if ($student) {
            Notice::tell($this->user, NoticeKind::MessageAnswered, [], route('learn.help.show', $this, false));
        }
        ($this->user ?? Notification::route('mail', $this->email))->notify((new MessageAnswered($message, $student))->locale($this->user?->locale ?? $this->locale));
    }

    /** The student writes again, which puts the conversation back among those that wait for us. */
    public function writeAgain(string $body): void
    {
        $waiting = $this->handled_at === null;
        DB::transaction(function () use ($body) {
            $this->messages()->create(['user_id' => $this->user_id, 'from_staff' => false, 'body' => $body]);
            $this->markWaiting();
        });
        // One email is enough until somebody answers.
        if (! $waiting) {
            $this->tellStaff($body);
        }
    }

    /** What this instructor may read: questions and messages about their own courses. */
    public function scopeAboutCoursesOf(Builder $query, User $instructor): void
    {
        $query->whereIn('topic', InquiryTopic::forInstructors())->whereHas('course', fn (Builder $query) => $query->taughtBy($instructor));
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class)->orderBy('created_at')->orderBy('id');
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
