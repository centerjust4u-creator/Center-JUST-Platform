<?php

namespace Tests\Feature;

use App\Enums\CourseLanguage;
use App\Enums\CourseStatus;
use App\Enums\Permission;
use App\Enums\Role;
use App\Enums\Term;
use App\Filament\Pages\ContactDetails;
use App\Filament\Pages\Visitors;
use App\Filament\Resources\AcademicYears\AcademicYearResource;
use App\Filament\Resources\AcademicYears\Pages\ManageAcademicYears;
use App\Filament\Resources\AuditLogs\AuditLogResource;
use App\Filament\Resources\AuditLogs\Pages\ListAuditLogs;
use App\Filament\Resources\CourseContent\CourseContentResource;
use App\Filament\Resources\Courses\CourseResource;
use App\Filament\Resources\Courses\Pages\CreateCourse;
use App\Filament\Resources\Courses\Pages\EditCourse;
use App\Filament\Resources\Courses\Pages\ListCourses;
use App\Filament\Resources\Enrollments\EnrollmentResource;
use App\Filament\Resources\Inquiries\InquiryResource;
use App\Filament\Resources\Inquiries\Pages\ListInquiries;
use App\Filament\Resources\Inquiries\Pages\ViewInquiry;
use App\Filament\Resources\Instructors\InstructorResource;
use App\Filament\Resources\Instructors\Pages\CreateInstructor;
use App\Filament\Resources\Roles\Pages\EditRole;
use App\Filament\Resources\Roles\RoleResource;
use App\Filament\Resources\Staff\Pages\CreateStaff;
use App\Filament\Resources\Staff\Pages\EditStaff;
use App\Filament\Resources\Staff\StaffResource;
use App\Filament\Resources\Students\Pages\CreateStudent;
use App\Filament\Resources\Students\Pages\EditStudent;
use App\Filament\Resources\Students\Pages\ListStudents;
use App\Filament\Resources\Students\Pages\ViewStudent;
use App\Filament\Resources\Students\StudentResource;
use App\Filament\Resources\Subjects\Pages\CreateSubject;
use App\Filament\Resources\Subjects\Pages\EditSubject;
use App\Filament\Resources\Subjects\Pages\ListSubjects;
use App\Filament\Resources\Subjects\RelationManagers\ChaptersRelationManager;
use App\Filament\Resources\Subjects\SubjectResource;
use App\Filament\Resources\VideoAssets\VideoAssetResource;
use App\Filament\Support\Fields;
use App\Models\AcademicYear;
use App\Models\AuditLog;
use App\Models\Chapter;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Inquiry;
use App\Models\Instructor;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Subscription;
use App\Models\Topic;
use App\Models\User;
use App\Notifications\AccountReady;
use App\Notifications\VerifyEmail;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\Testing\TestAction;
use Filament\Forms\Components\Repeater;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Once;
use Livewire\Livewire;
use Spatie\Permission\Models\Role as RoleModel;
use Tests\TestCase;

class AdministrationTest extends TestCase
{
    private function owner(): User
    {
        $owner = $this->staff(Role::SuperAdministrator);
        $this->actingAs($owner);

        return $owner;
    }

    private function request(?User $student = null): Inquiry
    {
        $student ??= $this->student();

        return $student->inquiries()->create([
            'topic' => 'place-request', 'course_id' => Course::firstWhere('slug', 'ai-law')->id,
            'name' => $student->name, 'email' => $student->email, 'phone' => $student->phone,
            'message' => "First line\n<b>Second</b>", 'locale' => 'en',
        ]);
    }

    public function test_the_subjects_and_courses_pages_begin_with_the_total_of_all_courses(): void
    {
        $this->owner();
        Course::first()->update(['status' => CourseStatus::Archived]);
        $total = Course::count();

        foreach ([SubjectResource::getUrl(), CourseResource::getUrl()] as $page) {
            $this->get($page)->assertOk()
                ->assertSeeInOrder(['Total courses', '<strong>'.$total.'</strong>', 'fi-ta-table'], false);
        }
        Course::first()->delete();
        $this->get(SubjectResource::getUrl())->assertSee('<strong>'.($total - 1).'</strong>', false);
    }

