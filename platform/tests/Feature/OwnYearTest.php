<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Filament\Resources\Students\Pages\ListStudents;
use App\Models\AcademicYear;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Inquiry;
use App\Models\Setting;
use App\Models\Subscription;
use App\Models\User;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** A signed-in student sees only the courses of their own academic year. */
class OwnYearTest extends TestCase
{
    private function studentOf(string $year): User
    {
        $user = $this->student();
        $user->student->update(['academic_year_id' => AcademicYear::firstWhere('slug', $year)->id]);

        return $user->refresh();
    }

    public static function years(): array
    {
        return [['first-year'], ['second-year'], ['third-year'], ['fourth-year']];
    }

    #[DataProvider('years')]
    public function test_every_page_shows_only_the_courses_of_the_students_year(string $year): void
    {
        Course::query()->update(['is_featured' => true]);
        $this->actingAs($this->studentOf($year));
        [$own, $others] = Course::with('academicYear')->get()->partition(fn ($course) => $course->academicYear->slug === $year);
        $this->assertNotEmpty($own);
        $other = $others->first()->academicYear->slug;

        foreach (['/', '/programs', '/courses', "/courses?year=$other", '/courses?term=second&language=arabic', '/instructors', '/contact', "/contact?year=$other", '/account', '/learn', '/learn/courses'] as $page) {
            $html = $this->get($page)->assertOk()->getContent();
            foreach ($others as $course) {
                $this->assertStringNotContainsString('/courses/'.$course->slug.'"', $html, $page);
                $this->assertStringNotContainsString($course->id, $html, $page);
            }
        }
        $page = $this->get('/courses')->assertSee('Total courses: <strong>'.$own->count().'</strong>', false)->assertDontSee('All years');
        foreach ($own as $course) {
            $page->assertSee('/courses/'.$course->slug.'"', false);
            $this->get('/courses/'.$course->slug)->assertOk();
        }
    }

    public function test_visitors_and_staff_still_see_every_year(): void
    {
        $everything = fn () => $this->get('/courses')->assertSee('Total courses: <strong>'.Course::count().'</strong>', false)->assertSee('All years');
        $everything();
        $this->get('/courses/economics')->assertOk();
        foreach ([Role::SuperAdministrator, Role::Instructor, Role::SupportStaff] as $role) {
            $this->actingAs($this->staff($role));
            $everything();
            $this->get('/courses/economics')->assertOk();
        }
    }

    public function test_a_course_of_another_year_cannot_be_opened_or_joined(): void
    {
        Setting::updateOrCreate(['key' => 'instapay_name'], ['value' => 'Test Account']);
        Setting::updateOrCreate(['key' => 'instapay_address'], ['value' => 'test@instapay']);
        $course = $this->course('economics');
        $course->update(['price_egp' => 1500]);
        $student = $this->studentOf('second-year');
        $this->actingAs($student);

        foreach (['/courses/economics', '/learn/join/economics', '/account?course=economics'] as $address) {
            $this->get($address)->assertRedirect('/courses');
            $this->get('/courses')->assertSee('That course is for another academic year.');
        }
        $this->post('/learn/join/economics', ['price' => '1500', 'reference' => '123456789012'])->assertRedirect('/courses');
        $this->assertSame(0, $student->student->payments()->count());
        $this->post('/account/course-requests', ['course_id' => $course->id])->assertSessionHasErrorsIn('place', 'course_id');
        $this->assertSame(0, Inquiry::count());

        // An unpublished course still looks as if it did not exist.
        $course->update(['status' => 'draft']);
        $this->get('/courses/economics')->assertNotFound();
    }

    public function test_a_course_chosen_before_signing_in_is_dropped_when_it_is_for_another_year(): void
    {
        $this->get('/register?course=economics')->assertOk();
        $student = $this->studentOf('second-year');
        $this->post('/login', ['email' => $student->email, 'password' => 'correct-password'])->assertRedirect('/account');
        $this->get('/account')->assertRedirect('/courses');
        $this->get('/account')->assertOk();
    }

    public function test_a_student_keeps_a_course_of_another_year_that_the_center_opened(): void
    {
        $student = $this->studentOf('second-year');
        Enrollment::give($student->student, $this->course('economics'), Subscription::today(), null, $student);
        $this->actingAs($student);
        $this->get('/learn/courses')->assertSee('/learn/courses/economics', false);
        $this->get('/learn/courses/economics')->assertOk();
        $this->get('/courses/economics')->assertOk();
        $this->get('/courses')->assertDontSee('/courses/economics"', false);
    }

    public function test_the_center_moves_many_students_to_another_year(): void
    {
        [$a, $b, $c] = [$this->studentOf('first-year'), $this->studentOf('first-year'), $this->studentOf('first-year')];
        $second = AcademicYear::firstWhere('slug', 'second-year');
        $this->actingAs($this->staff(Role::SuperAdministrator));
        Livewire::test(ListStudents::class)->callTableBulkAction('changeYear', [$a->student, $b->student], ['academic_year_id' => $second->id])->assertHasNoFormErrors();
        $this->assertTrue($a->student->refresh()->academicYear->is($second));
        $this->assertTrue($b->student->refresh()->academicYear->is($second));
        $this->assertSame('first-year', $c->student->refresh()->academicYear->slug);
        $this->assertDatabaseHas('audit_logs', ['subject_id' => $a->student->id]);

        $this->actingAs($a);
        $this->get('/courses')->assertSee('/courses/ai-law"', false)->assertDontSee('/courses/economics"', false);
    }
}
