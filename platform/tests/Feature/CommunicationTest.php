<?php

namespace Tests\Feature;

use App\Enums\Audience;
use App\Enums\NoticeKind;
use App\Enums\QuestionType;
use App\Enums\RejectionReason;
use App\Enums\Role;
use App\Filament\Resources\Announcements\AnnouncementResource;
use App\Filament\Resources\Announcements\Pages\CreateAnnouncement;
use App\Filament\Resources\Announcements\Pages\EditAnnouncement;
use App\Filament\Resources\Announcements\Pages\ListAnnouncements;
use App\Filament\Resources\Enrollments\Pages\ViewEnrollment;
use App\Filament\Resources\Inquiries\InquiryResource;
use App\Filament\Resources\Inquiries\Pages\ListInquiries;
use App\Filament\Resources\Inquiries\Pages\ViewInquiry;
use App\Filament\Resources\Students\Pages\ViewStudent;
use App\Models\AcademicYear;
use App\Models\Announcement;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\ExamAttempt;
use App\Models\Inquiry;
use App\Models\Notice;
use App\Models\Payment;
use App\Models\Subject;
use App\Models\Subscription;
use App\Models\User;
use App\Notifications\InquiryReceived;
use App\Notifications\MessageAnswered;
use App\Notifications\NoticeEmail;
use App\Notifications\StudentQuestion;
use App\Support\PlainText;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Notifications\ChannelManager;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use LogicException;
use Tests\TestCase;

