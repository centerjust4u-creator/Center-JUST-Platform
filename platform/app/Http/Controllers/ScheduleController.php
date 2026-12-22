<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Artisan;

/**
 * Runs the background work (such as sending emails) where the hosting calls an address instead of a command.
 * Vercel sends CRON_SECRET with each call. Without that setting the address does not exist.
 */
class ScheduleController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $secret = (string) config('services.cron.secret');
        abort_if($secret === '' || ! hash_equals($secret, (string) $request->bearerToken()), 404);

        Artisan::call('schedule:run');

        return response()->noContent();
    }
}
