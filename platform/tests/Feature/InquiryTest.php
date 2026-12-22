<?php

namespace Tests\Feature;

use App\Enums\InquiryTopic;
use App\Enums\Role;
use App\Models\Course;
use App\Models\Inquiry;
use App\Notifications\InquiryReceived;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class InquiryTest extends TestCase
{
    private function message(array $changes = []): array
    {
        return [
            'name' => 'Visitor', 'email' => 'visitor@example.com', 'phone' => '01012345678',
            'topic' => 'course', 'message' => 'When does it start?', ...$changes,
        ];
    }

    public function test_a_contact_message_is_saved_and_emailed_to_the_center(): void
    {
        Notification::fake();
        $this->post('/contact', $this->message(['course_id' => Course::firstWhere('slug', 'ai-law')->id]))
            ->assertRedirect('/contact')->assertSessionHasNoErrors();
        $this->get('/contact')->assertSee('Your message has reached us');
        $this->assertDatabaseHas(Inquiry::class, ['email' => 'visitor@example.com', 'topic' => 'course']);
        Notification::assertSentOnDemand(InquiryReceived::class,
            fn ($notification, $channels, $to) => $to->routes['mail'] === 'centerjust4u@gmail.com');
    }

    public function test_the_email_cannot_carry_html_or_links_from_a_visitor(): void
    {
        config(['mail.default' => 'array']);
        $this->post('/contact?lang=ar', $this->message(['message' => '<script>x</script> [click](http://bad.example)']));
        $mail = app('mailer')->getSymfonyTransport()->messages()->last()->getOriginalMessage();
        $this->assertSame('A course - Visitor', $mail->getSubject());
        $this->assertSame('visitor@example.com', $mail->getReplyTo()[0]->getAddress());
        $this->assertStringNotContainsString('<script>', $mail->getHtmlBody());
        $this->assertStringNotContainsString('href="http://bad.example"', $mail->getHtmlBody());
    }

    public function test_incomplete_or_forged_messages_are_refused(): void
    {
        $this->post('/contact', $this->message(['message' => '', 'topic' => 'place-request', 'course_id' => 'x']))
            ->assertSessionHasErrors(['message', 'topic', 'course_id']);
        $this->assertSame(0, Inquiry::count());
    }

    public function test_a_student_asks_for_a_place_once_per_course(): void
    {
        $user = $this->student();
        $course = Course::firstWhere('slug', 'ai-law');
        $this->actingAs($user)->post('/account/course-requests', ['course_id' => $course->id, 'study_mode' => 'online'])
            ->assertRedirect('/account')->assertSessionHasNoErrors();
        $request = $user->inquiries()->sole();
        $this->assertSame(InquiryTopic::PlaceRequest, $request->topic);
        $this->get('/account')->assertSee('Waiting for our reply');

        $this->post('/account/course-requests', ['course_id' => $course->id])->assertSessionHasErrorsIn('place', 'course_id');
        $this->assertSame(1, Inquiry::count());
    }

    public function test_place_requests_need_a_confirmed_student_and_an_open_course(): void
    {
        $course = Course::firstWhere('slug', 'ai-law');
        $data = ['course_id' => $course->id];
        $this->post('/account/course-requests', $data)->assertRedirect('/login');
        $this->actingAs($this->staff(Role::SupportStaff))->post('/account/course-requests', $data)->assertForbidden();
        $this->actingAs($this->student(['email_verified_at' => null]))->post('/account/course-requests', $data)->assertRedirect('/email/verify');
        $course->update(['is_enrollment_open' => false]);
        $this->actingAs($this->student())->post('/account/course-requests', $data)->assertSessionHasErrorsIn('place', 'course_id');
        $this->assertSame(0, Inquiry::count());
    }

    public function test_a_student_never_sees_another_students_requests(): void
    {
        $course = Course::firstWhere('slug', 'ai-law');
        $this->actingAs($this->student())->post('/account/course-requests', ['course_id' => $course->id]);
        $this->actingAs($this->student())->get('/account')->assertSee('You have not asked for a place yet.');
    }
}
