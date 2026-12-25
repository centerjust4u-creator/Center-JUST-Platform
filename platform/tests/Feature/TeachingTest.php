<?php

namespace Tests\Feature;

use App\Enums\QuestionType;
use App\Enums\Role;
use App\Enums\VideoStatus;
use App\Filament\Resources\CourseContent\Pages\ManageCourseContent;
use App\Filament\Resources\CourseContent\RelationManagers\LecturesRelationManager;
use App\Filament\Resources\CourseContent\RelationManagers\MaterialsRelationManager;
use App\Filament\Resources\CourseContent\RelationManagers\QuizzesRelationManager;
use App\Filament\Resources\Enrollments\Pages\ListEnrollments;
use App\Filament\Resources\Enrollments\Pages\ViewEnrollment;
use App\Filament\Resources\Exams\Pages\ListExams;
use App\Filament\Resources\Inquiries\Pages\ViewInquiry;
use App\Filament\Resources\Instructors\Pages\EditInstructor;
use App\Filament\Resources\Students\Pages\ViewStudent;
use App\Filament\Resources\Students\RelationManagers\EnrollmentsRelationManager;
use App\Filament\Resources\VideoAssets\Pages\ListVideoAssets;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lecture;
use App\Models\Material;
use App\Models\Subscription;
use App\Models\User;
use App\Models\VideoAsset;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

