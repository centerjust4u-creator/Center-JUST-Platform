<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Chooses English or Arabic: the link just pressed, then the account's choice, then this browser's. */
class SetLocale
{
    public const LOCALES = ['en', 'ar'];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $asked = $request->query('lang');

        if (in_array($asked, self::LOCALES, true)) {
            $request->session()->put('locale', $asked);
            if ($user && $user->locale !== $asked) {
                $user->update(['locale' => $asked]);
            }
        }

        app()->setLocale($user?->locale ?? $request->session()->get('locale', 'en'));

        return $next($request);
    }
}
