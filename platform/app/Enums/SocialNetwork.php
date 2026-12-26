<?php

namespace App\Enums;

use App\Models\Setting;

/** Where CENTER JUST can be followed. Each value is also the key of the setting that holds the link. */
enum SocialNetwork: string
{
    case FacebookPage = 'facebook_page';
    case FacebookGroup = 'facebook_group';
    case YouTube = 'youtube';
    case Instagram = 'instagram';
    case TikTok = 'tiktok';
    case Telegram = 'telegram';

    /** @return list<string> */
    public static function keys(): array
    {
        return array_column(self::cases(), 'value');
    }

    /** The links the owner has filled in, by key, in the order of the list above. @return array<string, string> */
    public static function links(): array
    {
        return array_filter(array_combine(self::keys(), array_map(Setting::read(...), self::keys())));
    }

    public function label(): string
    {
        return match ($this) {
            self::FacebookPage => __('Facebook page'),
            self::FacebookGroup => __('Facebook group'),
            self::YouTube => __('YouTube'),
            self::Instagram => __('Instagram'),
            self::TikTok => __('TikTok'),
            self::Telegram => __('Telegram'),
        };
    }

    public function example(): string
    {
        return match ($this) {
            self::FacebookPage => 'https://www.facebook.com/...',
            self::FacebookGroup => 'https://www.facebook.com/groups/...',
            self::YouTube => 'https://www.youtube.com/@...',
            self::Instagram => 'https://www.instagram.com/...',
            self::TikTok => 'https://www.tiktok.com/@...',
            self::Telegram => 'https://t.me/...',
        };
    }

    /** People paste links in several forms. They are all kept as https, with letters of other alphabets encoded. */
    public static function tidy(?string $link): ?string
    {
        $link = trim((string) $link);
        if ($link === '') {
            return null;
        }
        $link = preg_match('~^https?://~i', $link) ? preg_replace('~^https?://~i', 'https://', $link) : 'https://'.$link;

        return preg_replace_callback('/[^\x00-\x7F]+/', fn (array $match) => rawurlencode($match[0]), $link);
    }

    /** True when a tidy link leads to a page of this network, and not to its front page or to another website. */
    public function accepts(string $link): bool
    {
        $parts = filter_var($link, FILTER_VALIDATE_URL) ? parse_url($link) : [];
        $host = strtolower($parts['host'] ?? '');
        $path = $parts['path'] ?? '';
        $known = collect($this->hosts())->contains(fn (string $own) => $host === $own || str_ends_with($host, '.'.$own));
        if (! $known || isset($parts['user']) || trim($path, '/') === '') {
            return false;
        }

        // The page and the group are both on Facebook, so one is easily pasted in the place of the other.
        return match ($this) {
            self::FacebookPage => ! preg_match('~^/(groups|share/g)/~', $path),
            self::FacebookGroup => (bool) preg_match('~^/(groups|share(/g)?)/[^/]~', $path),
            default => true,
        };
    }

    /** @return list<string> */
    private function hosts(): array
    {
        return match ($this) {
            self::FacebookPage, self::FacebookGroup => ['facebook.com', 'fb.com'],
            self::YouTube => ['youtube.com'],
            self::Instagram => ['instagram.com'],
            self::TikTok => ['tiktok.com'],
            self::Telegram => ['t.me', 'telegram.me'],
        };
    }
}
