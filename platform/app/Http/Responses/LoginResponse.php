<?php

namespace App\Http\Responses;

use Illuminate\Http\RedirectResponse;
use Laravel\Fortify\Contracts\LoginResponse as Contract;
use Laravel\Fortify\Contracts\TwoFactorLoginResponse;

/** After signing in, everyone goes to their own pages: administration, teaching or learning. */
class LoginResponse implements Contract, TwoFactorLoginResponse
{
    public function toResponse($request): RedirectResponse
    {
        // A student who chose a course before signing in goes on with that course.
        $home = $request->session()->has('wanted_course') && $request->user()->student ? route('account') : $request->user()->homeUrl();

        return redirect()->intended($home);
    }
}