    /** @return array<string, string> */
    private function pages(): array
    {
        $request = $this->request();
        $instructor = Instructor::create(['name_en' => 'Test Instructor', 'name_ar' => 'محاضر تجريبي']);

        return [
            'dashboard' => '/admin',
            'requests' => InquiryResource::getUrl(),
            'request' => InquiryResource::getUrl('view', ['record' => $request]),
            'students' => StudentResource::getUrl(),
            'student' => StudentResource::getUrl('view', ['record' => $request->user->student]),
            'new student' => StudentResource::getUrl('create'),
            'change student' => StudentResource::getUrl('edit', ['record' => $request->user->student]),
            'years' => AcademicYearResource::getUrl(),
            'subjects' => SubjectResource::getUrl(),
            'new subject' => SubjectResource::getUrl('create'),
            'change subject' => SubjectResource::getUrl('edit', ['record' => Subject::first()]),
            'courses' => CourseResource::getUrl(),
            'new course' => CourseResource::getUrl('create'),
            'change course' => CourseResource::getUrl('edit', ['record' => Course::first()]),
            'content' => CourseContentResource::getUrl(),
            'course content' => CourseContentResource::getUrl('view', ['record' => Course::first()]),
            'videos' => VideoAssetResource::getUrl(),
            'course access' => EnrollmentResource::getUrl(),
            'one access' => EnrollmentResource::getUrl('view', ['record' => Enrollment::give($request->user->student, Course::first(), Subscription::today(), null, $request->user)]),
            'instructors' => InstructorResource::getUrl(),
            'new instructor' => InstructorResource::getUrl('create'),
            'change instructor' => InstructorResource::getUrl('edit', ['record' => $instructor]),
            'staff' => StaffResource::getUrl(),
            'new staff' => StaffResource::getUrl('create'),
            'change staff' => StaffResource::getUrl('edit', ['record' => $this->staff(Role::SupportStaff)]),
            'roles' => RoleResource::getUrl(),
            'change role' => RoleResource::getUrl('edit', ['record' => RoleModel::findByName(Role::Instructor->value)]),
            'contact details' => ContactDetails::getUrl(),
            'activity' => AuditLogResource::getUrl(),
            'visitors' => Visitors::getUrl(),
        ];
    }

    public function test_every_page_opens_for_the_owner_in_both_languages(): void
    {
        $pages = $this->pages();
        $this->owner();
        foreach ($pages as $name => $url) {
            $this->assertSame(200, $this->get($url.'?lang=en')->assertSee('dir="ltr"', false)->status(), $name);
            $this->assertSame(200, $this->get($url.'?lang=ar')->assertSee('dir="rtl"', false)->assertSee('الطلاب والطلبات')->status(), $name);
        }
    }

    public function test_each_role_opens_only_its_own_pages(): void
    {
        $pages = $this->pages();
        $teaching = ['dashboard', 'years', 'subjects', 'new subject', 'change subject', 'courses', 'new course', 'change course', 'content', 'course content', 'videos'];
        $allowed = [
            Role::AcademicAdministrator->value => $teaching,
            Role::SupportStaff->value => ['dashboard', 'requests', 'request', 'students', 'student', 'course access', 'one access'],
            Role::Instructor->value => [],
            Role::FinancialStaff->value => ['dashboard'],
        ];
        foreach ($allowed as $role => $names) {
            $this->flushSession()->actingAs($this->staff(Role::from($role)));
            foreach ($pages as $name => $url) {
                // 404 is a refusal too: the page looks as if it did not exist.
                $this->assertContains($this->get($url)->status(), in_array($name, $names, true) ? [200] : [403, 404], "$role / $name");
            }
        }
        $this->flushSession()->actingAs($this->student());
        foreach ($pages as $name => $url) {
            $this->get($url)->assertForbidden();
        }
    }

