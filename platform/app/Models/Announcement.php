<?php

namespace App\Models;

use App\Enums\AnnouncementKind;
use App\Enums\AnnouncementState;
use App\Enums\Audience;
use App\Enums\NoticeKind;
use App\Models\Concerns\RecordsChanges;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use LogicException;

/** News for students or instructors. It may be written in one language only. */
class Announcement extends Model
{
    use HasUuids, RecordsChanges;

    protected $guarded = [];

    protected $attributes = ['publish_at' => null, 'sent_at' => null, 'withdrawn_at' => null, 'send_email' => false];

    protected function casts(): array
    {
        return [
            'kind' => AnnouncementKind::class, 'audience' => Audience::class, 'send_email' => 'boolean',
            'publish_at' => 'datetime', 'sent_at' => 'datetime', 'withdrawn_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (self $announcement) {
            if ($announcement->getRawOriginal('sent_at') !== null && $announcement->isDirty(['audience', 'send_email', 'publish_at', 'sent_at'])) {
                throw new LogicException('The audience of an announcement that has gone out cannot change.');
            }
        });
        static::deleting(function (self $announcement) {
            if ($announcement->sent_at !== null) {
                throw new LogicException('An announcement that has gone out is kept.');
            }
        });
    }

    /** The reader's language, or the other one when it is missing. */
    public function text(string $field): string
    {
        $locale = app()->getLocale();

        return (string) ($this->{"{$field}_$locale"} ?: $this->{$field.($locale === 'ar' ? '_en' : '_ar')});
    }

    public function state(): AnnouncementState
    {
        return match (true) {
            $this->withdrawn_at !== null => AnnouncementState::Withdrawn,
            $this->sent_at !== null => AnnouncementState::Sent,
            $this->publish_at !== null => AnnouncementState::Scheduled,
            default => AnnouncementState::Draft,
        };
    }

    /** The people it is for, as things are today. @return Builder<User> */
    public function recipients(): Builder
    {
        $students = User::whereNull('deactivated_at')->whereHas('student');
        $inCourses = fn (Builder $query) => $students->whereHas('student.enrollments', fn (Builder $enrollments) => $enrollments->open()->whereIn('course_id', $query->select('courses.id')));

        return match ($this->audience) {
            Audience::Everyone => $students,
            Audience::Years => $students->whereHas('student', fn (Builder $query) => $query->whereIn('academic_year_id', $this->years()->select('academic_years.id'))),
            Audience::Subjects => $inCourses(Course::whereIn('subject_id', $this->subjects()->select('subjects.id'))),
            Audience::Courses => $inCourses(Course::whereIn('id', $this->courses()->select('courses.id'))),
            Audience::People => $students->whereIn('id', $this->people()->select('users.id')),
            Audience::Instructors => User::whereNull('deactivated_at')->whereHas('instructor'),
        };
    }

    /** Puts it in the portal of every recipient, now. Emails follow as the mailbox allows. */
    public function send(): void
    {
        DB::transaction(function () {
            // Locked and read again, so that a second click or the clock cannot send it twice.
            $this->setRawAttributes(self::whereKey($this->getKey())->lockForUpdate()->sole()->getAttributes(), true);
            if ($this->sent_at !== null) {
                throw ValidationException::withMessages(['sent_at' => __('This announcement has already gone out.')]);
            }
            $this->update(['sent_at' => now()]);
            $teachers = $this->audience === Audience::Instructors;
            $link = $teachers ? route('filament.teach.pages.dashboard', absolute: false) : route('learn.announcement', $this, false);
            $this->recipients()->toBase()->orderBy('id')->select(['id', 'email_verified_at'])->get()->chunk(500)->each(fn ($people) => Notice::insert($people->map(fn (object $person) => [
                'id' => (string) Str::uuid7(), 'user_id' => $person->id, 'announcement_id' => $this->getKey(), 'kind' => NoticeKind::Announcement->value,
                'link' => $link, 'wants_email' => $this->send_email && $person->email_verified_at !== null, 'created_at' => now(), 'updated_at' => now(),
            ])->all()));
        });
    }

    /** Chooses the moment when it goes out by itself; no moment makes it a draft again. */
    public function schedule(?CarbonInterface $at): void
    {
        $this->update(['publish_at' => $at]);
    }

    /** Sends every announcement whose time has come. Runs every minute. */
    public static function sendDue(): void
    {
        self::whereNull('sent_at')->where('publish_at', '<=', now())->get()->each->send();
    }

    /** Students no longer see it, and emails that have not left yet are not sent. */
    public function withdraw(): void
    {
        $this->update(['withdrawn_at' => now()]);
    }

    public function scopeOut(Builder $query): void
    {
        $query->whereNotNull('sent_at')->whereNull('withdrawn_at');
    }

    /** What this student received, and earlier news for a year or course they joined later. */
    public function scopeVisibleTo(Builder $query, Student $student): void
    {
        $courses = Course::whereIn('id', $student->enrollments()->open()->select('course_id'));
        $query->out()->where(fn (Builder $query) => $query
            ->where('audience', Audience::Everyone)
            ->orWhereHas('notices', fn (Builder $query) => $query->where('user_id', $student->user_id))
            ->orWhere(fn (Builder $query) => $query->where('audience', Audience::Years)
                ->whereHas('years', fn (Builder $query) => $query->whereKey($student->academic_year_id)))
            ->orWhere(fn (Builder $query) => $query->where('audience', Audience::Subjects)
                ->whereHas('subjects', fn (Builder $query) => $query->whereIn('subjects.id', $courses->clone()->select('subject_id'))))
            ->orWhere(fn (Builder $query) => $query->where('audience', Audience::Courses)
                ->whereHas('courses', fn (Builder $query) => $query->whereIn('courses.id', $courses->clone()->select('id')))));
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function notices(): HasMany
    {
        return $this->hasMany(Notice::class);
    }

    public function years(): BelongsToMany
    {
        return $this->belongsToMany(AcademicYear::class, 'announcement_targets');
    }

    public function subjects(): BelongsToMany
    {
        return $this->belongsToMany(Subject::class, 'announcement_targets');
    }

    public function courses(): BelongsToMany
    {
        return $this->belongsToMany(Course::class, 'announcement_targets');
    }

    public function people(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'announcement_targets');
    }
}
