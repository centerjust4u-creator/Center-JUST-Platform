<?php

namespace Tests;

use App\Enums\QuestionType;
use App\Enums\Role;
use App\Models\AcademicYear;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Exam;
use App\Models\Instructor;
use App\Models\Lecture;
use App\Models\Question;
use App\Models\Subscription;
use App\Models\User;
use App\Models\VideoAgreement;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    /** Every test starts with the real roles, academic years and courses. */
    protected bool $seed = true;

    /** A test may change from one person to the next. In a browser that is a new session, which forgets the first one's password. */
    public function actingAs($user, $guard = null)
    {
        $this->app['session']->forget('password_hash_web');
        $this->app['session']->save();

        return parent::actingAs($user, $guard);
    }

    /** Keeps the cookie that tells devices apart, as a browser does. */
    public function call($method, $uri, $parameters = [], $cookies = [], $files = [], $server = [], $content = null)
    {
        $response = parent::call($method, $uri, $parameters, $cookies, $files, $server, $content);
        if ($device = $response->getCookie('device')) {
            $this->withCredentials()->withCookie('device', $device->getValue());
        }
        $this->app['cookie']->flushQueuedCookies(); // Each request sends only its own.

        return $response;
    }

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

    /** A student with an open course who has accepted the rule for videos. */
    protected function enrolled(?Course $course = null, ?CarbonImmutable $until = null): User
    {
        $user = $this->student();
        Enrollment::give($user->student, $course ?? $this->course(), Subscription::today()->subDays(30), $until, $user);

        VideoAgreement::accept($user->student);

        return $user;
    }

    /** A published question of the course's subject, worth 2 marks. */
    protected function question(QuestionType $type, array $details = [], ?Course $course = null): Question
    {
        $options = match ($type) {
            QuestionType::MultipleChoice => [['text_en' => 'Legislation', 'text_ar' => 'التشريع', 'is_correct' => true], ['text_en' => 'A newspaper'], ['text_en' => 'A novel']],
            QuestionType::MultipleSelect => [['text_en' => 'Offer', 'is_correct' => true], ['text_en' => 'Verdict'], ['text_en' => 'Acceptance', 'is_correct' => true]],
            QuestionType::TrueFalse => Question::trueFalse(true),
            QuestionType::ShortAnswer => [['text_en' => 'The claimant', 'is_correct' => true]],
            QuestionType::Matching => [['text_en' => 'Offer', 'match_en' => 'A proposal'], ['text_en' => 'Acceptance', 'match_en' => 'An agreement']],
            QuestionType::Essay => [],
        };

        return (new Question)->write([
            'subject_id' => ($course ?? $this->course())->subject_id, 'type' => $type, 'difficulty' => 'medium', 'marks' => 2, 'status' => 'published',
            'text_en' => 'Question '.$type->value, 'explanation_en' => 'Why it is correct', ...$details,
        ], $options, $details['topics'] ?? []);
    }

    /** @param list<QuestionType> $types one question of each */
    protected function exam(array $types, array $details = [], bool $publish = true, ?Course $course = null): Exam
    {
        $exam = Exam::create(['course_id' => ($course ?? $this->course())->id, 'title_en' => 'Midterm', 'title_ar' => 'امتحان نصف الفصل', 'duration_minutes' => 60, ...$details]);
        foreach ($types as $position => $type) {
            $exam->questions()->create(['question_id' => $this->question($type, course: $course)->id, 'marks' => 2, 'position' => $position]);
        }
        if ($publish) {
            $exam->publish();
        }

        return $exam;
    }

    protected function staff(Role $role): User
    {
        return User::factory()->create()->assignRole($role)->refresh();
    }
}
