<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;

/**
 * One browser that opened the website on one day. It is known only by a random text in its cookie:
 * no name, address or page is kept. public/js/site.js reports it, so robots that only read pages never count.
 */
class Visit extends Model
{
    public const COOKIE = 'visitor';

    /** Kept in the cookie of a browser where staff signed in. It is never counted again. */
    private const STAFF = 'staff';

    private const MINUTES = 400 * 24 * 60; // The longest that browsers keep a cookie.

    private const ROBOTS = '/bot|crawl|spider|slurp|preview|headless|lighthouse|pagespeed|monitor/i';

    public $timestamps = false;

    public $incrementing = false;

    protected $primaryKey = null;

    protected $guarded = [];

    public static function record(Request $request): void
    {
        if ($request->user()?->isStaff()) {
            self::forgetStaff($request);

            return;
        }
        $visitor = $request->cookie(self::COOKIE);
        if ($visitor === self::STAFF || ! $request->userAgent() || preg_match(self::ROBOTS, $request->userAgent())) {
            return;
        }
        $visitor = Str::isUuid($visitor) ? $visitor : (string) Str::uuid();
        self::insertOrIgnore(['visitor' => $visitor, 'day' => self::today()->toDateString()]);
        Cookie::queue(self::COOKIE, $visitor, self::MINUTES);
    }

    /** The center's own people are not visitors, so what this browser did before they signed in goes too. */
    public static function forgetStaff(Request $request): void
    {
        if (Str::isUuid($visitor = $request->cookie(self::COOKIE))) {
            self::where('visitor', $visitor)->delete();
        }
        Cookie::queue(self::COOKIE, self::STAFF, self::MINUTES);
    }

    /** How many different visitors came from one day to another, both included. */
    public static function visitors(?CarbonImmutable $from = null, ?CarbonImmutable $to = null): int
    {
        return self::query()
            ->when($from, fn ($query) => $query->where('day', '>=', $from->toDateString()))
            ->when($to, fn ($query) => $query->where('day', '<=', $to->toDateString()))
            ->distinct()->count('visitor');
    }

    /** The day of the first visit, or null before anybody came. */
    public static function firstDay(): ?CarbonImmutable
    {
        return ($day = self::min('day')) ? CarbonImmutable::parse($day) : null;
    }

    public static function today(): CarbonImmutable
    {
        return CarbonImmutable::parse(now(config('app.display_timezone'))->toDateString());
    }
}
