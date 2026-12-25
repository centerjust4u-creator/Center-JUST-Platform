<?php

namespace Tests\Feature;

use App\Enums\AccessState;
use App\Enums\Role;
use App\Enums\VideoStatus;
use App\Models\CourseSection;
use App\Models\Enrollment;
use App\Models\Lecture;
use App\Models\Material;
use App\Models\Subscription;
use App\Models\User;
use App\Models\VideoAsset;
use App\Notifications\CourseAccessGiven;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/** What students can and cannot reach in the learning portal. */
class LearningTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('uploads');
    }

    private function video(string $content = '0123456789'): VideoAsset
    {
        Storage::disk('uploads')->put($path = 'videos/'.uniqid().'.mp4', $content);

        return VideoAsset::create(['title' => 'lecture.mp4', 'path' => $path, 'status' => VideoStatus::Ready, 'size_bytes' => strlen($content),
            'duration_seconds' => 3725, 'uploaded_by' => $this->staff(Role::SuperAdministrator)->id]);
    }

    private function material(array $details = [], string $type = 'pdf'): Material
    {
        Storage::disk('uploads')->put($path = 'materials/'.uniqid().'.'.$type, '%PDF-1.4 test');

        return Material::create(['course_id' => $this->course()->id, 'title_en' => 'Notes', 'title_ar' => 'ملاحظات', 'path' => $path, 'file_name' => "ملاحظات.$type", ...$details]);
    }

    /** @return list<string> */
    private function addresses(Lecture $lecture, Material $material): array
    {
        return ["/learn/courses/{$this->course()->slug}", "/learn/lectures/$lecture->id", "/learn/lectures/$lecture->id/video",
            "/learn/materials/$material->id", "/learn/materials/$material->id/download"];
    }

    public function test_every_page_opens_in_both_languages(): void
    {
        $lecture = $this->lecture(['video_asset_id' => $this->video()->id]);
        $this->material();
        $this->material(['lecture_id' => $lecture->id]);
        foreach ([$this->enrolled(), $this->student()] as $student) {
            $this->flushSession()->actingAs($student);
            foreach (['', '/courses', '/lectures', '/materials', '/progress'] as $page) {
                $this->get("/learn$page?lang=en")->assertOk()->assertSee('dir="ltr"', false)->assertSee('Video Lectures');
                $this->get("/learn$page?lang=ar")->assertOk()->assertSee('dir="rtl"', false)->assertSee('المحاضرات المرئية');
            }
        }
        $this->get('/learn')->assertSee('لا يوجد لديك كورس مفتوح بعد');
    }

    public function test_only_students_with_current_access_reach_lectures_and_files(): void
    {
        $lecture = $this->lecture(['video_asset_id' => $this->video()->id]);
        $addresses = $this->addresses($lecture, $this->material());

        foreach ($addresses as $address) {
            $this->get($address)->assertRedirect('/login');
        }
        $allowed = [$this->enrolled(), $this->enrolled(until: Subscription::today()), $this->instructor($this->course()), $this->staff(Role::AcademicAdministrator), $this->staff(Role::SuperAdministrator)];
        $refused = [$this->student(), $this->enrolled($this->course('money-banking')), $this->enrolled(until: Subscription::today()->subDay()),
            $this->instructor($this->course('money-banking')), $this->staff(Role::Instructor), $this->staff(Role::SupportStaff), $this->staff(Role::FinancialStaff)];
        foreach ([200 => $allowed, 403 => $refused] as $status => $people) {
            foreach ($people as $index => $user) {
                $this->flushSession()->actingAs($user);
                foreach ($addresses as $address) {
                    $this->assertSame($status, $this->get($address)->getStatusCode(), "$status / $index / $address");
                }
            }
        }
    }

    public function test_access_begins_ends_stops_and_is_extended(): void
    {
        $student = $this->student();
        $by = $this->staff(Role::SuperAdministrator);
        $today = Subscription::today();
        $enrollment = Enrollment::give($student->student, $this->course(), $today->addDays(3), $today->addDays(9), $by);
        $open = fn () => $student->student->canStudy($this->course());

        $this->assertSame(AccessState::Upcoming, $enrollment->state());
        $this->assertFalse($open());
        $this->travel(3)->days();
        $this->assertTrue($open());
        $this->travel(6)->days();
        $this->assertTrue($open(), 'The last day is included.');
        $enrollment->extend($today->addDays(20), $by);
        $this->travel(1)->days();
        $this->assertTrue($open());
        $this->assertSame(AccessState::Active, $enrollment->state());

        $enrollment->stop($by);
        $this->assertFalse($open());
        $this->assertSame(AccessState::Stopped, $enrollment->state());
        $enrollment->extend($today->addDays(40), $by);
        $this->assertTrue($open());
        $this->travelTo($today->addDays(41)->addHours(12));
        $this->assertFalse($open());
        $this->assertSame(AccessState::Ended, $enrollment->load('subscriptions')->state());
        $this->assertCount(3, $enrollment->subscriptions, 'Earlier periods are kept.');
    }

    public function test_the_day_changes_at_midnight_in_egypt(): void
    {
        $this->travelTo('2027-01-10 21:59:00');
        $this->assertSame('2027-01-10', Subscription::today()->toDateString());
        $this->travelTo('2027-01-10 22:01:00');
        $this->assertSame('2027-01-11', Subscription::today()->toDateString());
    }

    public function test_a_course_is_opened_once_and_the_student_is_told(): void
    {
        Notification::fake();
        $student = $this->student(['locale' => 'ar']);
        $give = fn () => Enrollment::give($student->student, $this->course(), Subscription::today(), Subscription::today()->addDays(30), $student);
        $enrollment = $give();
        Notification::assertSentToTimes($student, CourseAccessGiven::class, 1);
        app()->setLocale('ar');
        $this->assertStringContainsString('الذكاء الاصطناعي', (new CourseAccessGiven($enrollment))->toMail($student)->subject);
        $this->expectException(ValidationException::class);
        $give();
    }

    public function test_draft_future_and_hidden_content_stays_closed(): void
    {
        $student = $this->enrolled();
        $draft = $this->lecture(['title_en' => 'Secret draft', 'status' => 'draft']);
        $future = $this->lecture(['title_en' => 'Next week', 'available_from' => now()->addWeek(), 'video_asset_id' => $this->video()->id]);
        $this->lecture(['title_en' => 'In two weeks', 'available_from' => now()->addWeeks(2)]);
        $hidden = $this->material(['title_en' => 'Hidden file', 'is_published' => false]);
        $early = $this->material(['title_en' => 'Early file', 'lecture_id' => $future->id]);
        $this->actingAs($student);

        $this->get('/learn/courses/ai-law')->assertSee('Next week')->assertSee('Opens on')->assertDontSee("lectures/$future->id")
            ->assertDontSee('Secret draft')->assertDontSee('Hidden file')->assertDontSee('Early file');
        $this->get('/learn/materials')->assertDontSee('Hidden file')->assertDontSee('Early file');
        $this->get('/learn/lectures')->assertDontSee('Next week');
        foreach (["lectures/$draft->id", "lectures/$future->id", "lectures/$future->id/video", "materials/$hidden->id", "materials/$early->id", "materials/$early->id/download"] as $address) {
            $this->get("/learn/$address")->assertForbidden();
        }
        $this->postJson("/learn/lectures/$future->id/progress", ['position' => 1, 'duration' => 10])->assertForbidden();

        $this->travel(8)->days();
        $this->get("/learn/lectures/$future->id")->assertOk()->assertSee('Early file');
        $this->course()->update(['status' => 'draft']);
        $this->get("/learn/lectures/$future->id")->assertForbidden();
    }

    public function test_a_read_only_material_cannot_be_downloaded(): void
    {
        $material = $this->material(['can_download' => false]);
        $word = $this->material(['can_download' => false], 'docx');
        $this->actingAs($this->enrolled());
        $this->get('/learn/materials')->assertSee("/learn/materials/$material->id\"", false)->assertDontSee("$material->id/download");
        $response = $this->get("/learn/materials/$material->id")->assertOk()->assertHeader('Content-Type', 'application/pdf')->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringStartsWith('inline', $response->headers->get('Content-Disposition'));
        $this->get("/learn/materials/$material->id/download")->assertForbidden();

        // A Word file can only be downloaded, so the setting cannot lock it away.
        $this->get("/learn/materials/$word->id/download")->assertOk()->assertDownload();
        $this->get("/learn/materials/$word->id")->assertNotFound();
    }

    public function test_a_video_is_sent_in_parts(): void
    {
        $lecture = $this->lecture(['video_asset_id' => $this->video(str_repeat('x', 5 * 1024 * 1024))->id]);
        $this->actingAs($this->enrolled());
        $part = 4 * 1024 * 1024;
        $this->get("/learn/lectures/$lecture->id/video", ['Range' => 'bytes=0-'])->assertStatus(206)
            ->assertHeader('Content-Type', 'video/mp4')->assertHeader('Content-Range', 'bytes 0-'.($part - 1).'/5242880')->assertHeader('Content-Length', $part);
        $this->get("/learn/lectures/$lecture->id/video", ['Range' => "bytes=$part-"])->assertStatus(206)->assertHeader('Content-Range', "bytes $part-5242879/5242880");
        $this->get("/learn/lectures/$lecture->id/video", ['Range' => 'bytes=0-1'])->assertStatus(206)->assertHeader('Content-Length', 2);
    }

    public function test_watching_and_completing_a_lecture(): void
    {
        $lecture = $this->lecture(['video_asset_id' => $this->video()->id]);
        $this->lecture(['title_en' => 'Second lecture']);
        $student = $this->enrolled();
        $this->actingAs($student);
        $save = fn (int $position) => $this->postJson("/learn/lectures/$lecture->id/progress", ['position' => $position, 'duration' => 100]);

        $save(40)->assertOk()->assertJson(['completed' => false]);
        $this->get('/learn')->assertSee('Continue where you stopped');
        $this->get("/learn/lectures/$lecture->id")->assertSee('data-start="40"', false);
        $save(90)->assertJson(['completed' => true]);
        $save(10)->assertJson(['completed' => true]);
        $this->assertDatabaseCount('lecture_progress', 1);
        $this->get('/learn/progress')->assertSee('50%')->assertSee('1 of 2 lectures');

        $this->post("/learn/lectures/$lecture->id/complete", ['completed' => 0])->assertRedirect();
        $this->get('/learn/progress')->assertSee('0 of 2 lectures');
        $this->postJson("/learn/lectures/$lecture->id/progress", ['position' => -5, 'duration' => 0])->assertUnprocessable();

        // Another student has nothing of this, and staff leave no traces.
        $this->flushSession()->actingAs($this->enrolled())->get('/learn/progress')->assertSee('0 of 2 lectures');
        $this->flushSession()->actingAs($this->instructor($this->course()));
        $save(50)->assertForbidden();
        $this->get("/learn/lectures/$lecture->id")->assertOk()->assertDontSee('data-save');
    }

    public function test_lectures_keep_their_order_when_sections_go(): void
    {
        $migration = require database_path('migrations/2027_01_05_000001_replace_course_sections_with_quizzes.php');
        $section = fn (int $position) => CourseSection::create(['course_id' => $this->course()->id, 'title_en' => "Week $position", 'position' => $position]);
        [$second, $first] = [$section(2), $section(1)];
        $c = $this->lecture(['title_en' => 'Lecture C', 'position' => 1, 'course_section_id' => $second->id]);
        $b = $this->lecture(['title_en' => 'Lecture B', 'position' => 3, 'course_section_id' => $first->id]);
        $a = $this->lecture(['title_en' => 'Lecture A', 'position' => 2, 'course_section_id' => $first->id]);
        // Changing tables ends the transaction of the test, so the next one begins with a new database.
        RefreshDatabaseState::$migrated = false;
        $migration->down();
        $migration->up();
        $this->assertSame([1, 2, 3], [$a->refresh()->position, $b->refresh()->position, $c->refresh()->position]);
        $this->assertDatabaseCount('course_sections', 2);

        $this->actingAs($this->enrolled());
        $this->get('/learn/courses/ai-law')->assertSeeInOrder(['Lecture A', 'Lecture B', 'Lecture C'])->assertDontSee('Week 1');
        $this->get('/learn/lectures')->assertSeeInOrder(['Lecture A', 'Lecture B', 'Lecture C']);
        $this->get("/learn/lectures/$b->id")->assertSee("lectures/$a->id\"", false)->assertSee("lectures/$c->id\"", false);
        $this->get("/learn/lectures/$a->id")->assertDontSee('Previous lecture')->assertSee('Next lecture');
        $this->get("/learn/lectures/$c->id")->assertDontSee('Next lecture');
    }

    public function test_the_instructor_photo_is_public_only_with_the_profile(): void
    {
        $instructor = $this->instructor()->instructor;
        Storage::disk('uploads')->put('instructors/a.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));
        $instructor->update(['photo_path' => 'instructors/a.png']);
        $this->get("/instructors/$instructor->id/photo")->assertNotFound();
        $instructor->update(['is_published' => true]);
        $this->get("/instructors/$instructor->id/photo")->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->get('/instructors')->assertSee("/instructors/$instructor->id/photo", false);
    }

    public function test_everyone_goes_to_their_own_pages(): void
    {
        $go = function (User $user, string $to) {
            $this->flushSession();
            $this->post('/login', ['email' => $user->email, 'password' => 'correct-password'])->assertRedirect($to);
            $this->post('/logout');
        };
        $go($this->student(), '/learn');
        $go($this->instructor(), '/teach');
        $go($this->staff(Role::SuperAdministrator), '/admin');
        $this->actingAs($this->instructor())->get('/learn')->assertRedirect('/teach');
    }
}
