<?php

namespace Tests\Feature;

use App\Enums\AccessState;
use App\Enums\PaymentStatus;
use App\Enums\RejectionReason;
use App\Enums\Role;
use App\Filament\Pages\PaymentInstructions;
use App\Filament\Resources\Payments\Pages\ListPayments;
use App\Filament\Resources\Payments\Pages\ViewPayment;
use App\Filament\Resources\Payments\PaymentResource;
use App\Filament\Resources\Students\RelationManagers\PaymentsRelationManager;
use App\Models\AuditLog;
use App\Models\Enrollment;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\Subscription;
use App\Models\User;
use App\Notifications\PaymentDecided;
use App\Notifications\PaymentReceived;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Once;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use LogicException;
use Tests\TestCase;

/** From choosing a course to the last day of access. */
class PaymentTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('uploads');
        Notification::fake();
        $this->course()->update(['price_egp' => 1500, 'access_days' => 90]);
        $this->instructions();
    }

    private function instructions(array $values = ['instapay_name' => 'Test Account', 'instapay_address' => 'test@instapay']): void
    {
        foreach ($values as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['value' => $value]);
        }
        Once::flush();
    }

    private function form(array $changes = []): array
    {
        return ['price' => '1500.00', 'reference' => '1234 5678 9012', 'receipt' => UploadedFile::fake()->image('receipt.png'), ...$changes];
    }

    private function sent(?User $student = null, string $reference = '123456789012'): Payment
    {
        return Payment::submit(($student ?? $this->student())->student, $this->course(), ['reference' => $reference], UploadedFile::fake()->image('receipt.png'));
    }

    public function test_a_student_pays_and_the_course_opens_only_after_approval(): void
    {
        $student = $this->student();
        $request = $student->inquiries()->create(['topic' => 'place-request', 'course_id' => $this->course()->id, 'name' => 'A', 'email' => 'a@example.com', 'locale' => 'en']);
        $this->actingAs($student);
        $this->get('/learn/join/ai-law')->assertOk()->assertSee('1,500 EGP')->assertSee('Test Account')->assertSee('test@instapay')->assertSee('90 days');
        $this->post('/learn/join/ai-law', $this->form(['reference' => ' ١٢٣٤-5678 9012 ', 'study_mode' => 'online', 'message' => 'Hello']))
            ->assertRedirect('/learn/payments')->assertSessionHasNoErrors();

        $payment = Payment::sole();
        $this->assertSame(PaymentStatus::Pending, $payment->status);
        $this->assertSame(['123456789012', '1500.00', 'EGP'], [$payment->reference, $payment->price_egp, $payment->currency]);
        Storage::disk('uploads')->assertExists($payment->proof->path);
        Notification::assertSentOnDemand(PaymentReceived::class);
        $this->assertFalse($student->student->canStudy($this->course()));
        $this->assertSame(0, Enrollment::count());
        $this->get('/learn/payments')->assertSee('Your payment has reached us')->assertSee('Being checked');
        $this->get('/learn/courses/ai-law')->assertForbidden();
        $this->get('/learn')->assertSee('Being checked');

        $staff = $this->staff(Role::FinancialStaff);
        $this->flushSession()->actingAs($staff);
        Livewire::test(ViewPayment::class, ['record' => $payment->id])
            ->mountAction('approve')
            ->assertActionDataSet(['received' => '1500.00', 'ends_on' => Subscription::today()->addDays(89)->toDateString()])
            ->callMountedAction()->assertHasNoActionErrors();
        $payment->refresh();
        $this->assertSame([PaymentStatus::Approved, '1500.00', '123456789012'], [$payment->status, $payment->received_egp, $payment->approved_reference]);
        $this->assertSame($staff->id, $payment->decision()->decided_by);
        $this->assertSame($staff->id, $payment->subscription->given_by);
        $this->assertNotNull($request->refresh()->handled_at);
        Notification::assertSentToTimes($student, PaymentDecided::class, 1);

        $this->flushSession()->actingAs($student)->get('/learn/courses/ai-law')->assertOk();
        $this->travelTo(Subscription::today()->addDays(89)->addHours(12));
        $this->get('/learn/courses/ai-law')->assertOk();
        $this->travel(1)->days();
        $this->get('/learn/courses/ai-law')->assertForbidden();
        $this->get('/learn/courses')->assertSee('Pay to open it again');
    }

    public function test_the_pages_open_in_both_languages(): void
    {
        $payment = $this->sent($student = $this->student());
        $payment->reject($this->staff(Role::FinancialStaff), RejectionReason::UnclearReceipt, 'Send a new picture');
        $this->actingAs($student);
        foreach (['/learn/payments', '/learn/join/ai-law', '/learn', '/learn/courses', '/account'] as $page) {
            $this->get("$page?lang=en")->assertOk()->assertSee('dir="ltr"', false);
            $this->get("$page?lang=ar")->assertOk()->assertSee('dir="rtl"', false);
        }
        $this->get('/learn/payments?lang=ar')->assertSee('الإيصال غير واضح.')->assertSee('Send a new picture')->assertSee('أرسلها مرة أخرى');
        $this->flushSession()->actingAs($this->staff(Role::SuperAdministrator));
        foreach ([PaymentResource::getUrl(), PaymentResource::getUrl('view', ['record' => $payment]), PaymentInstructions::getUrl()] as $page) {
            $this->get("$page?lang=en")->assertOk()->assertSee('dir="ltr"', false);
            $this->get("$page?lang=ar")->assertOk()->assertSee('المدفوعات');
        }
    }

    public function test_incomplete_or_wrong_forms_are_refused_and_leave_no_files(): void
    {
        $this->actingAs($this->student());
        $send = fn (array $changes) => $this->post('/learn/join/ai-law', $this->form($changes));
        $send(['reference' => '12-3'])->assertSessionHasErrors('reference');
        $send(['receipt' => null])->assertSessionHasErrors('receipt');
        file_put_contents($file = tempnam(sys_get_temp_dir(), 'test'), '<script>alert(1)</script>');
        $send(['receipt' => new UploadedFile($file, 'receipt.png', 'image/png', test: true)])->assertSessionHasErrors('receipt');
        $send(['receipt' => UploadedFile::fake()->create('receipt.pdf', 11 * 1024, 'application/pdf')])->assertSessionHasErrors('receipt');
        $send(['study_mode' => 'x'])->assertSessionHasErrors('study_mode');
        $send(['price' => '1'])->assertSessionHasErrors('price');
        $this->assertSame(0, Payment::count());
        $this->assertSame([], Storage::disk('uploads')->allFiles());

        $send([])->assertSessionHasNoErrors();
        $send(['reference' => '999999999'])->assertSessionHasErrors('reference');
        $this->assertSame(1, Payment::count());
        $this->assertCount(1, Storage::disk('uploads')->allFiles());
    }

    public function test_only_courses_that_can_be_paid_for_take_payments(): void
    {
        $this->post('/learn/join/ai-law', $this->form())->assertRedirect('/login');
        $this->actingAs($this->student(['email_verified_at' => null]))->post('/learn/join/ai-law', $this->form())->assertRedirect('/email/verify');
        $this->flushSession()->actingAs($this->staff(Role::SupportStaff))->post('/learn/join/ai-law', $this->form())->assertForbidden();

        $this->flushSession()->actingAs($this->student());
        $refused = function (string $goesTo) {
            $this->get('/learn/join/ai-law')->assertRedirect($goesTo);
            $this->post('/learn/join/ai-law', $this->form())->assertRedirect('/learn/join/ai-law');
        };
        $this->instructions(['instapay_name' => null]);
        $refused('/account?course=ai-law#place');
        $this->instructions();
        $this->course()->update(['price_egp' => null]);
        $refused('/account?course=ai-law#place');
        $this->get('/account?course=ai-law')->assertOk()->assertSee('Ask for a place in a course');
        $this->course()->update(['price_egp' => 1500, 'is_enrollment_open' => false]);
        $refused('/courses/ai-law');
        $this->course()->update(['is_enrollment_open' => true, 'starts_on' => now()->subDays(60), 'ends_on' => now()->subDays(3)]);
        $refused('/account?course=ai-law#place');
        $this->course()->update(['status' => 'draft']);
        $this->get('/learn/join/ai-law')->assertNotFound();
        $this->post('/learn/join/ai-law', $this->form())->assertNotFound();
        $this->assertSame(0, Payment::count());
    }

    public function test_a_transaction_number_is_approved_only_once(): void
    {
        $staff = $this->staff(Role::FinancialStaff);
        $first = $this->sent();
        $second = $this->sent();
        $this->actingAs($staff);
        Livewire::test(ViewPayment::class, ['record' => $second->id])->assertSee('Another student');
        $first->approve($staff, '1500', null);
        Livewire::test(ViewPayment::class, ['record' => $second->id])->callAction('approve', ['received' => '1500'])->assertNotified();
        $this->assertSame(PaymentStatus::Pending, $second->refresh()->status);
        $this->assertFalse($second->student->canStudy($this->course()));
        $this->assertCount(0, $second->decisions);

        // The rule also holds inside the database, whatever the code does.
        try {
            $second->forceFill(['approved_reference' => '123456789012'])->save();
            $this->fail('The database accepted the same number twice.');
        } catch (UniqueConstraintViolationException) {
        }
    }

    public function test_an_approved_number_cannot_be_sent_again(): void
    {
        $this->sent()->approve($this->staff(Role::FinancialStaff), '1500', null);
        $this->actingAs($this->student())->post('/learn/join/ai-law', $this->form(['reference' => '1234-5678-9012']))->assertSessionHasErrors('reference');
        $this->assertSame(1, Payment::count());
    }

    public function test_a_payment_is_decided_only_once(): void
    {
        $payment = $this->sent();
        $same = Payment::find($payment->id);
        $staff = $this->staff(Role::FinancialStaff);
        $payment->approve($staff, '1500', null);
        try {
            $same->reject($staff, RejectionReason::NotReceived);
            $this->fail('Decided twice.');
        } catch (ValidationException) {
        }
        $this->assertCount(1, $payment->student->enrollments()->sole()->subscriptions);
        $this->expectException(LogicException::class);
        $payment->decision()->delete();
    }

    public function test_a_refused_payment_is_explained_and_can_be_sent_again(): void
    {
        $student = $this->student(['locale' => 'ar']);
        $payment = $this->sent($student);
        $this->actingAs($this->staff(Role::FinancialStaff));
        Livewire::test(ViewPayment::class, ['record' => $payment->id])->callAction('reject', ['reason' => 'other', 'note' => ''])->assertHasActionErrors(['note']);
        Livewire::test(ViewPayment::class, ['record' => $payment->id])->callAction('reject', ['reason' => 'wrong-amount', 'note' => 'Only 1000 arrived'])->assertHasNoActionErrors();
        $this->assertSame(PaymentStatus::Rejected, $payment->refresh()->status);
        Notification::assertSentTo($student, PaymentDecided::class, function (PaymentDecided $mail) use ($student) {
            app()->setLocale('ar');
            $text = (string) $mail->toMail($student)->render();
            app()->setLocale('en');

            return str_contains($text, 'المبلغ لا يساوي سعر الكورس') && str_contains($text, 'Only 1000 arrived');
        });
        $this->assertFalse($student->student->canStudy($this->course()));
        $this->flushSession()->actingAs($student)->post('/learn/join/ai-law', $this->form())->assertSessionHasNoErrors();
        $this->assertSame(2, Payment::count());
    }

    public function test_a_renewal_follows_the_present_period(): void
    {
        $staff = $this->staff(Role::FinancialStaff);
        $today = Subscription::today();
        $student = $this->enrolled(until: $today->addDays(9));
        $this->actingAs($student)->get('/learn/join/ai-law')->assertOk()->assertSee('The new days follow after it.');
        $this->get('/learn/courses')->assertSee('Get more time');
        $payment = $this->sent($student);
        $last = $payment->suggestedLastDay();
        $this->assertSame($today->addDays(99)->toDateString(), $last->toDateString());
        $payment->approve($staff, '1500', $last);
        $enrollment = $student->student->enrollments()->sole()->load('subscriptions');
        $this->assertCount(2, $enrollment->subscriptions);
        $this->assertSame($today->addDays(10)->toDateString(), $payment->refresh()->subscription->starts_on->toDateString());
        $this->assertSame($last->toDateString(), $enrollment->lastDay()->toDateString());
    }

    public function test_paying_early_does_not_cost_days(): void
    {
        $this->course()->update(['starts_on' => Subscription::today()->addDays(30)]);
        $payment = $this->sent();
        $this->assertSame(Subscription::today()->addDays(119)->toDateString(), $payment->suggestedLastDay()->toDateString());
        $this->course()->update(['access_days' => null, 'ends_on' => Subscription::today()->addDays(200)]);
        $this->assertSame(Subscription::today()->addDays(200)->toDateString(), $payment->fresh()->suggestedLastDay()->toDateString());
    }

    public function test_an_open_course_without_end_takes_no_payment_but_an_earlier_one_can_still_be_approved(): void
    {
        $student = $this->student();
        $payment = $this->sent($student);
        $staff = $this->staff(Role::SuperAdministrator);
        Enrollment::give($student->student, $this->course(), Subscription::today(), null, $staff);
        $this->actingAs($staff);
        Livewire::test(ViewPayment::class, ['record' => $payment->id])->callAction('approve', ['received' => '1400.50'])->assertHasNoActionErrors();
        $this->assertSame(['1400.50', null], [$payment->refresh()->received_egp, $payment->subscription_id]);
        $this->assertCount(1, $student->student->enrollments()->sole()->subscriptions);
        $this->flushSession()->actingAs($student)->get('/learn/join/ai-law')->assertSee('You already have this course');
        $this->post('/learn/join/ai-law', $this->form(['reference' => '555555555']))->assertRedirect('/learn/join/ai-law');
        $this->assertSame(1, Payment::count());
    }

    public function test_an_approval_is_taken_back(): void
    {
        $staff = $this->staff(Role::FinancialStaff);
        $payment = $this->sent($student = $this->student());
        $payment->approve($staff, '1500', Subscription::today()->addDays(30));
        $this->actingAs($staff);
        $this->get('/admin')->assertSee('1,500 EGP');
        Livewire::test(ViewPayment::class, ['record' => $payment->id])->assertActionHidden('approve')->assertActionHidden('reject')
            ->callAction('reverse', ['note' => 'The transfer was returned'])->assertHasNoActionErrors();
        $this->assertSame([PaymentStatus::Reversed, null], [$payment->refresh()->status, $payment->approved_reference]);
        $this->assertCount(2, $payment->decisions);
        $this->assertSame(AccessState::Stopped, $student->student->enrollments()->sole()->load('subscriptions')->state());
        $this->assertFalse($student->student->canStudy($this->course()));
        $this->get('/admin')->assertDontSee('1,500 EGP');
        $this->assertTrue(AuditLog::where(['subject_type' => 'Payment', 'subject_id' => $payment->id, 'action' => 'updated'])->count() === 2);
    }

    public function test_receipts_are_private(): void
    {
        $payment = $this->sent($student = $this->student());
        $url = "/payments/$payment->id/receipt";
        $this->get($url)->assertRedirect('/login');
        foreach ([$student, $this->staff(Role::FinancialStaff), $this->staff(Role::SuperAdministrator)] as $user) {
            $this->flushSession()->actingAs($user)->get($url)->assertOk()->assertHeader('Content-Type', 'image/png')->assertHeader('X-Content-Type-Options', 'nosniff');
        }
        foreach ([$this->student(), $this->staff(Role::SupportStaff), $this->staff(Role::AcademicAdministrator), $this->instructor($this->course())] as $user) {
            $this->flushSession()->actingAs($user)->get($url)->assertForbidden();
        }
    }

    public function test_only_financial_staff_decide_and_only_the_owner_changes_the_account(): void
    {
        $payment = $this->sent();
        $pages = [PaymentResource::getUrl(), PaymentResource::getUrl('view', ['record' => $payment])];
        $this->actingAs($this->staff(Role::FinancialStaff))->get('/admin')->assertOk()->assertSee('Payments to check');
        foreach ($pages as $page) {
            $this->get($page)->assertOk();
        }
        $this->get(PaymentInstructions::getUrl())->assertForbidden();
        $this->get('/admin/students')->assertForbidden();
        foreach ([Role::AcademicAdministrator, Role::SupportStaff, Role::Instructor] as $role) {
            $this->flushSession()->actingAs($this->staff($role));
            foreach ([...$pages, PaymentInstructions::getUrl()] as $page) {
                $this->assertContains($this->get($page)->status(), [403, 404], $role->value);
            }
        }

        // Seeing payments does not allow deciding about them.
        $viewer = $this->staff(Role::SupportStaff);
        $viewer->givePermissionTo('view-financial-reports');
        $this->flushSession()->actingAs($viewer->fresh());
        Livewire::test(ViewPayment::class, ['record' => $payment->id])->assertOk()->assertActionHidden('approve')->assertActionHidden('reject');
        $this->assertTrue(PaymentsRelationManager::canViewForRecord($payment->student, ''));
        $this->actingAs($this->staff(Role::SupportStaff));
        $this->assertFalse(PaymentsRelationManager::canViewForRecord($payment->student, ''));
    }

    public function test_the_owner_writes_the_payment_instructions(): void
    {
        Setting::whereIn('key', ['instapay_name', 'instapay_address'])->delete();
        Once::flush();
        $this->actingAs($this->staff(Role::SuperAdministrator));
        $page = Livewire::test(PaymentInstructions::class)->assertSee('Students cannot pay on the website yet');
        $page->fillForm(['instapay_address' => 'center'])->call('save')->assertHasFormErrors(['instapay_name', 'instapay_address']);
        $page->fillForm(['instapay_link' => 'http://example.com'])->call('save')->assertHasFormErrors(['instapay_link']);
        $page->fillForm(['instapay_name' => 'New Account', 'instapay_address' => 'new@instapay', 'instapay_phone' => '٠١٠١٢٣٤٥٦٧٨', 'instapay_link' => 'https://ipn.eg/S/new', 'payment_note_en' => 'We check every evening.'])
            ->call('save')->assertHasNoFormErrors()->assertSee('Students can pay for every course');
        $this->flushSession()->actingAs($this->student())->get('/learn/join/ai-law')
            ->assertSee('New Account')->assertSee('new@instapay')->assertSee('01012345678')->assertSee('https://ipn.eg/S/new', false)->assertSee('We check every evening.');
    }

    public function test_the_list_finds_payments_by_name_and_number(): void
    {
        $a = $this->sent($this->student(['name' => 'Mona Test', 'email' => 'mona@example.com']), '111111111');
        $b = $this->sent($this->student(['name' => 'Omar Test', 'email' => 'omar@example.com']), '222222222');
        $this->actingAs($this->staff(Role::FinancialStaff));
        Livewire::test(ListPayments::class)->assertCanSeeTableRecords([$a, $b])
            ->searchTable('mona')->assertCanSeeTableRecords([$a])->assertCanNotSeeTableRecords([$b])
            ->searchTable('2222 2222')->assertCanSeeTableRecords([$b])->assertCanNotSeeTableRecords([$a])
            ->searchTable('')->set('activeTab', 'approved')->assertCanNotSeeTableRecords([$a, $b]);
    }

    public function test_the_chosen_course_is_kept_through_registration_and_sign_in(): void
    {
        $this->get('/courses/ai-law')->assertSee('/register?course=ai-law', false);
        $this->get('/register?course=ai-law')->assertOk();
        $student = $this->student();
        $this->post('/login', ['email' => $student->email, 'password' => 'correct-password'])->assertRedirect('/account');
        $this->get('/account')->assertRedirect('/learn/join/ai-law');
        $this->get('/account')->assertOk();
        $this->get('/courses/ai-law')->assertSee('/learn/join/ai-law', false);
    }

    public function test_prices_show_piastres_only_when_there_are_some(): void
    {
        $this->course()->update(['price_egp' => 1500.5]);
        $this->get('/courses/ai-law')->assertSee('1,500.50 EGP');
        $this->course()->update(['price_egp' => 1500]);
        $this->get('/courses/ai-law')->assertSee('1,500 EGP');
    }

    public function test_the_center_is_told_without_links_from_the_student(): void
    {
        $payment = $this->sent($this->student(['name' => '[x](http://bad.example)']));
        $html = (string) (new PaymentReceived($payment))->toMail($payment)->render();
        $this->assertStringNotContainsString('href="http://bad.example"', $html);
        $this->assertStringContainsString("/admin/payments/$payment->id", $html);
    }
}
