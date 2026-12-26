<?php

use App\Http\Middleware\BlockDeactivatedUsers;
use App\Http\Middleware\ConvertArabicDigits;
use App\Http\Middleware\OneDeviceForStudents;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Set only where our own proxy stands in front, as on the test server. Otherwise visitors could fake their address.
        $middleware->trustProxies(at: env('TRUSTED_PROXIES'));
        $middleware->append(SecurityHeaders::class);
        // A changed password signs out every other device.
        $middleware->authenticateSessions();
        $middleware->web(append: [SetLocale::class, BlockDeactivatedUsers::class, OneDeviceForStudents::class, ConvertArabicDigits::class]);
        // It only adds one to the number of visitors, and must also work on a page that stayed open for hours.
        $middleware->validateCsrfTokens(except: ['visit']);
        $middleware->redirectUsersTo('/account');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
