<?php

namespace App\Filament\Teach\Widgets;

use App\Enums\Audience;
use App\Models\Announcement;
use Filament\Widgets\Widget;
use Illuminate\Database\Eloquent\Collection;

/** What the center tells its instructors. Not shown when there is nothing. */
class CenterNews extends Widget
{
    protected static ?int $sort = 0;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'admin.center-news';

    public static function canView(): bool
    {
        return self::news()->isNotEmpty();
    }

    protected function getViewData(): array
    {
        return ['news' => self::news()];
    }

    /** @return Collection<int, Announcement> */
    private static function news(): Collection
    {
        return Announcement::out()->where('audience', Audience::Instructors)->where('sent_at', '>', now()->subDays(30))->latest('sent_at')->limit(3)->get();
    }
}
