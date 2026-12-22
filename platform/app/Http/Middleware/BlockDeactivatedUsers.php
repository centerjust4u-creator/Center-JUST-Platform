<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Signs out an account as soon as it is deactivated, on every device. */
class BlockDeactivatedUsers
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->deactivated_at) {
            return $next($request);
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->withErrors([
            'email' => __('This account is not active. Please contact us.'),
        ]);
    }
}
