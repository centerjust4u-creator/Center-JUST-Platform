<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\AcademicYear;
use App\Models\AuditLog;
use App\Models\Course;
use App\Models\User;
use App\Notifications\ResetPassword;
use App\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AccountTest extends TestCase
{
    public function test_people_see_their_name_on_every_page_once_they_have_signed_in(): void
    {
        $this->get('/')->assertOk()->assertDontSee('my-name');

        $this->actingAs($this->student(['name' => 'Mona Adel']));
        foreach (['/', '/courses', '/account', '/learn', '/learn/courses'] as $page) {
            $this->get($page)->assertOk()->assertSeeInOrder(['class="my-name login"', '<bdi>Mona Adel</bdi>', '<main'], false);
        }

        $admin = $this->staff(Role::SuperAdministrator);
        $this->actingAs($admin)->get('/admin')->assertOk()->assertSee('cj-in-bar', false)->assertSee('<bdi>'.e($admin->name).'</bdi>', false);
        $teacher = $this->instructor(Course::first());
        $this->actingAs($teacher)->get('/teach')->assertOk()->assertSee('cj-in-bar', false)->assertSee('<bdi>'.e($teacher->name).'</bdi>', false);
    }

    private function form(array $changes = []): array
    {
        return [
            'name' => 'Test Student',
            'email' => 'student@example.com',
            'phone' => '01012345678',
            'academic_year_id' => AcademicYear::firstWhere('slug', 'first-year')->id,
            'password' => 'a-long-password',
            'password_confirmation' => 'a-long-password',
            ...$changes,
        ];
    }

    public function test_a_student_registers_confirms_the_email_and_reaches_the_account(): void
    {
        Notification::fake();
        $this->get('/register?course=ai-law&lang=ar');
        $secondYear = AcademicYear::firstWhere('slug', 'second-year')->id;
        $this->post('/register', $this->form(['phone' => '٠١٠١٢٣٤٥٦٧٨', 'academic_year_id' => $secondYear]))->assertRedirect('/account');

        $user = User::firstWhere('email', 'student@example.com');
        $this->assertTrue($user->hasExactRoles([Role::Student]));
        $this->assertSame('01012345678', $user->phone);
        $this->assertSame('ar', $user->locale);
        $this->assertTrue(Hash::check('a-long-password', $user->password));
        $this->get('/account')->assertRedirect('/email/verify');
        $this->get('/email/verify')->assertOk();

        Notification::assertSentTo($user, VerifyEmail::class, function (VerifyEmail $mail) use ($user) {
            $this->get($mail->toMail($user)->actionUrl)->assertRedirect('/account');

            return true;
        });
        $this->assertTrue($user->refresh()->hasVerifiedEmail());
        $courseId = Course::firstWhere('slug', 'ai-law')->id;
        $this->get('/account')->assertOk()->assertSee('مرحباً، Test Student')->assertSee('value="'.$courseId.'" selected', false);
    }

    public function test_registration_cannot_grant_a_staff_role_or_skip_confirmation(): void
    {
        $this->post('/register', $this->form(['role' => 'super-administrator', 'roles' => ['super-administrator'], 'email_verified_at' => now()]));
        $user = User::firstWhere('email', 'student@example.com');
        $this->assertTrue($user->hasExactRoles([Role::Student]));
        $this->assertNull($user->email_verified_at);
    }

    public function test_the_same_email_cannot_register_twice_even_in_capitals(): void
    {
        $this->student(['email' => 'student@example.com']);
        $this->post('/register', $this->form(['email' => 'STUDENT@example.com']))->assertSessionHasErrors('email');
        $this->assertSame(1, User::count());
    }

    public function test_registration_explains_wrong_details(): void
    {
        $this->post('/register', $this->form(['phone' => 'abc', 'academic_year_id' => 'x', 'password' => 'short', 'password_confirmation' => 'short']))
            ->assertSessionHasErrors(['phone', 'academic_year_id', 'password']);
        $this->assertSame(0, User::count());

        $this->post('/register', $this->form(['email' => 'student@gmailcom']))->assertSessionHasErrors('email');

        $this->post('/register?lang=ar', $this->form(['email' => '']));
        $this->get('/register')->assertSee('من فضلك أكمل خانة البريد الإلكتروني.');
    }

    public function test_login_and_logout(): void
    {
        $user = $this->student();
        $this->post('/login', ['email' => $user->email, 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->post('/login', ['email' => strtoupper($user->email), 'password' => 'correct-password'])->assertRedirect('/learn');
        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas(AuditLog::class, ['action' => 'signed-in', 'user_id' => $user->id]);
        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_repeated_wrong_passwords_are_blocked(): void
    {
        $user = $this->student();
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $user->email, 'password' => 'wrong']);
        }
        $this->post('/login', ['email' => $user->email, 'password' => 'correct-password']);
        $this->assertGuest();
    }

    public function test_a_deactivated_account_is_signed_out_and_cannot_return(): void
    {
        $user = $this->student();
        $this->actingAs($user)->get('/account')->assertOk();
        $user->forceFill(['deactivated_at' => now()])->save();
        $this->get('/account')->assertRedirect('/login');
        $this->assertGuest();
        $this->post('/login', ['email' => $user->email, 'password' => 'correct-password']);
        $this->get('/account')->assertRedirect('/login');
    }

    public function test_every_password_box_has_an_eye(): void
    {
        $eyes = fn (string $page) => substr_count($this->get($page)->assertOk()->getContent(), 'class="reveal"');
        $this->assertSame(1, $eyes('/login'));
        $this->assertSame(2, $eyes('/register'));
        $this->assertSame(2, $eyes('/reset-password/some-token'));
        $this->get('/login?lang=ar')->assertSee('إظهار كلمة المرور');
        $this->actingAs($this->student());
        $this->assertSame(4, $eyes('/account'));
        $this->assertSame(1, $eyes('/user/confirm-password'));
    }

    public function test_a_forgotten_password_can_be_replaced(): void
    {
        Notification::fake();
        $user = $this->student();
        $this->post('/forgot-password', ['email' => $user->email])->assertSessionHas('status');
        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $mail) use ($user) {
            $this->get('/reset-password/'.$mail->token.'?email='.$user->email)->assertOk()->assertSee($user->email);
            $this->post('/reset-password', [
                'token' => $mail->token, 'email' => $user->email,
                'password' => 'another-password', 'password_confirmation' => 'another-password',
            ])->assertRedirect('/login');

            return true;
        });
        $this->assertTrue(Hash::check('another-password', $user->refresh()->password));
    }

    public function test_changing_details_and_password(): void
    {
        Notification::fake();
        $user = $this->student();
        $year = $user->student->academicYear;
        // Only the center changes the year, so one that is sent anyway is ignored.
        $details = ['name' => 'New Name', 'email' => $user->email, 'phone' => '+20 100 000 0001', 'academic_year_id' => AcademicYear::firstWhere('slug', 'third-year')->id];
        $this->actingAs($user)->get('/account')->assertSee('Academic year: <strong>Second Year</strong>', false)->assertDontSee('name="academic_year_id"', false);
        $this->actingAs($user)->put('/user/profile-information', $details)->assertSessionHasNoErrors();
        $this->assertSame('New Name', $user->refresh()->name);
        $this->assertTrue($user->student->academicYear->is($year));
        $this->assertTrue($user->hasVerifiedEmail());

        $this->put('/user/profile-information', [...$details, 'email' => 'new@example.com', 'current_password' => 'correct-password']);
        $this->assertFalse($user->refresh()->hasVerifiedEmail());
        Notification::assertSentTo($user, VerifyEmail::class);

        $new = ['password' => 'another-password', 'password_confirmation' => 'another-password'];
        $this->put('/user/password', ['current_password' => 'wrong', ...$new])->assertSessionHasErrorsIn('password', 'current_password');
        $this->put('/user/password', ['current_password' => 'correct-password', ...$new])->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('another-password', $user->refresh()->password));
    }

    public function test_the_language_choice_is_saved_in_the_account(): void
    {
        $user = $this->student();
        $this->actingAs($user)->get('/?lang=ar');
        $this->assertSame('ar', $user->refresh()->locale);
        $this->get('/account')->assertSee('dir="rtl"', false);
    }

    public function test_emails_are_branded_and_written_in_the_persons_language(): void
    {
        config(['mail.default' => 'array']);
        $this->student(['locale' => 'ar'])->sendPasswordResetNotification('token');
        $mail = app('mailer')->getSymfonyTransport()->messages()->last()->getOriginalMessage();
        $this->assertSame('إعادة تعيين كلمة المرور', $mail->getSubject());
        $this->assertStringContainsString('dir="rtl"', $mail->getHtmlBody());
        $this->assertStringContainsString('CENTER JUST', $mail->getHtmlBody());
        $this->assertStringContainsString('#071b36', $mail->getHtmlBody());
        $this->assertStringNotContainsString('If you', $mail->getHtmlBody());
    }

    public function test_the_owner_account_is_created_from_the_command(): void
    {
        $this->artisan('admin:create')
            ->expectsQuestion('Full name', 'Owner')
            ->expectsQuestion('Email address', 'Owner@example.com')
            ->expectsQuestion('Password (at least 10 characters, nothing appears while you type)', 'a-long-password')
            ->expectsQuestion('The same password again', 'a-long-password')
            ->assertSuccessful();
        $owner = User::firstWhere('email', 'owner@example.com');
        $this->assertTrue($owner->hasRole(Role::SuperAdministrator));
        $this->actingAs($owner)->get('/account')->assertOk()->assertSee('Super Administrator');
    }
}
