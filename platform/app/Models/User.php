<?php

namespace App\Models;

use App\Enums\Permission;
use App\Enums\Role;
use App\Models\Concerns\RecordsChanges;
use App\Notifications\ResetPassword;
use App\Notifications\VerifyEmail;
use Database\Factories\UserFactory;
use Filament\Facades\Filament;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'phone', 'locale', 'password'])]
#[Hidden(['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes', 'device'])]
class User extends Authenticatable implements FilamentUser, HasLocalePreference, MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, HasUuids, Notifiable, RecordsChanges, TwoFactorAuthenticatable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'deactivated_at' => 'datetime',
            'two_factor_confirmed_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /** One spelling per address, so the same person cannot open two accounts by changing capitals. */
    protected function email(): Attribute
    {
        return Attribute::set(fn (string $value) => Str::lower(trim($value)));
    }

    public function student(): HasOne
    {
        return $this->hasOne(Student::class);
    }

    public function instructor(): HasOne
    {
        return $this->hasOne(Instructor::class);
    }

    public function inquiries(): HasMany
    {
        return $this->hasMany(Inquiry::class);
    }

    /** What the learning portal tells this person. */
    public function notices(): HasMany
    {
        return $this->hasMany(Notice::class);
    }

    public function isStaff(): bool
    {
        return $this->roles->contains(fn ($role) => $role->name !== Role::Student->value);
    }

    /** Deactivated accounts are signed out by the BlockDeactivatedUsers middleware. */
    public function canAccessPanel(Panel $panel): bool
    {
        return $panel->getId() === 'teach'
            ? $this->teaches()
            : $this->isStaff() && $this->canAny(Permission::opensAdministration());
    }

    /** An instructor whose sign-in is connected to a profile, so that we know which courses are theirs. */
    public function teaches(): bool
    {
        return $this->isStaff() && $this->instructor !== null && $this->can(Permission::ManageLearningContent);
    }

    /** The first page after signing in. */
    public function homeUrl(): string
    {
        return match (true) {
            $this->canAccessPanel(Filament::getPanel('admin')) => route('filament.admin.pages.dashboard'),
            $this->canAccessPanel(Filament::getPanel('teach')) => route('filament.teach.pages.dashboard'),
            $this->student !== null => route('learn'),
            default => route('account'),
        };
    }

    /** Saves changed details. A new email address must be confirmed again. */
    public function updateDetails(array $details): void
    {
        $this->fill($details);
        $emailChanged = $this->isDirty('email');
        if ($emailChanged) {
            $this->email_verified_at = null;
        }
        $this->save();

        if ($emailChanged) {
            $this->sendEmailVerificationNotification();
        }
    }

    /** A deactivated account keeps its records, and is signed out at its next click. */
    public function setActive(bool $active): void
    {
        $this->forceFill(['deactivated_at' => $active ? null : now()])->save();
    }

    /** For someone who has lost their phone and their recovery codes: the password alone is enough again. */
    public function resetTwoStep(): void
    {
        $this->forceFill(['two_factor_secret' => null, 'two_factor_recovery_codes' => null, 'two_factor_confirmed_at' => null])->save();
    }

    public function preferredLocale(): string
    {
        return $this->locale;
    }

    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new VerifyEmail);
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetPassword($token));
    }
}