/** Adding lectures and materials, and opening courses for students. */
class TeachingTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('uploads');
    }

    /** Signs in, and opens the panel the person works in. */
    private function as(User $user, string $panel = 'admin'): User
    {
        $this->flushSession()->actingAs($user);
        Filament::setCurrentPanel($panel);

        return $user;
    }

    private function lists(string $manager, ?Course $course = null): Testable
    {
        return Livewire::test($manager, ['ownerRecord' => $course ?? $this->course(), 'pageClass' => ManageCourseContent::class]);
    }

    /** The first bytes of a real MP4 file, filled up to the wanted size. */
    private function mp4(int $size): string
    {
        return str_pad("\x00\x00\x00\x18ftypmp42\x00\x00\x00\x00mp42isom", $size, "\x00");
    }

    private function sendPiece(string $video, int $from, string $content)
    {
        return $this->call('PUT', "/video-uploads/$video?from=$from", server: ['CONTENT_TYPE' => 'application/octet-stream', 'HTTP_ACCEPT' => 'application/json'], content: $content);
    }

    public function test_an_instructor_has_pages_for_their_own_courses_only(): void
    {
        $user = $this->as($this->instructor($this->course()), 'teach');
        $mine = $this->enrolled();
        $other = $this->enrolled($this->course('money-banking'));
        $enrollment = fn (User $student) => $student->student->enrollments()->sole()->id;

        foreach (['en', 'ar'] as $locale) {
            foreach (['', '/content', "/content/{$this->course()->slug}", '/course-access', "/course-access/{$enrollment($mine)}"] as $page) {
                $this->get("/teach$page?lang=$locale")->assertOk();
            }
        }
        $this->get('/teach/content?lang=en')->assertSee('AI &amp; Law', false)->assertDontSee('Money &amp; Banking', false);
        $this->get('/teach/course-access')->assertSee($mine->name)->assertDontSee($other->name)->assertDontSee('Open a course</', false);
        $this->get("/teach/course-access/{$enrollment($mine)}")->assertDontSee($mine->email)->assertDontSee($mine->phone);
        $this->get('/teach/content/money-banking')->assertNotFound();
        $this->get("/teach/course-access/{$enrollment($other)}")->assertNotFound();
        $this->get('/admin')->assertForbidden();
        $this->assertFalse($user->can('update', $this->course()));
    }

    public function test_the_teaching_pages_are_closed_to_everyone_else(): void
    {
        foreach ([$this->student(), $this->staff(Role::Instructor), $this->staff(Role::SupportStaff), $this->staff(Role::SuperAdministrator)] as $user) {
            $this->flushSession()->actingAs($user)->get('/teach')->assertForbidden();
        }
    }

    public function test_lectures_are_added_published_ordered_and_deleted(): void
    {
        $this->as($this->instructor($this->course()), 'teach');
        $lectures = $this->lists(LecturesRelationManager::class);
        foreach (['One', 'Two'] as $title) {
            $lectures->callAction(TestAction::make(CreateAction::class)->table(), [
                'title_en' => $title, 'status' => 'draft',
            ])->assertHasNoFormErrors();
        }
        [$one, $two] = Lecture::orderBy('position')->get()->all();
        $this->assertSame('One', $one->title_en);
        $lectures->call('reorderTable', [$two->id, $one->id]);
        $this->assertTrue($two->refresh()->position < $one->refresh()->position);

        $lectures->callAction(TestAction::make(EditAction::class)->table($one), ['status' => 'published', 'available_from' => '2027-01-10 18:00'])->assertHasNoFormErrors();
        $this->assertSame('2027-01-10 16:00:00', $one->refresh()->available_from->toDateTimeString(), 'Typed in Egypt time, stored in UTC.');

        $one->progress()->create(['student_id' => $this->enrolled()->student->id]);
        $lectures = $this->lists(LecturesRelationManager::class)->assertActionHidden(TestAction::make(DeleteAction::class)->table($one));
        $lectures->callAction(TestAction::make(DeleteAction::class)->table($two));
        $this->assertModelMissing($two);
    }

    public function test_only_lectures_of_a_course_taught_in_arabic_need_arabic_titles(): void
    {
        $english = $this->course();
        $arabic = $this->course('civil-law-arabic');
        $this->as($this->instructor($english, $arabic), 'teach');
        $add = fn (Course $course, string $list, array $details) => Livewire::test($list, ['ownerRecord' => $course, 'pageClass' => ManageCourseContent::class])
            ->callAction(TestAction::make(CreateAction::class)->table(), $details);

        $add($arabic, QuizzesRelationManager::class, ['title_en' => 'Quiz 1'])->assertHasFormErrors(['title_ar' => 'required']);
        $add($arabic, LecturesRelationManager::class, ['title_en' => 'One', 'status' => 'draft'])->assertHasFormErrors(['title_ar' => 'required']);

        // A title saved earlier is still there after an unrelated change, and can be emptied.
        $lecture = $this->lecture();
        $edit = fn (array $details) => $this->lists(LecturesRelationManager::class)->callAction(TestAction::make(EditAction::class)->table($lecture), $details)->assertHasNoFormErrors();
        $edit(['title_en' => 'Renamed']);
        $this->assertSame(['Renamed', 'المحاضرة الأولى'], [$lecture->refresh()->title_en, $lecture->title_ar]);
        $edit(['title_ar' => '']);
        $this->assertNull($lecture->refresh()->title_ar);
        app()->setLocale('ar');
        $this->assertSame('Renamed', $lecture->text('title'));
    }

    public function test_a_quiz_is_added_on_the_course_page_and_taken_by_its_students(): void
    {
        $this->as($this->instructor($this->course()), 'teach');
        $lists = $this->lists(QuizzesRelationManager::class)
            ->callAction(TestAction::make(CreateAction::class)->table(), ['title_en' => 'Quiz 1', 'duration_minutes' => 10, 'attempts_allowed' => 2])->assertHasNoFormErrors();
        $quiz = $this->course()->quizzes()->sole();
        $lists->assertRedirect("/teach/exams/$quiz->id/edit#questions");
        $this->assertTrue($quiz->is_quiz && $quiz->release_automatically && $quiz->created_by === auth()->id());
        foreach (['en' => 'Publish the quiz', 'ar' => 'نشر الاختبار القصير'] as $locale => $text) {
            $this->get("/teach/exams/$quiz->id/edit?lang=$locale")->assertOk()->assertSee($text)->assertSee('/teach/content/ai-law"', false);
        }
        $this->get('/teach/content/ai-law?lang=en')->assertSee('Quizzes')->assertDontSee('Sections');
        $exam = $this->exam([QuestionType::TrueFalse]);
        Livewire::test(ListExams::class)->assertCanSeeTableRecords([$exam])->assertCanNotSeeTableRecords([$quiz]);
        $this->lists(QuizzesRelationManager::class)->assertCanSeeTableRecords([$quiz])->assertCanNotSeeTableRecords([$exam]);

        $student = $this->enrolled();
        $this->flushSession()->actingAs($student)->get('/learn/courses/ai-law')->assertDontSee('Quiz 1');
        $quiz->questions()->create(['question_id' => $this->question(QuestionType::MultipleChoice)->id, 'marks' => 2, 'position' => 1]);
        $quiz->publish();
        $this->get('/learn/courses/ai-law')->assertSeeInOrder(['Lectures', 'Quizzes', 'Quiz 1', '10 minutes'])->assertDontSee('Midterm');
        $this->get('/learn/exams')->assertSee('Quiz 1')->assertSee('Midterm');
        $this->get("/learn/exams/$quiz->id")->assertSee('Start the quiz now');
        $this->post("/learn/exams/$quiz->id/start")->assertRedirect();
        $attempt = $quiz->attempts()->sole();
        $this->get("/learn/attempts/$attempt->id")->assertSee('Hand in the quiz');
        $attempt->submit([]);
        $this->get("/learn/attempts/$attempt->id")->assertSee('Not passed')->assertSee('Why it is correct');

        // Staff who look at the course as a student come to the preview, and another instructor to nothing.
        $this->flushSession()->actingAs($this->instructor($this->course()))->get('/learn/courses/ai-law')->assertSee("/learn/exams/$quiz->id/preview", false);
        $this->as($this->instructor($this->course('money-banking')), 'teach');
        $this->get("/teach/exams/$quiz->id/edit")->assertNotFound();
        $this->lists(QuizzesRelationManager::class)->assertForbidden();
    }

    public function test_an_instructor_who_leaves_a_course_can_no_longer_change_it(): void
    {
        $user = $this->as($this->instructor($this->course()), 'teach');
        $lecture = $this->lecture();
        $lists = $this->lists(LecturesRelationManager::class);
        $user->instructor->courses()->detach();
        $this->assertTrue($user->fresh()->cannot('update', $lecture));
        $lists->assertActionHidden(TestAction::make(CreateAction::class)->table());
        $this->postJson("/video-uploads/$lecture->id", ['name' => 'a.mp4', 'size' => 10])->assertForbidden();
    }

    public function test_a_video_is_uploaded_in_pieces_and_put_in_a_lecture(): void
    {
        $this->as($this->instructor($this->course()), 'teach');
        $lecture = $this->lecture();
        $content = $this->mp4(3000);
        $start = fn () => $this->postJson("/video-uploads/$lecture->id", ['name' => 'محاضرة 1.MP4', 'size' => 3000, 'duration' => 61]);
        $id = $start()->assertOk()->assertJson(['received' => 0])->json('id');

        $this->sendPiece($id, 0, substr($content, 0, 1000))->assertOk()->assertJson(['received' => 1000, 'ready' => false]);
        // The same piece again, as after a lost answer: refused, and the server says where to go on.
        $this->sendPiece($id, 0, substr($content, 0, 1000))->assertStatus(409)->assertJson(['received' => 1000]);
        $start()->assertJson(['id' => $id, 'received' => 1000]);
        $use = fn () => $this->lists(LecturesRelationManager::class)->callAction(TestAction::make('video')->table($lecture), ['video_asset_id' => $id]);
        $use()->assertHasFormErrors(['video_asset_id']);

        $this->sendPiece($id, 1000, substr($content, 1000).'too much')->assertStatus(409);
        $this->sendPiece($id, 1000, substr($content, 1000))->assertOk()->assertJson(['received' => 3000, 'ready' => true]);
        $video = VideoAsset::sole();
        $this->assertSame($content, Storage::disk('uploads')->get($video->path));
        $this->assertSame('1:01', $video->length());
        $use()->assertHasNoFormErrors();
        $this->assertSame($id, $lecture->refresh()->video_asset_id);
    }

    public function test_wrong_and_foreign_video_uploads_are_refused(): void
    {
        $this->as($this->instructor($this->course()), 'teach');
        $lecture = $this->lecture();
        $start = fn (array $details = []) => $this->postJson("/video-uploads/$lecture->id", ['name' => 'a.mp4', 'size' => 20, ...$details]);
        $start(['name' => 'a.php'])->assertUnprocessable();
        $start(['size' => VideoAsset::MAX_BYTES + 1])->assertUnprocessable();
        $id = $start()->json('id');
        $this->sendPiece($id, 0, '<?php echo "hello"; ')->assertUnprocessable()->assertJson(['wrong_type' => true]);
        $this->assertDatabaseCount('video_assets', 0);
        $this->assertSame([], Storage::disk('uploads')->allFiles());

        $id = $start()->json('id');
        $this->as($this->instructor($this->course()), 'teach');
        $this->sendPiece($id, 0, 'x')->assertForbidden();
        $this->as($this->enrolled());
        $start()->assertForbidden();

        $this->travel(3)->days();
        VideoAsset::deleteAbandoned();
        $this->assertDatabaseCount('video_assets', 0);
    }

    public function test_a_video_in_use_cannot_be_deleted(): void
    {
        $owner = $this->as($this->staff(Role::SuperAdministrator));
        $make = function (string $name) use ($owner) {
            Storage::disk('uploads')->put("videos/$name", 'x');

            return VideoAsset::create(['title' => $name, 'path' => "videos/$name", 'status' => VideoStatus::Ready, 'size_bytes' => 1, 'uploaded_by' => $owner->id]);
        };
        [$used, $unused] = [$make('used.mp4'), $make('unused.mp4')];
        $this->lecture(['video_asset_id' => $used->id]);
        Livewire::test(ListVideoAssets::class)
            ->assertActionHidden(TestAction::make(DeleteAction::class)->table($used))
            ->callAction(TestAction::make(DeleteAction::class)->table($unused));
        $this->assertSame(['videos/used.mp4'], Storage::disk('uploads')->allFiles());
    }

    public function test_a_material_is_uploaded_changed_and_deleted(): void
    {
        $this->as($this->instructor($this->course()), 'teach');
        $list = $this->lists(MaterialsRelationManager::class);
        $pdf = fn (string $name) => UploadedFile::fake()->createWithContent($name, "%PDF-1.4\n%%EOF");
        $list->callAction(TestAction::make(CreateAction::class)->table(), ['path' => $pdf('Notes.pdf'), 'title_en' => 'Notes'])->assertHasNoFormErrors();
        $material = Material::sole();
        $this->assertSame('Notes.pdf', $material->file_name);
        $this->assertGreaterThan(0, $material->size_bytes);
        Storage::disk('uploads')->assertExists($old = $material->path);

        foreach ([UploadedFile::fake()->createWithContent('page.html', '<script>'), UploadedFile::fake()->create('fake.pdf', 10, 'text/html')] as $bad) {
            $list->callAction(TestAction::make(CreateAction::class)->table(), ['path' => $bad, 'title_en' => 'Bad', 'title_ar' => 'Bad'])->assertHasFormErrors(['path']);
            $list->unmountAction();
        }
        $this->assertDatabaseCount('materials', 1);

        // A path of someone else's file, typed in by hand, is not accepted.
        Storage::disk('uploads')->put('materials/other.pdf', 'x');
        $list->callAction(TestAction::make(CreateAction::class)->table(), ['path' => ['materials/other.pdf'], 'title_en' => 'Stolen', 'title_ar' => 'Stolen'])->assertHasFormErrors(['path']);
        $list->unmountAction();

        $list->callAction(TestAction::make(DeleteAction::class)->table($material));
        $this->assertModelMissing($material);
        Storage::disk('uploads')->assertMissing($old);
    }

    public function test_the_owner_opens_extends_and_stops_a_course_for_a_student(): void
    {
        $this->as($this->staff(Role::SuperAdministrator));
        $this->course()->update(['access_days' => 90]);
        $student = $this->student();
        $give = TestAction::make('giveAccess')->table();
        $list = Livewire::test(EnrollmentsRelationManager::class, ['ownerRecord' => $student->student, 'pageClass' => ViewStudent::class]);
        $list->mountAction($give)->fillForm(['course_id' => $this->course()->id])
            ->assertSchemaStateSet(['ends_on' => Subscription::today()->addDays(89)->toDateString()])
            ->callMountedAction()->assertHasNoFormErrors();
        $this->assertTrue($student->student->canStudy($this->course()));

        $list->callAction($give, ['course_id' => $this->course()->id, 'starts_on' => Subscription::today()->toDateString()])->assertNotified();
        $this->assertDatabaseCount('subscriptions', 1);

        $page = Livewire::test(ViewEnrollment::class, ['record' => Enrollment::sole()->id]);
        $page->callAction('extend', ['ends_on' => Subscription::today()->addDays(10)->toDateString()])->assertHasFormErrors(['ends_on']);
        $page->unmountAction()->callAction('extend', ['ends_on' => Subscription::today()->addDays(120)->toDateString()])->assertHasNoFormErrors();
        $this->assertDatabaseCount('subscriptions', 2);
        $page->callAction('stop');
        $this->assertFalse($student->student->canStudy($this->course()));

        Livewire::test(ListEnrollments::class)->callAction('giveAccess', [
            'student_id' => $this->student()->student->id, 'course_id' => $this->course()->id, 'starts_on' => Subscription::today()->toDateString(), 'ends_on' => null,
        ])->assertHasNoFormErrors();
        $this->assertDatabaseCount('enrollments', 2);
    }

    public function test_a_request_is_answered_by_opening_the_course(): void
    {
        $student = $this->student();
        $request = $student->inquiries()->create(['topic' => 'place-request', 'course_id' => $this->course()->id, 'name' => $student->name, 'email' => $student->email, 'locale' => 'en']);
        $this->as($this->staff(Role::SupportStaff));
        Livewire::test(ViewInquiry::class, ['record' => $request->id])->assertActionHidden('giveAccess');

        $this->as($this->staff(Role::SuperAdministrator));
        Livewire::test(ViewInquiry::class, ['record' => $request->id])->callAction('giveAccess')->assertHasNoFormErrors();
        $this->assertTrue($student->student->canStudy($this->course()));
        $this->assertNotNull($request->refresh()->handled_at);
    }

    public function test_an_instructor_photo_is_uploaded_and_replaced(): void
    {
        $instructor = $this->instructor()->instructor;
        $this->as($this->staff(Role::SuperAdministrator));
        $save = fn () => Livewire::test(EditInstructor::class, ['record' => $instructor->id])
            ->fillForm(['photo_path' => []])->fillForm(['photo_path' => UploadedFile::fake()->image('me.jpg', 600, 600)])->call('save')->assertHasNoFormErrors();
        $save();
        $first = $instructor->refresh()->photo_path;
        $save();
        $this->assertSame([$instructor->refresh()->photo_path], Storage::disk('uploads')->allFiles());
        $this->assertNotSame($first, $instructor->photo_path);
    }
}