/** Announcements, notices and messages. */
class CommunicationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
    }

    private function announcement(array $details = [], array $targets = []): Announcement
    {
        $announcement = Announcement::create([
            'kind' => 'general', 'title_en' => 'No classes on Sunday', 'title_ar' => 'لا دروس يوم الأحد', 'body_en' => 'We are closed.', 'body_ar' => 'المركز مغلق.',
            'audience' => Audience::Everyone, 'created_by' => ($details['created_by'] ?? null) ?: $this->staff(Role::AcademicAdministrator)->id, ...$details,
        ]);
        foreach ($targets as $relation => $ids) {
            $announcement->{$relation}()->attach($ids);
        }

        return $announcement;
    }

    private function teaching(User $instructor): void
    {
        $this->flushSession()->actingAs($instructor);
        Filament::setCurrentPanel('teach');
    }

    public function test_each_audience_reaches_the_right_people(): void
    {
        $second = $this->enrolled();
        $first = $this->student();
        $first->student->update(['academic_year_id' => AcademicYear::firstWhere('slug', 'first-year')->id]);
        $ended = $this->enrolled(until: Subscription::today()->subDay());
        $gone = $this->enrolled();
        $gone->setActive(false);
        $instructor = $this->instructor($this->course());
        $reach = fn (Audience $audience, array $targets = []) => $this->announcement(['audience' => $audience], $targets)->recipients()->pluck('id')->sort()->values()->all();
        $ids = fn (User ...$users) => collect($users)->pluck('id')->sort()->values()->all();

        $this->assertSame($ids($second, $first, $ended), $reach(Audience::Everyone));
        $this->assertSame($ids($first), $reach(Audience::Years, ['years' => [$first->student->academic_year_id]]));
        $this->assertSame($ids($second), $reach(Audience::Subjects, ['subjects' => [$this->course()->subject_id]]));
        $this->assertSame($ids($second), $reach(Audience::Courses, ['courses' => [$this->course()->id]]));
        $this->assertSame([], $reach(Audience::Courses, ['courses' => [$this->course('international-law')->id]]));
        $this->assertSame($ids($first, $ended), $reach(Audience::People, ['people' => [$first->id, $ended->id, $gone->id]]));
        $this->assertSame($ids($instructor), $reach(Audience::Instructors));
    }

    public function test_an_administrator_writes_and_sends_an_announcement(): void
    {
        $student = $this->enrolled();
        $other = $this->student();
        $this->actingAs($this->staff(Role::AcademicAdministrator))->get('/admin/announcements')->assertOk();
        Livewire::test(CreateAnnouncement::class)
            ->fillForm(['title_en' => 'Extra lecture', 'body_en' => null, 'audience' => 'courses'])->call('create')->assertHasFormErrors(['body_en', 'courses'])
            ->fillForm(['title_en' => null])->call('create')->assertHasFormErrors(['title_en'])
            ->fillForm(['title_en' => 'Extra lecture', 'body_en' => 'Join at https://example.com/room.', 'courses' => [$this->course()->id], 'send_email' => true])
            ->call('create')->assertHasNoFormErrors()->assertRedirect();
        $announcement = Announcement::sole();
        $this->assertSame(0, Notice::where('announcement_id', $announcement->id)->count());

        Livewire::test(EditAnnouncement::class, ['record' => $announcement->id])
            ->fillForm(['title_en' => 'Extra lecture today'])
            ->mountAction('send')->assertMountedActionModalSee('1 students see it')->callMountedAction()->assertHasNoActionErrors();
        $this->assertSame('Extra lecture today', $announcement->refresh()->title_en);
        $this->assertSame([$student->id], $announcement->notices()->pluck('user_id')->all());

        $this->flushSession()->actingAs($student)->get('/learn')->assertSee('Extra lecture today');
        $this->get('/learn/notifications')->assertSee('Extra lecture today')->assertSee('Mark all as read');
        $notice = $announcement->notices()->sole();
        $this->get("/learn/notifications/$notice->id")->assertRedirect("/learn/announcements/$announcement->id");
        $this->assertNotNull($notice->refresh()->read_at);
        // Written in English only, so an Arabic reader sees that.
        $this->get("/learn/announcements/$announcement->id?lang=ar")->assertOk()->assertSee('Extra lecture today')->assertSee('target="_blank"', false);
        $this->flushSession()->actingAs($other)->get("/learn/announcements/$announcement->id")->assertNotFound();
        $this->get("/learn/notifications/$notice->id")->assertNotFound();
        $this->get('/learn/announcements')->assertOk()->assertDontSee('Extra lecture today');
    }

    public function test_an_announcement_goes_out_once_and_at_its_time(): void
    {
        $student = $this->student();
        $this->travelTo('2027-01-10 08:00:00');
        $this->actingAs($this->staff(Role::SuperAdministrator));
        $announcement = $this->announcement();
        Livewire::test(EditAnnouncement::class, ['record' => $announcement->id])
            ->callAction('later', ['publish_at' => '2027-01-10 09:00:00'])->assertHasActionErrors(['publish_at'])
            ->unmountAction()->callAction('later', ['publish_at' => '2027-01-10 11:00:00'])->assertHasNoActionErrors();
        // Eleven in Cairo is nine in UTC.
        $this->assertSame('2027-01-10 09:00:00', $announcement->refresh()->publish_at->toDateTimeString());
        Announcement::sendDue();
        $this->assertSame(0, $student->notices()->count());
        $this->travelTo('2027-01-10 09:00:30');
        Announcement::sendDue();
        Announcement::sendDue();
        $this->assertSame(1, $student->notices()->count());
        $this->assertThrows(fn () => $announcement->send(), ValidationException::class);
        $this->assertThrows(fn () => $announcement->refresh()->update(['audience' => Audience::Instructors]), LogicException::class);
        $this->assertThrows(fn () => $announcement->delete(), LogicException::class);

        Livewire::test(ListAnnouncements::class)->assertTableActionHidden('delete', $announcement);

        $announcement->refresh()->update(['title_en' => 'Corrected title']);
        $this->flushSession()->actingAs($student)->get('/learn/notifications')->assertSee('Corrected title');
        $announcement->withdraw();
        foreach (['/learn', '/learn/notifications', '/learn/announcements'] as $page) {
            $this->get($page)->assertOk()->assertDontSee('Corrected title');
        }
        $this->get("/learn/announcements/$announcement->id")->assertNotFound();
    }

    public function test_a_student_who_joins_later_sees_the_earlier_news_of_the_course(): void
    {
        $announcement = $this->announcement(['audience' => Audience::Courses], ['courses' => [$this->course()->id]]);
        $announcement->send();
        $this->actingAs($this->enrolled())->get("/learn/announcements/$announcement->id")->assertOk()->assertSee('No classes on Sunday');
    }

    public function test_instructors_announce_only_to_their_own_students(): void
    {
        $mine = $this->enrolled();
        $this->enrolled($this->course('international-law'));
        $foreign = $this->announcement();
        $this->teaching($instructor = $this->instructor($this->course()));
        $this->get('/teach/announcements')->assertOk();
        $this->get('/admin/announcements')->assertForbidden();
        $this->get("/teach/announcements/$foreign->id/edit")->assertNotFound();
        $this->assertFalse($instructor->can('update', $foreign));
        Livewire::test(ListAnnouncements::class)->assertCanNotSeeTableRecords([$foreign]);

        $form = ['title_en' => 'Read chapter 2', 'body_en' => 'Before Sunday.'];
        Livewire::test(CreateAnnouncement::class)->fillForm([...$form, 'courses' => [$this->course('international-law')->id]])->call('create')->assertHasFormErrors();
        Livewire::test(CreateAnnouncement::class)->fillForm([...$form, 'audience' => 'everyone'])->call('create')->assertHasFormErrors(['audience']);
        $this->assertSame(1, Announcement::count());
        Livewire::test(CreateAnnouncement::class)->fillForm([...$form, 'courses' => [$this->course()->id]])->call('create')->assertHasNoFormErrors();
        $announcement = Announcement::firstWhere('created_by', $instructor->id);
        Livewire::test(EditAnnouncement::class, ['record' => $announcement->id])->callAction('send')->assertHasNoActionErrors();
        $this->assertSame([$mine->id], $announcement->notices()->pluck('user_id')->all());
    }

    public function test_news_for_instructors_appears_on_their_first_page(): void
    {
        $instructor = $this->instructor($this->course());
        $this->announcement(['audience' => Audience::Instructors, 'title_en' => 'Staff meeting'])->send();
        $this->announcement(['title_en' => 'For students only'])->send();
        $this->teaching($instructor);
        $this->get('/teach')->assertOk()->assertSee('Staff meeting')->assertDontSee('For students only');
    }

    public function test_who_may_announce(): void
    {
        foreach ([[Role::AcademicAdministrator, 200], [Role::SuperAdministrator, 200], [Role::FinancialStaff, 403], [Role::SupportStaff, 403]] as [$role, $status]) {
            $this->flushSession()->actingAs($this->staff($role))->get('/admin/announcements/create')->assertStatus($status);
        }
        $this->flushSession()->actingAs($this->student())->get('/admin/announcements')->assertForbidden();
    }

    public function test_waiting_emails_stay_below_the_limit_of_the_mailbox(): void
    {
        config(['mail.bulk_per_day' => 3]);
        $students = collect(range(1, 5))->map(fn () => $this->student());
        $unconfirmed = $this->student(['email_verified_at' => null]);
        $this->announcement(['send_email' => true])->send();
        $this->assertFalse($unconfirmed->notices()->sole()->wants_email);
        // A result goes before announcements, although it came later.
        $first = Notice::tell($students[4], NoticeKind::CourseEnding, ['course' => $this->course(), 'date' => Subscription::today()], '/learn', email: true);

        Notice::sendWaitingEmails();
        Notice::sendWaitingEmails();
        Notification::assertSentTimes(NoticeEmail::class, 3);
        Notification::assertSentTo($students[4], NoticeEmail::class, fn (NoticeEmail $email) => $email->notice->is($first));

        $this->travel(25)->hours();
        // Whoever has read it in the portal needs no email.
        $waiting = Notice::waitingForEmail()->get();
        $this->assertCount(3, $waiting);
        $waiting[0]->markRead();
        Notice::sendWaitingEmails();
        Notification::assertSentTimes(NoticeEmail::class, 5);
        $this->assertSame(0, Notice::waitingForEmail()->count());
    }

    public function test_emails_that_can_no_longer_leave_or_were_taken_back_are_not_sent(): void
    {
        $this->student();
        $this->announcement(['send_email' => true])->send();
        ($second = $this->announcement(['send_email' => true]))->send();
        $second->withdraw();
        $this->assertSame(1, Notice::waitingForEmail()->count());
        $this->travel(8)->days();
        Notice::sendWaitingEmails();
        Notification::assertNothingSentTo(User::whereHas('student')->get());
    }

    public function test_a_failed_email_is_tried_again_but_not_for_ever(): void
    {
        $student = $this->student();
        $this->announcement(['send_email' => true])->send();
        Notification::swap(new ChannelManager($this->app));
        config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => '127.0.0.1', 'mail.mailers.smtp.port' => 1]);
        foreach (range(1, 7) as $minute) {
            Notice::sendWaitingEmails();
        }
        $notice = $student->notices()->sole();
        $this->assertNull($notice->emailed_at);
        $this->assertSame(5, $notice->email_attempts);
    }

    public function test_the_emails_are_written_in_the_language_of_the_student(): void
    {
        $student = $this->student(['locale' => 'ar']);
        $this->announcement(['title_ar' => 'خبر <b>مهم</b>', 'body_ar' => "سطر *أول*\nhttps://example.com/a_b"])->send();
        app()->setLocale('ar');
        $html = (string) (new NoticeEmail($student->notices()->with('announcement')->sole()))->toMail($student)->render();
        $this->assertStringContainsString('dir="rtl"', $html);
        $this->assertStringNotContainsString('<b>مهم', $html);
        $this->assertStringNotContainsString('<em>أول', $html);
        $this->assertStringContainsString('example.com/a_b', html_entity_decode($html));
        app()->setLocale('en');
        $this->assertStringNotContainsString('<script', (string) PlainText::withLinks('<script>alert(1)</script> https://x.test/"onclick="a'));
    }

    public function test_a_result_is_announced_once_when_it_is_out(): void
    {
        $exam = $this->exam([QuestionType::TrueFalse]);
        $student = $this->enrolled();
        $student->notices()->delete();
        $attempt = ExamAttempt::start($exam, $student->student);
        $attempt->submit();
        ExamAttempt::announceResults();
        $this->assertSame(0, $student->notices()->count());

        $exam->update(['results_published_at' => now()]);
        ExamAttempt::announceResults();
        ExamAttempt::announceResults();
        $notice = $student->notices()->sole();
        $this->assertSame(NoticeKind::ResultReleased, $notice->kind);
        $this->assertTrue($notice->wants_email);
        $this->assertStringContainsString('Midterm', $notice->title());
        $this->actingAs($student)->get("/learn/notifications/$notice->id")->assertRedirect("/learn/attempts/$attempt->id");
        $exam->update(['results_published_at' => null]);
        $exam->update(['results_published_at' => now()]);
        ExamAttempt::announceResults();
        $this->assertSame(1, $student->notices()->count());
    }

    public function test_a_result_the_student_has_on_the_screen_is_not_announced(): void
    {
        $exam = $this->exam([QuestionType::TrueFalse], ['release_automatically' => true]);
        $student = $this->enrolled();
        $student->notices()->delete();
        ExamAttempt::start($exam, $student->student)->submit();
        ExamAttempt::announceResults();
        $this->assertSame(0, $student->notices()->count());
    }

    public function test_students_are_reminded_once_before_their_access_ends(): void
    {
        $today = Subscription::today();
        $soon = $this->enrolled(until: $today->addDays(7));
        $later = $this->enrolled(until: $today->addDays(8));
        $endless = $this->enrolled();
        $renewed = $this->enrolled(until: $today->addDays(2));
        Enrollment::firstWhere('student_id', $renewed->student->id)->extend($today->addDays(60), $renewed);
        Enrollment::remindBeforeEnd();
        Enrollment::remindBeforeEnd();
        $count = fn (User $user) => $user->notices()->where('kind', NoticeKind::CourseEnding)->count();
        $this->assertSame([1, 0, 0, 0], [$count($soon), $count($later), $count($endless), $count($renewed)]);
        $this->assertStringContainsString($today->addDays(7)->translatedFormat('j F Y'), $soon->notices()->where('kind', NoticeKind::CourseEnding)->sole()->text());
    }

    public function test_decisions_about_courses_and_payments_are_kept_in_the_portal(): void
    {
        Storage::fake('uploads');
        $this->course()->update(['price_egp' => 100]);
        $student = $this->student();
        $staff = $this->staff(Role::FinancialStaff);
        $send = fn (string $number) => Payment::submit($student->student, $this->course(), ['reference' => $number], UploadedFile::fake()->image('a.png'));
        $send('111111')->reject($staff, RejectionReason::cases()[0]);
        $payment = $send('222222');
        $payment->approve($staff, '100', null);
        $payment->reverse($staff, 'A mistake');
        Enrollment::give($student->student, $this->course(), Subscription::today(), null, $staff);
        $this->assertEqualsCanonicalizing(['payment-rejected', 'payment-approved', 'payment-reversed', 'course-opened'], $student->notices()->pluck('kind')->map->value->all());
        $this->actingAs($student);
        foreach (['en', 'ar'] as $locale) {
            $this->get("/learn/notifications?lang=$locale")->assertOk()->assertSee($this->course()->{"title_$locale"});
        }
        $this->post('/learn/notifications/read')->assertRedirect();
        $this->assertSame(0, $student->notices()->unread()->count());
    }

    public function test_a_question_goes_to_the_instructor_and_the_answer_comes_back(): void
    {
        $instructor = $this->instructor($this->course());
        $colleague = $this->instructor($this->course('international-law'));
        $student = $this->enrolled();
        $this->actingAs($student)->get('/learn/help')->assertOk();
        $this->post('/learn/help', ['topic' => 'course-question', 'message' => 'Why?'])->assertSessionHasErrors('course_id');
        $this->post('/learn/help', ['topic' => 'course-question', 'course_id' => $this->course('international-law')->id, 'message' => 'Why?'])->assertSessionHasErrors('course_id');
        $this->post('/learn/help', ['topic' => 'place-request', 'message' => 'Why?'])->assertSessionHasErrors('topic');
        $this->post('/learn/help', ['topic' => 'course-question', 'course_id' => $this->course()->id, 'message' => 'Why is an offer binding?'])->assertSessionHasNoErrors();
        $inquiry = Inquiry::sole();
        Notification::assertSentTo($instructor, StudentQuestion::class);
        Notification::assertNotSentTo($colleague, StudentQuestion::class);
        Notification::assertSentOnDemandTimes(InquiryReceived::class, 0);

        $this->teaching($colleague);
        $this->get("/teach/requests/$inquiry->id")->assertNotFound();
        $this->assertFalse($colleague->can('update', $inquiry));
        $this->teaching($instructor);
        $this->get('/teach/requests')->assertOk()->assertSee($student->name);
        $this->get("/teach/requests/$inquiry->id")->assertOk()->assertSee('Why is an offer binding?')->assertDontSee($student->email)->assertDontSee($student->phone);
        Livewire::test(ViewInquiry::class, ['record' => $inquiry->id])
            ->assertActionHidden('whatsapp')->callAction('answer', ['body' => null])->assertHasActionErrors(['body'])
            ->unmountAction()->callAction('answer', ['body' => 'Because of <b>consideration</b>.'])->assertHasNoActionErrors()
            ->assertSee('Because of')->assertSeeInOrder(['Answered by', $instructor->name]);
        Notification::assertSentTo($student, MessageAnswered::class);
        $this->assertNotNull($inquiry->refresh()->handled_at);

        $this->flushSession()->actingAs($student);
        $this->assertSame(1, $student->notices()->unread()->where('kind', NoticeKind::MessageAnswered)->count());
        $this->get("/learn/help/$inquiry->id")->assertOk()->assertDontSee('<b>consideration</b>', false)->assertSee('consideration');
        $this->assertSame(0, $student->notices()->unread()->where('kind', NoticeKind::MessageAnswered)->count());
        $this->post("/learn/help/$inquiry->id", ['message' => 'Thank you, and one more thing'])->assertRedirect();
        $this->post("/learn/help/$inquiry->id", ['message' => 'And another'])->assertRedirect();
        $this->assertNull($inquiry->refresh()->handled_at);
        // The first question and the first further message: one email each.
        Notification::assertSentToTimes($instructor, StudentQuestion::class, 2);
        $this->flushSession()->actingAs($this->student())->get("/learn/help/$inquiry->id")->assertNotFound();
        $this->post("/learn/help/$inquiry->id", ['message' => 'Hello'])->assertNotFound();
    }

    public function test_support_staff_answer_everybody(): void
    {
        $student = $this->student(['locale' => 'ar']);
        $this->actingAs($student)->post('/learn/help', ['topic' => 'technical', 'message' => 'The video stops'])->assertSessionHasNoErrors();
        $visitor = Inquiry::create(['topic' => 'other', 'name' => 'Visitor', 'email' => 'visitor@example.com', 'phone' => '01000000000', 'message' => 'Hello', 'locale' => 'ar']);
        Notification::assertSentOnDemandTimes(InquiryReceived::class, 2);
        $this->flushSession()->actingAs($this->staff(Role::SupportStaff));
        Livewire::test(ListInquiries::class)->assertCanSeeTableRecords(Inquiry::all());
        Livewire::test(ViewInquiry::class, ['record' => $visitor->id])->callAction('answer', ['body' => 'Welcome'])->assertHasNoActionErrors();
        Notification::assertSentOnDemand(MessageAnswered::class, function (MessageAnswered $answer, array $channels, object $to) {
            $html = (string) $answer->toMail($to)->render();

            return $to->routes['mail'] === 'visitor@example.com' && $answer->locale === 'ar' && str_contains($html, 'Welcome') && ! str_contains($html, '/learn/help');
        });
        $this->get("/admin/requests/$visitor->id")->assertOk()->assertSee('Welcome');
        $this->get('/admin')->assertOk();
    }

    public function test_staff_and_instructors_can_write_first(): void
    {
        $student = $this->enrolled();
        $this->actingAs($this->staff(Role::SupportStaff));
        Livewire::test(ViewStudent::class, ['record' => $student->student->id])->callAction('write', ['body' => 'Please send your phone number'])->assertHasNoActionErrors();
        $fromCenter = Inquiry::sole();
        $this->teaching($instructor = $this->instructor($this->course()));
        Livewire::test(ViewEnrollment::class, ['record' => $student->student->enrollments()->sole()->id])->callAction('write', ['body' => 'Well done'])->assertHasNoActionErrors();
        $this->assertSame(1, InquiryResource::getEloquentQuery()->count());
        Notification::assertSentToTimes($student, MessageAnswered::class, 2);
        Notification::assertSentOnDemandTimes(InquiryReceived::class, 0);

        $this->flushSession()->actingAs($student);
        $this->get("/learn/help/$fromCenter->id")->assertOk()->assertSee('Please send your phone number');
        $this->post("/learn/help/$fromCenter->id", ['message' => 'Here it is']);
        $this->post('/learn/help/'.InquiryResource::getModel()::whereNotNull('course_id')->sole()->id, ['message' => 'Thank you']);
        Notification::assertSentOnDemandTimes(InquiryReceived::class, 1);
        Notification::assertSentToTimes($instructor, StudentQuestion::class, 1);
    }

    public function test_the_pages_open_in_both_languages(): void
    {
        $student = $this->enrolled();
        ($announcement = $this->announcement(['audience' => Audience::Subjects], ['subjects' => [Subject::find($this->course()->subject_id)->id]]))->send();
        $inquiry = Inquiry::begin($student, 'Hello', $this->staff(Role::SupportStaff), Course::first());
        $owner = $this->staff(Role::SuperAdministrator);
        foreach (['en' => 'ltr', 'ar' => 'rtl'] as $locale => $direction) {
            $this->flushSession()->actingAs($student->refresh());
            foreach (['announcements', "announcements/$announcement->id", 'notifications', 'help', "help/$inquiry->id"] as $page) {
                $this->get("/learn/$page?lang=$locale")->assertOk()->assertSee("dir=\"$direction\"", false);
            }
            $this->flushSession()->actingAs($owner->refresh());
            foreach (['announcements', 'announcements/create', "announcements/$announcement->id/edit", "requests/$inquiry->id"] as $page) {
                $this->get("/admin/$page?lang=$locale")->assertOk();
            }
        }
        $this->assertSame(AnnouncementResource::getUrl('index', panel: 'admin'), url('/admin/announcements'));
    }
}
