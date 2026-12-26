<?php

namespace Tests\Feature;

use App\Enums\QuestionType;
use App\Enums\Role;
use App\Enums\VideoStatus;
use App\Filament\Pages\VideoRule;
use App\Models\ExamAttempt;
use App\Models\Lecture;
use App\Models\User;
use App\Models\VideoAgreement;
use App\Models\VideoAsset;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Once;
use Livewire\Livewire;
use Tests\TestCase;

/** What makes copying a lecture harder: the name on the video, one device at a time, and the rule students accept. */
class VideoProtectionTest extends TestCase
{
    private const SIGNED_OUT = 'your account was opened on another device';

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('uploads');
        $this->withCredentials();
    }

    private function filmed(): Lecture
    {
        Storage::disk('uploads')->put('videos/a.mp4', '0123456789');

        return $this->lecture(['video_asset_id' => VideoAsset::create(['title' => 'a.mp4', 'path' => 'videos/a.mp4', 'status' => VideoStatus::Ready,
            'size_bytes' => 10, 'duration_seconds' => 60, 'uploaded_by' => $this->staff(Role::SuperAdministrator)->id])->id]);
    }

    /** Signs in on a new device and returns what that browser keeps. */
    private function signIn(User $user, array $browser = []): array
    {
        $this->useBrowser($browser);
        $response = $this->post('/login', ['email' => $user->email, 'password' => 'correct-password', 'remember' => 'on'])->assertSessionHasNoErrors();
        foreach ($response->headers->getCookies() as $cookie) {
            if (! in_array($cookie->getName(), ['XSRF-TOKEN', config('session.cookie')], true)) {
                $browser['cookies'][$cookie->getName()] = $response->getCookie($cookie->getName())->getValue();
            }
        }

        return ['session' => session()->all()] + $browser;
    }

    private function useBrowser(array $browser): self
    {
        $this->flushSession();
        Auth::forgetGuards();
        $this->defaultCookies = [];

        return $this->withSession($browser['session'] ?? [])->withCookies($browser['cookies'] ?? []);
    }

    public function test_the_players_picture_carries_the_name_and_number_of_whoever_watches(): void
    {
        $lecture = $this->filmed();
        $student = $this->enrolled();
        $student->update(['name' => 'منى Hassan', 'phone' => '+20 100 555 0101']);
        $this->actingAs($student)->get("/learn/lectures/$lecture->id")->assertSee('<bdi>منى Hassan</bdi><bdi>+20 100 555 0101</bdi>', false)
            ->assertSee('disablepictureinpicture', false)->assertDontSee(' controls ', false);

        // Staff often have no phone number.
        $owner = $this->staff(Role::SuperAdministrator);
        $owner->update(['phone' => null]);
        $this->flushSession()->actingAs($owner)->get("/learn/lectures/$lecture->id")->assertSee("<bdi>$owner->email</bdi>", false);
    }

    public function test_the_video_cannot_be_opened_outside_the_player(): void
    {
        $lecture = $this->filmed();
        $this->actingAs($this->enrolled());
        $this->get("/learn/lectures/$lecture->id/video", ['Sec-Fetch-Dest' => 'document'])->assertForbidden();
        $this->get("/learn/lectures/$lecture->id/video", ['Sec-Fetch-Dest' => 'video'])->assertOk();
    }

    public function test_the_rule_is_accepted_before_the_first_video(): void
    {
        $lecture = $this->filmed();
        $student = $this->enrolled();
        VideoAgreement::query()->delete();
        $page = "/learn/lectures/$lecture->id";
        $this->actingAs($student)->get($page)->assertSee('Before you watch')->assertSee('without a refund')->assertDontSee('<video', false);
        $this->get("$page/video")->assertForbidden();

        $this->post("$page/video-rule", ['version' => VideoAgreement::version()])->assertSessionHasErrors('accept');
        $this->post("$page/video-rule", ['version' => 'older words', 'accept' => 1])->assertRedirect($page);
        $this->assertDatabaseCount('video_agreements', 0);
        foreach ([1, 2] as $press) {
            $this->post("$page/video-rule", ['version' => VideoAgreement::version(), 'accept' => 1])->assertRedirect($page);
        }
        $this->assertDatabaseCount('video_agreements', 1);
        $this->assertStringContainsString('without a refund', $student->student->videoAgreements()->sole()->text);
        $this->get($page)->assertSee('<video', false);
        $this->get("$page/video")->assertOk();

        // Another student, and someone without the course, cannot use this yes.
        $this->flushSession()->actingAs($this->student())->post("$page/video-rule", ['version' => VideoAgreement::version(), 'accept' => 1])->assertForbidden();
        // Staff and instructors look at the lecture without it.
        $this->flushSession()->actingAs($this->instructor($this->course()))->get($page)->assertSee('<video', false);
    }

    public function test_the_owner_changes_the_rule_and_students_are_asked_again(): void
    {
        $lecture = $this->filmed();
        $student = $this->enrolled();
        $this->actingAs($this->staff(Role::SuperAdministrator));
        $this->get('/admin/video-rule')->assertOk()->assertSee('Rule for videos');
        Livewire::test(VideoRule::class)->fillForm(['video_rule_en' => ''])->call('save')->assertHasFormErrors(['video_rule_en']);
        Livewire::test(VideoRule::class)->fillForm(['video_rule_en' => 'My own words.'])->call('save')->assertHasNoFormErrors();
        $this->get("/admin/students/{$student->student->id}")->assertOk()->assertSee('Accepted the rule for videos');
        Once::flush();
        $this->flushSession()->actingAs($student)->get("/learn/lectures/$lecture->id")->assertSee('My own words.')->assertDontSee('<video', false);

        $this->flushSession()->actingAs($this->staff(Role::SupportStaff))->get('/admin/video-rule')->assertForbidden();
    }

    public function test_a_student_account_works_on_the_newest_device_only(): void
    {
        $lecture = $this->filmed();
        $student = $this->enrolled();
        $page = "/learn/lectures/$lecture->id";
        $phone = $this->signIn($student);
        $this->useBrowser($phone)->get($page)->assertOk();
        $laptop = $this->signIn($student);
        $this->useBrowser($laptop)->get($page)->assertOk();

        // The video on the phone stops, and its next page explains why.
        $this->useBrowser($phone)->get("$page/video")->assertUnauthorized();
        $this->postJson("$page/progress", ['position' => 1, 'duration' => 60])->assertUnauthorized();
        $this->get($page)->assertRedirect('/login');
        $this->assertGuest();
        $this->get('/login')->assertSee(self::SIGNED_OUT);

        // "Keep me signed in" does not bring the phone back, and still works on the laptop.
        $this->useBrowser(['cookies' => $phone['cookies']])->get($page)->assertRedirect('/login');
        $this->useBrowser(['cookies' => $laptop['cookies']])->get($page)->assertOk();

        // Signing in again on the phone is always possible, and goes back to the lecture.
        $phone = $this->signIn($student, ['cookies' => ['device' => $phone['cookies']['device']]]);
        $this->useBrowser($phone)->get($page)->assertOk();
        $this->useBrowser($laptop)->get($page)->assertRedirect('/login');
    }

    public function test_an_exam_in_progress_is_finished_on_the_first_device(): void
    {
        $exam = $this->exam([QuestionType::MultipleChoice]);
        $student = $this->enrolled();
        $phone = $this->signIn($student);
        $this->useBrowser($phone)->post("/learn/exams/$exam->id/start")->assertRedirect();
        $attempt = ExamAttempt::sole();
        $this->signIn($student);

        $this->useBrowser($phone)->get("/learn/attempts/$attempt->id")->assertOk();
        $answer = $attempt->answers()->sole();
        $option = $answer->examQuestion->content['options'][0]['id'] ?? null;
        $this->postJson("/learn/attempts/$attempt->id/save", ['answers' => [$answer->id => ['response' => $option, 'marked' => true]]])->assertOk()->assertJson(['ended' => false]);
        $this->postJson("/learn/attempts/$attempt->id/submit")->assertOk();
        $this->assertNotNull($attempt->refresh()->submitted_at);
        $this->get("/learn/attempts/$attempt->id")->assertRedirect('/login');
    }

    public function test_staff_may_use_several_devices(): void
    {
        $instructor = $this->instructor($this->course());
        $first = $this->signIn($instructor);
        $this->signIn($instructor);
        $this->useBrowser($first)->get('/teach')->assertOk();
        $this->assertNull($instructor->refresh()->device);
    }
}