    public function test_visitors_unconfirmed_and_deactivated_staff_stay_out(): void
    {
        $this->get('/admin')->assertRedirect('/login');
        $user = $this->staff(Role::SuperAdministrator);
        $user->forceFill(['email_verified_at' => null])->save();
        $this->actingAs($user)->get('/admin')->assertRedirect('/email/verify');
        $user->forceFill(['email_verified_at' => now(), 'deactivated_at' => now()])->save();
        $this->get('/admin')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_a_student_at_the_door_can_change_to_another_account(): void
    {
        $student = $this->student();
        $this->actingAs($student)->get('/admin')->assertForbidden()->assertSee($student->email)->assertSee('Use another account');
        $this->post('/switch-account')->assertRedirect('/login');
        $this->assertGuest();
        $this->post('/login', ['email' => $this->staff(Role::SuperAdministrator)->email, 'password' => 'correct-password'])->assertRedirect('/admin');
    }

    public function test_staff_go_to_the_administration_pages_after_signing_in(): void
    {
        $this->post('/login', ['email' => $this->staff(Role::SupportStaff)->email, 'password' => 'correct-password'])->assertRedirect('/admin');
        $this->get('/account')->assertSee('Open the administration pages');
        $this->post('/logout');
        $this->post('/login', ['email' => $this->staff(Role::Instructor)->email, 'password' => 'correct-password'])->assertRedirect('/account');
        $this->get('/account')->assertDontSee('Open the administration pages');
    }

    public function test_only_the_administration_pages_allow_inline_scripts(): void
    {
        config(['app.debug' => false]);
        $this->assertStringNotContainsString('unsafe', $this->get('/login')->headers->get('Content-Security-Policy'));
        $this->owner();
        $response = $this->get('/admin')->assertDontSee('ui-avatars.com')->assertDontSee('fonts.bunny.net');
        $this->assertStringContainsString("script-src 'self' 'unsafe-inline'", $response->headers->get('Content-Security-Policy'));
    }

    public function test_a_request_is_read_noted_and_answered(): void
    {
        $student = $this->student();
        $request = $this->request($student);
        $support = $this->staff(Role::SupportStaff);
        $this->actingAs($support);

        Livewire::test(ListInquiries::class)->assertCanSeeTableRecords([$request]);
        Livewire::test(ViewInquiry::class, ['record' => $request->id])
            ->assertSee('First line<br />', false)->assertDontSee('<b>Second</b>', false)
            ->callAction('note', ['staff_note' => 'Called on Sunday'])
            ->callAction('answered')
            ->assertActionHidden('answered');

        $request->refresh();
        $this->assertSame('Called on Sunday', $request->staff_note);
        $this->assertTrue($request->handler->is($support));
        $this->actingAs($student)->get('/account')->assertSee('Answered')->assertDontSee('Called on Sunday');

        $this->actingAs($support);
        Livewire::test(ViewInquiry::class, ['record' => $request->id])->callAction('waiting');
        $this->assertNull($request->refresh()->handled_at);

        Livewire::test(ListInquiries::class)->selectTableRecords([$request->id])
            ->callAction(TestAction::make('markAnswered')->table()->bulk());
        $this->assertNotNull($request->refresh()->handled_at);
    }

    public function test_whatsapp_links_use_the_country_code(): void
    {
        $this->assertSame('https://wa.me/201012345678', Fields::whatsappUrl('010 1234 5678'));
        $this->assertSame('https://wa.me/201012345678', Fields::whatsappUrl('+20 101 234 5678'));
        $this->assertSame('https://wa.me/966500000000', Fields::whatsappUrl('00966500000000'));
        $this->assertNull(Fields::whatsappUrl(null));
    }

    public function test_academic_years_are_added_renamed_reordered_and_archived(): void
    {
        $this->owner();
        Livewire::test(ManageAcademicYears::class)
            ->callAction(CreateAction::class, ['name_en' => 'Diploma', 'name_ar' => 'دبلوم', 'is_active' => true])->assertHasNoActionErrors();
        $year = AcademicYear::firstWhere('slug', 'diploma');
        $this->assertSame(5, $year->position);
        $this->get('/programs')->assertSee('Diploma');

        Livewire::test(ManageAcademicYears::class)
            ->callAction(TestAction::make(EditAction::class)->table($year), ['name_en' => 'Diploma in Law', 'is_active' => false])->assertHasNoActionErrors();
        $this->assertSame('diploma', $year->refresh()->slug);
        $this->get('/programs')->assertDontSee('Diploma');

        $order = AcademicYear::orderByDesc('position')->pluck('id')->all();
        Livewire::test(ManageAcademicYears::class)->call('reorderTable', $order);
        $this->assertSame($order, AcademicYear::orderBy('position')->pluck('id')->all());
    }

    public function test_arabic_subjects_keep_their_arabic_name_in_the_english_administration(): void
    {
        $this->owner();
        $this->assertSame([22, 26], [Subject::where('language', CourseLanguage::English)->count(), Subject::where('language', CourseLanguage::Arabic)->count()]);
        $labour = Subject::firstWhere('slug', 'labour-law-arabic');
        Livewire::test(ListSubjects::class)->filterTable('language', CourseLanguage::Arabic->value)
            ->assertSee('قانون العمل')->assertDontSee('Labour Law')->searchTable('Labour')->assertCanSeeTableRecords([$labour]);
        Livewire::test(ListSubjects::class)->filterTable('language', CourseLanguage::English->value)->assertSee('Maritime Law')->assertDontSee('قانون العمل');
        Livewire::test(EditSubject::class, ['record' => $labour->getKey()])->assertFormSet(['language' => CourseLanguage::Arabic, 'name_en' => 'Labour Law'])->assertSee('Edit قانون العمل');
        $this->get(CourseResource::getUrl('edit', ['record' => Course::firstWhere('slug', 'labour-law-arabic')]))->assertSee('قانون العمل');
        $this->assertSame('Labour Law', $labour->name_en);

        // The subject follows its courses.
        $subject = Subject::firstWhere('slug', 'economics');
        Course::firstWhere('slug', 'economics')->update(['language' => CourseLanguage::Arabic]);
        $this->assertSame('الاقتصاد', $subject->refresh()->text('name'));
        Course::firstWhere('slug', 'economics')->update(['language' => CourseLanguage::English]);
        $this->assertSame('Economics', $subject->refresh()->text('name'));
    }

    public function test_subjects_chapters_and_topics(): void
    {
        $this->owner();
        $years = AcademicYear::orderBy('position')->limit(2)->pluck('id')->all();
        Livewire::test(CreateSubject::class)->fillForm(['name_en' => 'Criminal Law', 'name_ar' => 'القانون الجنائي'])
            ->call('create')->assertHasFormErrors(['academicYears' => 'required']);
        Livewire::test(CreateSubject::class)->fillForm(['name_en' => 'Criminal Law', 'name_ar' => 'القانون الجنائي', 'academicYears' => $years])
            ->call('create')->assertHasNoFormErrors();
        $subject = Subject::firstWhere('slug', 'criminal-law');
        $this->assertCount(2, $subject->academicYears);

        $undo = Repeater::fake();
        $manager = ['ownerRecord' => $subject, 'pageClass' => EditSubject::class];
        Livewire::test(ChaptersRelationManager::class, $manager)->callAction(TestAction::make(CreateAction::class)->table(), [
            'name_en' => 'Theft', 'name_ar' => 'السرقة',
            'topics' => [['name_en' => 'Intent', 'name_ar' => 'القصد'], ['name_en' => 'Penalty', 'name_ar' => 'العقوبة']],
        ])->assertHasNoActionErrors();
        $undo();
        $chapter = $subject->chapters()->sole();
        $this->assertSame(['Intent', 'Penalty'], $chapter->topics->pluck('name_en')->all());

        Livewire::test(ChaptersRelationManager::class, $manager)->callAction(TestAction::make(DeleteAction::class)->table($chapter));
        $this->assertSame([0, 0], [Chapter::count(), Topic::count()]);
        $this->assertDatabaseHas(AuditLog::class, ['action' => 'deleted', 'subject_type' => 'Chapter']);
    }

    public function test_a_course_is_created_published_and_shown_on_the_website(): void
    {
        $this->owner();
        $subject = Subject::firstWhere('slug', 'ai-law');
        $instructor = Instructor::create(['name_en' => 'Test Instructor', 'name_ar' => 'محاضر تجريبي']);
        $form = [
            'title_en' => 'AI & Law: revision', 'academic_year_id' => $subject->academicYears->first()->id,
            'subject_id' => $subject->id, 'instructors' => [$instructor->id], 'price_egp' => 1200,
            'starts_on' => '2027-02-01', 'ends_on' => '2027-01-01', 'status' => CourseStatus::Draft, 'is_enrollment_open' => true,
        ];
        Livewire::test(CreateCourse::class)->fillForm($form)->call('create')->assertHasFormErrors(['ends_on']);
        Livewire::test(CreateCourse::class)->fillForm([...$form, 'ends_on' => '2027-05-01'])->call('create')->assertHasNoFormErrors();
        $course = Course::firstWhere('title_en', 'AI & Law: revision');
        $this->assertNull($course->title_ar);
        $this->assertSame('ai-law-revision', $course->slug);
        $this->assertSame('2027-02-01', $course->starts_on->toDateString());
        $this->assertDatabaseHas(AuditLog::class, ['action' => 'instructor-assigned', 'subject_id' => $course->id]);
        $this->get('/courses')->assertDontSee('ai-law-revision');

        Livewire::test(EditCourse::class, ['record' => $course->slug])->fillForm(['status' => CourseStatus::Published])->call('save')->assertHasNoFormErrors();
        $this->get('/courses/ai-law-revision')->assertSee('1,200 EGP')->assertSee('Test Instructor')->assertSee('1 February 2027');
    }

    public function test_an_instructor_needs_no_arabic_name(): void
    {
        $this->owner();
        Livewire::test(CreateInstructor::class)->fillForm(['name_en' => 'English Only', 'is_published' => true])->call('create')->assertHasNoFormErrors();
        $this->assertNull(Instructor::firstWhere('name_en', 'English Only')->name_ar);
        $this->get('/instructors?lang=ar')->assertOk()->assertSee('English Only');
    }

    public function test_only_a_subject_taught_in_arabic_needs_arabic_names(): void
    {
        $this->owner();
        $form = ['name_en' => 'Space Law', 'academicYears' => [AcademicYear::firstWhere('slug', 'fourth-year')->id]];
        Livewire::test(CreateSubject::class)->fillForm([...$form, 'language' => CourseLanguage::Arabic])->call('create')->assertHasFormErrors(['name_ar' => 'required']);
        Livewire::test(CreateSubject::class)->fillForm($form)->call('create')->assertHasNoFormErrors();
        $subject = Subject::firstWhere('slug', 'space-law');
        $this->assertNull($subject->name_ar);

        $chapter = ['name_en' => 'Orbits', 'topics' => [['name_en' => 'Satellites']]];
        $add = fn (Subject $subject) => Livewire::test(ChaptersRelationManager::class, ['ownerRecord' => $subject, 'pageClass' => EditSubject::class])
            ->callAction(TestAction::make(CreateAction::class)->table(), $chapter);
        $add($subject)->assertHasNoFormErrors();
        $this->assertSame([null, null], [$subject->chapters()->sole()->name_ar, $subject->topics()->sole()->name_ar]);
        $add(Subject::firstWhere('slug', 'labour-law-arabic'))->assertHasFormErrors(['name_ar' => 'required']);

        app()->setLocale('ar');
        $this->assertSame('Space Law', $subject->text('name'));
        Livewire::test(ChaptersRelationManager::class, ['ownerRecord' => $subject, 'pageClass' => EditSubject::class])->assertSee('Orbits')->assertSee('Satellites');
    }

    public function test_only_a_course_taught_in_arabic_needs_an_arabic_title(): void
    {
        $this->owner();
        $subject = Subject::firstWhere('slug', 'ai-law');
        $form = ['title_en' => 'Revision', 'academic_year_id' => $subject->academicYears->first()->id, 'subject_id' => $subject->id];
        Livewire::test(CreateCourse::class)->assertFormFieldHidden('title_ar')
            ->fillForm([...$form, 'language' => CourseLanguage::Arabic])->assertFormFieldVisible('title_ar')
            ->call('create')->assertHasFormErrors(['title_ar' => 'required'])
            ->fillForm(['title_ar' => 'مراجعة'])->call('create')->assertHasNoFormErrors();
        $this->assertSame('مراجعة', Course::firstWhere('slug', 'revision')->title_ar);
        Livewire::test(CreateCourse::class)->fillForm($form)->call('create')->assertHasNoFormErrors();
        $course = Course::firstWhere('slug', 'revision-2');
        Livewire::test(EditCourse::class, ['record' => $course->slug])->assertFormFieldHidden('title_ar');

        // An Arabic title saved earlier stays, and can be emptied.
        $saved = $this->course();
        $old = $saved->title_ar;
        $edit = fn () => Livewire::test(EditCourse::class, ['record' => $saved->slug])->assertFormFieldVisible('title_ar');
        $edit()->fillForm(['price_egp' => 900])->call('save')->assertHasNoFormErrors();
        $this->assertSame($old, $saved->refresh()->title_ar);
        $edit()->fillForm(['title_ar' => ''])->call('save')->assertHasNoFormErrors();
        $this->assertNull($saved->refresh()->title_ar);

        $course->update(['status' => CourseStatus::Published]);
        $this->withSession(['locale' => 'ar'])->get('/courses/revision-2')->assertOk()->assertSee('Revision');
    }

    public function test_a_course_cannot_have_a_subject_of_another_year(): void
    {
        $this->owner();
        $course = Course::firstWhere('slug', 'ai-law');
        $other = Subject::firstWhere('slug', 'criminology');
        Livewire::test(EditCourse::class, ['record' => $course->slug])->set('data.subject_id', $other->id)->call('save')->assertHasFormErrors(['subject_id']);
        Livewire::test(EditCourse::class, ['record' => $course->slug])
            ->set('data.academic_year_id', AcademicYear::firstWhere('slug', 'fourth-year')->id)->assertFormSet(['subject_id' => null]);
    }

    public function test_the_owner_puts_courses_in_a_term(): void
    {
        $this->owner();
        $course = Course::firstWhere('slug', 'ai-law');
        Livewire::test(EditCourse::class, ['record' => $course->slug])->fillForm(['term' => Term::First])->call('save')->assertHasNoFormErrors();
        $this->assertSame(Term::First, $course->refresh()->term);

        $others = Course::whereKeyNot($course->id)->where('language', CourseLanguage::English)->get();
        Livewire::test(ListCourses::class)->callTableBulkAction('secondTerm', $others)
            ->filterTable('term', Term::Second->value)->assertCanSeeTableRecords($others)->assertCanNotSeeTableRecords([$course]);
        $this->assertSame(22, Course::where(['term' => Term::Second, 'language' => CourseLanguage::English])->count());
    }

    public function test_the_owner_chooses_the_language_of_a_course(): void
    {
        $this->owner();
        $course = $this->course();
        Livewire::test(EditCourse::class, ['record' => $course->slug])->assertFormSet(['language' => CourseLanguage::English])
            ->fillForm(['language' => CourseLanguage::Arabic])->call('save')->assertHasNoFormErrors();
        $this->assertSame(CourseLanguage::Arabic, $course->refresh()->language);

        $others = Course::where('language', CourseLanguage::English)->get();
        Livewire::test(ListCourses::class)->filterTable('language', CourseLanguage::Arabic->value)->assertCanSeeTableRecords([$course])->assertCanNotSeeTableRecords($others);
        Livewire::test(ListCourses::class)->callTableBulkAction('englishCourses', [$course]);
        $this->assertSame(23, Course::where('language', CourseLanguage::English)->count());
    }

    public function test_bulk_changes_and_the_incomplete_filter(): void
    {
        $this->owner();
        $courses = Course::limit(2)->get();
        $courses[0]->update(['price_egp' => 100, 'starts_on' => '2027-02-01']);
        $courses[0]->instructors()->attach(Instructor::create(['name_en' => 'A', 'name_ar' => 'أ']));
        Livewire::test(ListCourses::class)->filterTable('incomplete')
            ->assertCanNotSeeTableRecords([$courses[0]])->assertCanSeeTableRecords([$courses[1]]);
        Livewire::test(ListCourses::class)->selectTableRecords($courses->modelKeys())->callAction(TestAction::make('archive')->table()->bulk());
        $this->assertSame(2, Course::where('status', CourseStatus::Archived)->count());
    }

    public function test_an_instructor_profile_is_linked_to_a_sign_in(): void
    {
        $user = $this->staff(Role::Instructor);
        $support = $this->staff(Role::SupportStaff);
        $this->owner();
        $course = Course::firstWhere('slug', 'ai-law');
        $form = ['name_en' => 'Test Instructor', 'name_ar' => 'محاضر تجريبي', 'is_published' => true, 'courses' => [$course->id]];
        Livewire::test(CreateInstructor::class)->fillForm([...$form, 'user_id' => $support->id])->call('create')->assertHasFormErrors(['user_id']);
        Livewire::test(CreateInstructor::class)->fillForm([...$form, 'user_id' => $user->id])->call('create')->assertHasNoFormErrors();
        $this->assertTrue($user->refresh()->can('manageContent', $course));
        $this->get('/instructors')->assertSee('Test Instructor');
    }

    public function test_staff_are_invited_and_choose_their_own_password(): void
    {
        Notification::fake();
        $this->owner();
        $form = ['name' => 'New Person', 'email' => ' New@Example.com ', 'phone' => '٠١٠١٢٣٤٥٦٧٨', 'locale' => 'ar', 'roles' => ['support-staff']];
        Livewire::test(CreateStaff::class)->fillForm([...$form, 'roles' => ['student']])->call('create')->assertHasFormErrors(['roles.0']);
        Livewire::test(CreateStaff::class)->fillForm($form)->call('create')->assertHasNoFormErrors();
        $user = User::firstWhere('email', 'new@example.com');
        $this->assertSame('01012345678', $user->phone);
        $this->assertTrue($user->hasExactRoles([Role::SupportStaff]));
        Livewire::test(CreateStaff::class)->fillForm($form)->call('create')->assertHasFormErrors(['email' => 'unique']);

        auth()->logout();
        Notification::assertSentTo($user, AccountReady::class, function (AccountReady $mail) use ($user) {
            app()->setLocale('ar');
            $this->assertSame('حسابك في CENTER JUST جاهز', $mail->toMail($user)->subject);
            $this->post('/reset-password', [
                'token' => $mail->token, 'email' => $user->email,
                'password' => 'my-own-password', 'password_confirmation' => 'my-own-password',
            ])->assertRedirect('/login');

            return true;
        });
        $this->assertTrue($user->refresh()->hasVerifiedEmail());
        $this->post('/login', ['email' => $user->email, 'password' => 'my-own-password'])->assertRedirect('/admin');
    }

    public function test_roles_change_but_nobody_locks_themselves_out(): void
    {
        $owner = $this->owner();
        $other = $this->staff(Role::SupportStaff);
        Livewire::test(EditStaff::class, ['record' => $other->id])->assertFormSet(['roles' => ['support-staff']])
            ->fillForm(['roles' => ['financial-staff']])->call('save')->assertHasNoFormErrors();
        $this->assertTrue($other->refresh()->hasExactRoles([Role::FinancialStaff]));

        Livewire::test(EditStaff::class, ['record' => $owner->id])->assertActionHidden('activation')
            ->set('data.roles', ['support-staff'])->call('save');
        $this->assertTrue($owner->refresh()->hasExactRoles([Role::SuperAdministrator]));

        Livewire::test(EditStaff::class, ['record' => $other->id])->callAction('activation');
        $this->assertNotNull($other->refresh()->deactivated_at);
        Livewire::test(EditStaff::class, ['record' => $other->id])->callAction('activation');
        $this->assertNull($other->refresh()->deactivated_at);
    }

    public function test_role_permissions_change_and_dangerous_ones_cannot_be_given(): void
    {
        $support = $this->staff(Role::SupportStaff);
        $this->owner();
        $role = RoleModel::findByName(Role::SupportStaff->value);
        Livewire::test(EditRole::class, ['record' => $role->id])
            ->fillForm(['permissions' => [Permission::ManageUsers->value]])->call('save')->assertHasFormErrors(['permissions.0']);
        Livewire::test(EditRole::class, ['record' => $role->id])
            ->fillForm(['permissions' => [Permission::ViewStudents->value, Permission::ManageCourses->value]])->call('save')->assertHasNoFormErrors();
        $support = $support->fresh();
        $this->assertTrue($support->can(Permission::ManageCourses));
        $this->assertFalse($support->can(Permission::ManageSupport));
        $entry = AuditLog::where('action', 'permissions-changed')->sole();
        $this->assertSame(['manage-support'], $entry->changes['permissions-removed']);

        $super = RoleModel::findByName(Role::SuperAdministrator->value);
        $this->get(RoleResource::getUrl('edit', ['record' => $super]))->assertNotFound();
    }

    public function test_students_are_added_changed_and_deactivated(): void
    {
        Notification::fake();
        $this->owner();
        $year = AcademicYear::firstWhere('slug', 'first-year');
        Livewire::test(CreateStudent::class)->fillForm([
            'name' => 'New Student', 'email' => 'new@example.com', 'phone' => '01012345678', 'locale' => 'en', 'academic_year_id' => $year->id,
        ])->call('create')->assertHasNoFormErrors();
        $student = Student::sole();
        $this->assertTrue($student->user->hasExactRoles([Role::Student]));
        Notification::assertSentTo($student->user, AccountReady::class);

        $student->user->markEmailAsVerified();
        Livewire::test(EditStudent::class, ['record' => $student->id])->assertFormSet(['name' => 'New Student'])
            ->fillForm(['email' => 'correct@example.com'])->call('save')->assertHasNoFormErrors();
        $user = $student->user->fresh();
        $this->assertSame('correct@example.com', $user->email);
        $this->assertFalse($user->hasVerifiedEmail());
        Notification::assertSentTo($user, VerifyEmail::class);

        Livewire::test(ListStudents::class)->searchTable('correct@')->assertCanSeeTableRecords([$student])
            ->searchTable('nobody')->assertCanNotSeeTableRecords([$student]);
        Livewire::test(ViewStudent::class, ['record' => $student->id])->callAction('activation');
        $this->assertNotNull($user->fresh()->deactivated_at);
    }

    public function test_support_staff_see_students_but_cannot_change_them(): void
    {
        $student = $this->student()->student;
        $this->actingAs($this->staff(Role::SupportStaff));
        Livewire::test(ViewStudent::class, ['record' => $student->id])->assertOk()
            ->assertActionHidden('activation')->assertActionHidden('invitation')->assertActionHidden('edit');
        Livewire::test(EditStudent::class, ['record' => $student->id])->assertForbidden();
    }

    public function test_contact_details_change_on_the_website(): void
    {
        $this->owner();
        Livewire::test(ContactDetails::class)->fillForm(['contact_email' => 'new@example.com', 'whatsapp' => '01012345678'])
            ->call('save')->assertHasFormErrors(['whatsapp']);
        Livewire::test(ContactDetails::class)->fillForm(['contact_email' => 'new@example.com', 'whatsapp' => '+٢٠ 101 234 5678'])
            ->call('save')->assertHasNoFormErrors();
        $this->get('/contact')->assertSee('new@example.com')->assertSee('https://wa.me/201012345678');
    }

    public function test_social_media_links_appear_once_the_owner_adds_them(): void
    {
        $this->get('/')->assertDontSee('Follow us')->assertDontSee('facebook.com');
        $this->owner();
        $wrong = [
            'facebook_page' => 'https://www.facebook.com/groups/centerjust',
            'facebook_group' => 'https://www.facebook.com/centerjust',
            'youtube' => 'https://www.youtube.com/',
            'instagram' => 'https://instagram.com.example.com/centerjust',
            'tiktok' => 'javascript:alert(1)//tiktok.com/x',
            'telegram' => 'centerjust',
        ];
        Livewire::test(ContactDetails::class)->fillForm($wrong)->call('save')->assertHasFormErrors(array_keys($wrong));

        Livewire::test(ContactDetails::class)->fillForm([
            'facebook_page' => 'www.facebook.com/profile.php?id=1000&sk=about',
            'facebook_group' => ' http://facebook.com/groups/قانون ',
            'youtube' => 'https://youtube.com/@centerjust?si=abc',
        ])->call('save')->assertHasNoFormErrors();
        foreach (['/', '/contact'] as $page) {
            Once::flush();
            $this->get($page)->assertSeeInOrder(['Follow us', 'Facebook page', 'Facebook group', 'YouTube'])
                ->assertSee('href="https://www.facebook.com/profile.php?id=1000&amp;sk=about"', false)
                ->assertSee('href="https://facebook.com/groups/%D9%82%D8%A7%D9%86%D9%88%D9%86"', false)
                ->assertSee('href="https://youtube.com/@centerjust?si=abc"', false)
                ->assertDontSee('Instagram')->assertDontSee('Telegram');
        }

        Livewire::test(ContactDetails::class)->fillForm(['youtube' => ''])->call('save')->assertHasNoFormErrors();
        Once::flush();
        $this->get('/')->assertSee('Facebook page')->assertDontSee('YouTube');
    }

    public function test_the_slogan_under_the_logo_can_be_changed_and_hidden(): void
    {
        $this->get('/')->assertSee('The Center You Can Trust');
        $this->get('/login?lang=ar')->assertSee('المركز الجدير بثقتك');
        $this->owner();
        Livewire::test(ContactDetails::class)->assertSchemaStateSet(['slogan_en' => 'The Center You Can Trust'])
            ->fillForm(['slogan_en' => str_repeat('a', 46)])->call('save')->assertHasFormErrors(['slogan_en']);
        Livewire::test(ContactDetails::class)->fillForm(['slogan_en' => 'A new slogan', 'slogan_ar' => ''])
            ->call('save')->assertHasNoFormErrors();
        Once::flush();
        $this->get('/?lang=ar')->assertSee('A new slogan')->assertDontSee('المركز الجدير بثقتك');
        Livewire::test(ContactDetails::class)->fillForm(['slogan_en' => '', 'slogan_ar' => ''])->call('save');
        Once::flush();
        $this->get('/?lang=en')->assertDontSee('class="slogan"', false);
    }

    public function test_the_activity_record_reads_as_plain_words(): void
    {
        $owner = $this->owner();
        $course = Course::firstWhere('slug', 'ai-law');
        $course->update(['is_enrollment_open' => false]);
        $entry = AuditLog::where(['action' => 'updated', 'subject_id' => $course->id])->sole();
        Livewire::test(ListAuditLogs::class)->assertCanSeeTableRecords([$entry])
            ->mountAction(TestAction::make('view')->table($entry))
            ->assertMountedActionModalSee([$owner->name, 'Course: AI & Law', 'Registration is open']);
        $this->assertFalse(AuditLogResource::hasPage('create'));
    }
}
