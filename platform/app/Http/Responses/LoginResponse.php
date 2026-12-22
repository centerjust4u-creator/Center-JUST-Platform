<?php

namespace App\Http\Responses;

use Illuminate\Http\RedirectResponse;
use Laravel\Fortify\Contracts\LoginResponse as Contract;

/** After signing in, everyone goes to their own pages: administration, teaching or learning. */
class LoginResponse implements Contract
{
    public function toResponse($request): RedirectResponse
    {
        return redirect()->intended($request->user()->homeUrl());
    }
}
