<?php

namespace App\Providers;

use App\Enums\Role;
use App\Http\Middleware\OneDeviceForStudents;
use App\Models\AuditLog;
use App\Models\Setting;
use App\Models\User;
use App\Models\Visit;
use App\Policies\RolePolicy;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Verified;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Spatie\Permission\Events\RoleAttachedEvent;
use Spatie\Permission\Events\RoleDetachedEvent;
use Spatie\Permission\Models\Role as RoleModel;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Model::shouldBeStrict(! $this->app->isProduction());
        URL::forceHttps($this->app->isProduction());
        Password::defaults(fn () => Password::min(10)->max(72));

        // The platform owner may do everything.
        Gate::before(fn (User $user) => $user->hasRole(Role::SuperAdministrator) ? true : null);

        View::composer('components.layout', fn ($view) => $view->with('contactEmail', Setting::read('contact_email')));

        Gate::policy(RoleModel::class, RolePolicy::class);

        $this->recordAccountEvents();

        // "Keep me signed in" also signs in again by itself, and must not take the place of the student's newer device.
        Event::listen(function (Login $event) {
            if (! Auth::viaRemember()) {
                OneDeviceForStudents::remember($event->user);
            }
        });

        Event::listen(function (Login $event) {
            if ($event->user->isStaff()) {
                Visit::forgetStaff(request());
            }
        });

        // The link was sent to this address, so using it confirms the address.
        Event::listen(function (PasswordReset $event) {
            if (! $event->user->hasVerifiedEmail()) {
                $event->user->markEmailAsVerified();
            }
        });
    }

    private function recordAccountEvents(): void
    {
        Event::listen(fn (Login $event) => AuditLog::record('signed-in', $event->user, by: $event->user));
        Event::listen(fn (Verified $event) => AuditLog::record('email-verified', $event->user, by: $event->user));
        Event::listen(fn (PasswordReset $event) => AuditLog::record('password-reset', $event->user, by: $event->user));
        Event::listen(fn (RoleAttachedEvent $event) => $this->recordRoles('role-added', $event->model, $event->rolesOrIds));
        Event::listen(fn (RoleDetachedEvent $event) => $this->recordRoles('role-removed', $event->model, $event->rolesOrIds));
    }

    private function recordRoles(string $action, Model $user, mixed $roles): void
    {
        $names = RoleModel::whereKey(collect($roles)->map(
            fn ($role) => $role instanceof Model ? $role->getKey() : $role
        ))->pluck('name');
        AuditLog::record($action, $user, ['roles' => $names->all()]);
    }
}
