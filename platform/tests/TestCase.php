<?php

namespace Tests;

use App\Enums\Role;
use App\Models\AcademicYear;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Instructor;
use App\Models\Lecture;
use App\Models\Subscription;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    /** Every test starts with the real roles, academic years and courses. */
    protected bool $seed = true;

    protected function student(array $details = []): User
    {
        $user = User::factory()->create($details);
        $user->student()->create(['academic_year_id' => AcademicYear::firstWhere('slug', 'second-year')->id]);

        return $user->assignRole(Role::Student)->refresh();
    }

    /** An instructor with a sign-in who teaches these courses. */
    protected function instructor(Course ...$courses): User
    {
        $user = $this->staff(Role::Instructor);
        Instructor::create(['user_id' => $user->id, 'name_en' => $user->name, 'name_ar' => $user->name])->courses()->attach(collect($courses)->pluck('id'));

        return $user->refresh();
    }

    protected function course(string $slug = 'ai-law'): Course
    {
        return Course::firstWhere('slug', $slug);
    }

    protected function lecture(array $details = [], ?Course $course = null): Lecture
    {
        $course ??= $this->course();
        $section = $course->sections()->first() ?? $course->sections()->create(['title_en' => 'Week 1', 'title_ar' => 'الأسبوع الأول']);

        return $section->lectures()->create(['course_id' => $course->id, 'title_en' => 'First lecture', 'title_ar' => 'المحاضرة الأولى', 'status' => 'published', ...$details]);
    }

    /** A student with an open course. */
    protected function enrolled(?Course $course = null, ?CarbonImmutable $until = null): User
    {
        $user = $this->student();
        Enrollment::give($user->student, $course ?? $this->course(), Subscription::today()->subDays(30), $until, $user);

        return $user;
    }

    protected function staff(Role $role): User
    {
        return User::factory()->create()->assignRole($role)->refresh();
    }
}
