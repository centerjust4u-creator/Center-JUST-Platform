<?php

namespace Tests\Feature;

use App\Enums\Permission;
use App\Enums\Role;
use App\Filament\Resources\Staff\Pages\ListStaff;
use App\Filament\Resources\Students\Pages\EditStudent;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Livewire\Livewire;
use PragmaRX\Google2FA\Google2FA;
use Spatie\Permission\Models\Role as RoleModel;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    /** Turns two-step sign-in on through the page, as a person does, and gives back the secret of the phone. */
    private function turnOnTwoStep(User $user): string
    {
        $this->actingAs($user)->withSession(['auth.password_confirmed_at' => time()]);
        $this->post('/user/two-factor-authentication');
        $secret = decrypt($user->refresh()->two_factor_secret);
        $this->get('/account/two-step')->assertOk()->assertSee('<svg', false)->assertSee(substr($secret, 0, 4));
        $this->post('/user/confirmed-two-factor-authentication', ['code' => '000000'])->assertSessionHasErrorsIn('confirmTwoFactorAuthentication', 'code');
        $this->assertFalse($user->refresh()->hasEnabledTwoFactorAuthentication());
        $this->post('/user/confirmed-two-factor-authentication', ['code' => $this->code($secret)])->assertSessionHasNoErrors();
        $this->assertTrue($user->refresh()->hasEnabledTwoFactorAuthentication());

        return $secret;
    }

    private function code(string $secret): string
    {
        return app(Google2FA::class)->getCurrentOtp($secret);
    }

    private function signIn(User $user)
    {
        return $this->post('/login', ['email' => $user->email, 'password' => 'correct-password']);
    }

    public function test_staff_sign_in_with_a_password_and_a_code(): void
    {
        $owner = $this->staff(Role::SuperAdministrator);
        $secret = $this->turnOnTwoStep($owner);
        $this->get('/account/two-step')->assertSee($owner->recoveryCodes()[0]);
        $this->post('/logout');

        $this->signIn($owner)->assertRedirect('/two-factor-challenge');
        $this->assertGuest();
        $this->get('/two-factor-challenge')->assertOk();
        $this->post('/two-factor-challenge', ['code' => '000000'])->assertRedirect('/two-factor-challenge');
        $this->assertGuest();
        $this->get('/admin')->assertRedirect('/login');

        // The same code is refused a second time, and the test does not wait for the next one.
        cache()->flush();
        $this->signIn($owner);
        $this->post('/two-factor-challenge', ['code' => $this->code($secret)])->assertRedirect('/admin');
        $this->assertAuthenticatedAs($owner);
    }

    public function test_a_recovery_code_works_once(): void
    {
        $owner = $this->staff(Role::SuperAdministrator);
        $this->turnOnTwoStep($owner);
        $code = $owner->recoveryCodes()[0];
        $this->post('/logout');
        $this->signIn($owner);
        $this->post('/two-factor-challenge', ['recovery_code' => $code])->assertRedirect('/admin');
        $this->post('/logout');
        $this->signIn($owner);
        $this->post('/two-factor-challenge', ['recovery_code' => $code]);
        $this->assertGuest();
    }

    public function test_codes_cannot_be_guessed(): void
    {
        $owner = $this->staff(Role::SuperAdministrator);
        $secret = $this->turnOnTwoStep($owner);
        $this->post('/logout');
        $this->signIn($owner);
        for ($i = 0; $i < 5; $i++) {
            $this->post('/two-factor-challenge', ['code' => '000000']);
        }
        $this->post('/two-factor-challenge', ['code' => $this->code($secret)])->assertTooManyRequests();
        $this->assertGuest();
    }

    public function test_the_two_step_page_asks_for_the_password_and_is_for_staff(): void
    {
        $owner = $this->staff(Role::SuperAdministrator);
        $this->actingAs($owner)->get('/account')->assertSee('Two-step sign-in');
        $this->get('/account/two-step')->assertRedirect('/user/confirm-password');
        $this->post('/user/two-factor-authentication')->assertRedirect('/user/confirm-password');
        $this->assertNull($owner->refresh()->two_factor_secret);
        $this->post('/user/confirm-password', ['password' => 'correct-password']);
        $this->get('/account/two-step?lang=ar')->assertOk()->assertSee('الدخول بخطوتين');

        $this->actingAs($this->student())->withSession(['auth.password_confirmed_at' => time()])->get('/account/two-step')->assertNotFound();
    }

    public function test_the_owner_helps_a_colleague_who_lost_the_phone(): void
    {
        $colleague = $this->staff(Role::SupportStaff);
        $this->turnOnTwoStep($colleague);
        $this->actingAs($this->staff(Role::SuperAdministrator));
        Livewire::test(ListStaff::class)->callTableAction('resetTwoStep', $colleague);
        $this->assertFalse($colleague->refresh()->hasEnabledTwoFactorAuthentication());
        // The record says that it changed, never the secret itself.
        $entry = AuditLog::where('subject_id', $colleague->id)->latest('id')->first();
        $this->assertSame('changed', $entry->changes['two_factor_secret']);

        $owner = $this->staff(Role::SuperAdministrator);
        $this->turnOnTwoStep($owner);
        $this->assertSame(0, Artisan::call('admin:reset-two-step', ['email' => $owner->email]));
        $this->assertNull($owner->refresh()->two_factor_secret);
    }

    public function test_a_new_password_signs_out_other_devices(): void
    {
        $user = $this->student();
        $this->signIn($user);
        $this->get('/learn')->assertOk();
        // Changed on another device.
        $user->update(['password' => 'another-password']);
        $this->app['auth']->forgetGuards();
        $this->get('/learn')->assertRedirect('/login');
    }

    public function test_the_device_that_changes_the_password_stays_signed_in(): void
    {
        $user = $this->student();
        $this->signIn($user);
        $this->get('/learn')->assertOk();
        $this->put('/user/password', ['current_password' => 'correct-password', 'password' => 'another-password', 'password_confirmation' => 'another-password']);
        $this->app['auth']->forgetGuards();
        $this->get('/learn')->assertOk();
    }

    public function test_changing_the_email_address_needs_the_password(): void
    {
        $user = $this->student();
        $details = ['name' => $user->name, 'phone' => '01012345678', 'academic_year_id' => $user->student->academic_year_id, 'email' => 'thief@example.com'];
        $this->actingAs($user)->put('/user/profile-information', $details)->assertSessionHasErrorsIn('profile', 'current_password');
        $this->put('/user/profile-information', [...$details, 'current_password' => 'wrong'])->assertSessionHasErrorsIn('profile', 'current_password');
        $this->assertNotSame('thief@example.com', $user->refresh()->email);
        $this->put('/user/profile-information', [...$details, 'current_password' => 'correct-password'])->assertSessionHasNoErrors();
        $this->assertSame('thief@example.com', $user->refresh()->email);
    }

    public function test_whoever_manages_students_cannot_take_over_the_account_of_a_colleague_who_also_studies(): void
    {
        RoleModel::findByName(Role::SupportStaff->value)->givePermissionTo(Permission::ManageStudents);
        $support = $this->staff(Role::SupportStaff);
        $student = $this->student()->student;
        $colleague = tap($this->student())->assignRole(Role::SuperAdministrator)->refresh()->student;
        $this->actingAs($support);
        Livewire::test(EditStudent::class, ['record' => $student->id])->assertOk();
        Livewire::test(EditStudent::class, ['record' => $colleague->id])->assertForbidden();
        $this->assertTrue($support->can('update', $student));
        $this->assertFalse($support->can('update', $colleague));
    }

    public function test_a_whole_class_behind_one_address_can_sign_in_together(): void
    {
        foreach (range(1, 40) as $i) {
            $this->post('/login', ['email' => "nobody{$i}@example.com", 'password' => 'wrong'])->assertRedirect();
        }
        foreach (range(1, 5) as $i) {
            $this->post('/login', ['email' => 'one@example.com', 'password' => 'wrong'])->assertRedirect();
        }
        $this->post('/login', ['email' => 'one@example.com', 'password' => 'wrong'])->assertStatus(429);
    }
}
