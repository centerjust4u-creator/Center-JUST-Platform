<?php

namespace App\Providers;

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Verified;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Spatie\Permission\Events\RoleAttachedEvent;
use Spatie\Permission\Events\RoleDetachedEvent;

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

        $this->recordAccountEvents();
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
        $names = \Spatie\Permission\Models\Role::whereKey(collect($roles)->map(
            fn ($role) => $role instanceof Model ? $role->getKey() : $role
        ))->pluck('name');
        AuditLog::record($action, $user, ['roles' => $names->all()]);
    }
}
