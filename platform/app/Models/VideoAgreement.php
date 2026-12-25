<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A student's yes to the rule about the lecture videos. The owner writes the rule; new words ask every student again. */
class VideoAgreement extends Model
{
    use HasUuids;

    public const KEYS = ['video_rule_en', 'video_rule_ar'];

    public const UPDATED_AT = null;

    protected $guarded = [];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** The rule in the language of the page. */
    public static function rule(): ?string
    {
        return Setting::read('video_rule_'.app()->getLocale());
    }

    /** Changes with every change of the words, in either language. */
    public static function version(): string
    {
        return hash('sha256', implode("\n", array_map(Setting::read(...), self::KEYS)));
    }

    public static function isMissingFor(Student $student): bool
    {
        return filled(self::rule()) && ! $student->videoAgreements()->where('version', self::version())->exists();
    }

    public static function accept(Student $student): void
    {
        // createOrFirst: a double press must not fail.
        $student->videoAgreements()->createOrFirst(['version' => self::version()], ['text' => self::rule(), 'ip_address' => request()->ip()]);
    }
}
