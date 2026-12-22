<?php

namespace App\Http\Responses;

use Filament\Facades\Filament;
use Illuminate\Http\RedirectResponse;
use Laravel\Fortify\Contracts\LoginResponse as Contract;

/** After signing in, staff go to the administration pages and students to their account. */
class LoginResponse implements Contract
{
    public function toResponse($request): RedirectResponse
    {
        $panel = Filament::getPanel('admin');

        return redirect()->intended($request->user()->canAccessPanel($panel) ? route('filament.admin.pages.dashboard') : route('account'));
    }
}
