<?php

namespace App\Http\Middleware;

use App\Models\ExamAttempt;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/** A student account works on the device that signed in last. The one before it is signed out at its next click. */
class OneDeviceForStudents
{
    private const COOKIE = 'device';

    private const MINUTES = 400 * 24 * 60; // As long as "Keep me signed in".

    /** Called when somebody signs in with the password. */
    public static function remember(User $user): void
    {
        if ($user->isStaff()) {
            return;
        }
        $known = request()->cookie(self::COOKIE);
        $device = is_string($known) && strlen($known) === 40 ? $known : Str::random(40);
        $user->forceFill(['device' => $device])->saveQuietly();
        Cookie::queue(self::COOKIE, $device, self::MINUTES);
    }

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user?->device || $user->device === $request->cookie(self::COOKIE) || $user->isStaff() || $this->isTakingAnExam($request)) {
            return $next($request);
        }
        // Only a page can explain what happened, so the player and other scripts are just refused.
        abort_if($request->expectsJson() || $request->routeIs('learn.video'), 401);

        // Not logout(): that would also end "Keep me signed in" on the new device.
        Auth::guard('web')->logoutCurrentDevice();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        $request->session()->put('locale', app()->getLocale());

        return redirect()->guest(route('login'))->withErrors([
            'email' => __('You were signed out here because your account was opened on another device. A student account works on one device at a time. If that was not you, sign in and change your password.'),
        ]);
    }

    /** Whoever opens the account elsewhere must not cost a student an exam: the paper on this device can be finished. */
    private function isTakingAnExam(Request $request): bool
    {
        if ($request->routeIs('learn.attempt.save', 'learn.attempt.submit')) {
            return true;
        }
        $attempt = $request->route('attempt');

        return $request->routeIs('learn.attempt') && $attempt instanceof ExamAttempt && $attempt->isRunning();
    }
}
