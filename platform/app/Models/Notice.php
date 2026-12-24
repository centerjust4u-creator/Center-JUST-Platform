<?php

namespace App\Models;

use App\Enums\NoticeKind;
use App\Notifications\NoticeEmail;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Throwable;

/**
 * Something one person is told in their portal. The text is made when it is read, in the reader's language.
 *
 * Emails about urgent things (payments, passwords, answers) are sent at once by their own notification classes.
 * The others wait here, because the center's mailbox may send only a limited number a day.
 */
class Notice extends Model
{
    use HasUuids;

    /** An email that could not leave within this time is not sent any more. The notice in the portal stays. */
    public const EMAIL_DAYS = 7;

    /** Emails sent in one minute at most, so that other scheduled work is not held up. */
    private const EMAILS_EACH_TIME = 15;

    private const EMAIL_ATTEMPTS = 5;

    protected $table = 'notifications';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['kind' => NoticeKind::class, 'data' => 'array', 'read_at' => 'datetime', 'wants_email' => 'boolean', 'emailed_at' => 'datetime'];
    }

    /**
     * @param  array<string, Course|Exam|CarbonInterface>  $about  what the words :course, :exam and :date of the text stand for
     * @param  string  $link  the address of the page to open, without the domain
     */
    public static function tell(User $user, NoticeKind $kind, array $about, string $link, bool $email = false): self
    {
        return self::create([
            'user_id' => $user->getKey(), 'kind' => $kind, 'link' => $link, 'wants_email' => $email && $user->hasVerifiedEmail(),
            'data' => array_map(fn (Model|CarbonInterface $thing) => $thing instanceof Model
                ? ['en' => $thing->title_en, 'ar' => $thing->title_ar] : $thing->toDateString(), $about),
        ]);
    }

    /** @return array<string, string> */
    public function words(): array
    {
        return array_map(fn (array|string $word) => is_array($word)
            ? ($word[app()->getLocale()] ?: $word['en'])
            : CarbonImmutable::parse($word)->translatedFormat('j F Y'), $this->data ?? []);
    }

    public function title(): string
    {
        return $this->kind->title($this);
    }

    public function text(): string
    {
        return $this->kind->text($this);
    }

    public function markRead(): void
    {
        if ($this->read_at === null) {
            $this->update(['read_at' => now()]);
        }
    }

    public function scopeUnread(Builder $query): void
    {
        $query->whereNull('read_at');
    }

    /** Leaves out announcements that were taken back. */
    public function scopeShown(Builder $query): void
    {
        $query->where(fn (Builder $query) => $query->whereNull('announcement_id')
            ->orWhereHas('announcement', fn (Builder $query) => $query->whereNull('withdrawn_at')));
    }

    /** Emails that still have to go out. Whoever has read the notice in the portal needs no email. */
    public function scopeWaitingForEmail(Builder $query): void
    {
        $query->shown()->unread()->where('wants_email', true)->whereNull('emailed_at')
            ->where('email_attempts', '<', self::EMAIL_ATTEMPTS)
            ->where('created_at', '>', now()->subDays(self::EMAIL_DAYS))
            ->whereHas('user', fn (Builder $query) => $query->whereNull('deactivated_at'));
    }

    /** How many of these emails may still leave in the 24 hours that end now. */
    public static function emailsLeft(): int
    {
        return max(0, config('mail.bulk_per_day') - self::where('emailed_at', '>', now()->subDay())->count());
    }

    /** Runs every minute. Results and reminders go before announcements, and the oldest first. */
    public static function sendWaitingEmails(): void
    {
        $waiting = self::waitingForEmail()->with(['user', 'announcement'])
            ->orderBy('email_attempts')->orderByRaw('case when announcement_id is null then 0 else 1 end')->orderBy('created_at')
            ->limit(min(self::emailsLeft(), self::EMAILS_EACH_TIME))->get();
        foreach ($waiting as $notice) {
            // Written down before sending: a crash in between loses one email, but never sends it twice.
            $notice->update(['emailed_at' => now(), 'email_attempts' => $notice->email_attempts + 1]);
            try {
                $notice->user->notifyNow(new NoticeEmail($notice));
            } catch (Throwable $problem) {
                $notice->update(['emailed_at' => null]);
                report($problem);
            }
        }
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function announcement(): BelongsTo
    {
        return $this->belongsTo(Announcement::class);
    }
}
