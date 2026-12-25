<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Actions\Fortify\UpdateUserPassword;
use App\Actions\Fortify\UpdateUserProfileInformation;
use App\Http\Responses\LoginResponse;
use App\Models\AcademicYear;
use App\Models\Course;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Laravel\Fortify\Contracts\TwoFactorLoginResponse;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\LoginRateLimiter;

class FortifyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(LoginResponseContract::class, LoginResponse::class);
        $this->app->singleton(TwoFactorLoginResponse::class, LoginResponse::class);
    }

    public function boot(): void
    {
        Fortify::createUsersUsing(CreateNewUser::class);
        Fortify::updateUserProfileInformationUsing(UpdateUserProfileInformation::class);
        Fortify::updateUserPasswordsUsing(UpdateUserPassword::class);
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);

        Fortify::loginView('auth.login');
        Fortify::registerView(function (Request $request) {
            // Remembered so the account page can offer the same course after registration.
            $course = Course::published()->where('slug', $request->string('course'))->first();
            if ($course) {
                $request->session()->put('wanted_course', $course->slug);
            }

            return view('auth.register', ['years' => AcademicYear::active()->get(), 'course' => $course]);
        });
        Fortify::requestPasswordResetLinkView('auth.forgot-password');
        Fortify::resetPasswordView(fn (Request $request) => view('auth.reset-password', ['request' => $request]));
        Fortify::verifyEmailView('auth.verify-email');
        Fortify::confirmPasswordView('auth.confirm-password');
        Fortify::twoFactorChallengeView('auth.two-step');

        RateLimiter::for('login', fn (Request $request) => Limit::perMinute(5)
            ->by(app(LoginRateLimiter::class)->throttleKeyFor($request)));

        RateLimiter::for('two-factor', fn (Request $request) => Limit::perMinute(5)->by((string) $request->session()->get('login.id')));
        // Many students share one address (the center's Wi-Fi, or a mobile network) and may all sign in just before an exam,
        // so this only stops floods. Guessing one person's password is stopped by the "login" limit above. The other forms send emails.
        RateLimiter::for('accounts', fn (Request $request) => match (true) {
            $request->isMethod('GET') => Limit::none(),
            $request->routeIs('login.store', 'two-factor.login.store', 'logout') => Limit::perMinute(200)->by('sign-in:'.$request->ip()),
            default => Limit::perMinute(30)->by($request->ip()),
        });
        RateLimiter::for('inquiries', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));
    }
}
