<?php

namespace Tests\Feature;

use App\Enums\AttemptState;
use App\Enums\CourseStatus;
use App\Enums\QuestionType;
use App\Enums\Role;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\ExamQuestion;
use App\Models\Question;
use App\Models\User;
use Illuminate\Validation\ValidationException;
use LogicException;
use Tests\TestCase;

/** Taking an exam: what is frozen, saved, marked, and shown to whom. */
class ExamTest extends TestCase
{
    private function start(Exam $exam, User $student): ExamAttempt
    {
        return ExamAttempt::start($exam, $student->student);
    }

    /** The correct answers of a paper, as the page would send them. @return array<string, array{response: mixed}> */
    private function correct(ExamAttempt $attempt): array
    {
        return $attempt->answers()->with('examQuestion')->get()->mapWithKeys(function ($answer) {
            $content = $answer->examQuestion->content;
            $right = array_column(array_filter($content['options'] ?? [], fn ($option) => $option['correct']), 'id');

            return [$answer->id => ['response' => match ($answer->examQuestion->type) {
                QuestionType::MultipleChoice, QuestionType::TrueFalse => $right[0],
                QuestionType::MultipleSelect => $right,
                QuestionType::ShortAnswer => ' the CLAIMANT. ',
                QuestionType::Matching => array_column($content['pairs'], 'match', 'id'),
                QuestionType::Essay => 'My essay',
            }]];
        })->all();
    }

    public function test_every_page_opens_in_both_languages(): void
    {
        $exam = $this->exam(QuestionType::cases());
        $student = $this->enrolled();
        $this->actingAs($student);
        $attempt = $this->start($exam, $student);
        $pages = fn (string $word, string $locale) => collect(['/learn', '/learn/exams', "/learn/exams/$exam->id", "/learn/attempts/$attempt->id", '/learn/results', '/learn/progress'])
            ->each(fn (string $page) => $this->get("$page?lang=$locale")->assertOk()->assertSee($word, false));
        $pages('dir="ltr"', 'en');
        $pages('dir="rtl"', 'ar');
        $attempt->submit($this->correct($attempt));
        $pages('dir="ltr"', 'en');
        $attempt->grade($attempt->answers()->whereNull('marks_awarded')->get()->mapWithKeys(fn ($answer) => [$answer->id => ['marks' => 1, 'feedback' => 'Good point']])->all(), 'Well done', $student);
        $exam->update(['review' => 'with-result', 'results_published_at' => now()]);
        $pages('dir="ltr"', 'en');
        $pages('dir="rtl"', 'ar');
        $this->get("/learn/attempts/$attempt->id")->assertSee('Good point')->assertSee('Well done');
    }

    public function test_the_page_never_gives_the_answers_away(): void
    {
        $exam = $this->exam(QuestionType::cases());
        $student = $this->enrolled();
        $attempt = $this->start($exam, $student);
        $this->actingAs($student);
        $page = $this->get("/learn/attempts/$attempt->id")->assertOk()->assertDontSee('Why it is correct')->assertDontSee('claimant')->assertDontSee('is_correct')->getContent();
        foreach (Question::with('options')->get()->flatMap->options as $option) {
            $this->assertStringNotContainsString($option->id, $page);
        }
        $this->assertStringNotContainsString('"correct"', $page);

        // Handed in, but not released: still nothing.
        $attempt->submit($this->correct($attempt));
        $this->get("/learn/attempts/$attempt->id")->assertOk()->assertSee('Your paper is handed in')->assertDontSee('Why it is correct')->assertDontSee('Correct answer');
    }

    public function test_answers_appear_only_at_the_chosen_moment(): void
    {
        $exam = $this->exam([QuestionType::MultipleChoice], ['closes_at' => now()->addDay()]);
        $student = $this->enrolled();
        $this->actingAs($student);
        $attempt = $this->start($exam, $student);
        $attempt->submit($this->correct($attempt));
        $page = fn () => $this->get("/learn/attempts/$attempt->id")->assertOk();

        $page()->assertDontSee('100%');
        $exam->update(['results_published_at' => now()]);
        $page()->assertSee('100%')->assertDontSee('Why it is correct');
        $this->travel(25)->hours();
        $page()->assertSee('Why it is correct');
        $exam->update(['review' => 'never']);
        $page()->assertSee('100%')->assertDontSee('Why it is correct');
        $exam->update(['review' => 'with-result', 'results_published_at' => null]);
        $page()->assertDontSee('100%')->assertDontSee('Why it is correct');
    }

    public function test_objective_questions_are_marked_at_once(): void
    {
        $types = [QuestionType::MultipleChoice, QuestionType::TrueFalse, QuestionType::MultipleSelect, QuestionType::ShortAnswer, QuestionType::Matching];
        $exam = $this->exam($types);
        $student = $this->enrolled();
        $attempt = $this->start($exam, $student);
        $attempt->submit($this->correct($attempt));
        $this->assertSame([10.0, 100.0, true, AttemptState::Marked], [$attempt->score, $attempt->percent, $attempt->passed, $attempt->state()]);

        $empty = $this->start($exam, $other = $this->enrolled());
        $empty->submit();
        $this->assertSame([0.0, false], [$empty->score, $empty->passed]);

        $wrong = $this->start($this->exam([QuestionType::MultipleSelect, QuestionType::Matching, QuestionType::ShortAnswer]), $other);
        $answers = $this->correct($wrong);
        foreach ($wrong->answers()->with('examQuestion')->get() as $answer) {
            $response = &$answers[$answer->id]['response'];
            $content = $answer->examQuestion->content;
            $response = match ($answer->examQuestion->type) {
                QuestionType::MultipleSelect => array_column($content['options'], 'id'),
                QuestionType::Matching => array_slice($response, 0, 1),
                default => 'The plaintiff',
            };
            unset($response);
        }
        $wrong->submit($answers);
        $marks = $wrong->answers()->with('examQuestion')->get()->mapWithKeys(fn ($answer) => [$answer->examQuestion->type->value => $answer->marks_awarded]);
        $this->assertSame(0.0, $marks['multiple-select'], 'One wrong choice too many.');
        $this->assertSame(1.0, $marks['matching'], 'One of two pairs.');
        $this->assertNull($marks['short-answer'], 'An answer that is not on the list waits for a person.');
        $this->assertNull($wrong->score);
    }

    public function test_foreign_and_malformed_answers_are_ignored(): void
    {
        $exam = $this->exam(QuestionType::cases());
        $attempt = $this->start($exam, $student = $this->enrolled());
        $other = $this->start($exam, $this->enrolled());
        $this->actingAs($student);
        $junk = $attempt->answers->mapWithKeys(fn ($answer) => [$answer->id => ['response' => ['x' => ['y' => 'z'], 'nonsense']]])->all();
        $junk[$other->answers->first()->id] = ['response' => 'stolen'];
        $junk['not-an-id'] = 'text';
        $this->postJson("/learn/attempts/$attempt->id/save", ['answers' => $junk])->assertOk()->assertJson(['saved' => true]);
        $this->assertSame(0, $attempt->answers()->whereNotNull('response')->count());
        $this->assertSame(0, $other->answers()->whereNotNull('response')->count());
        $this->postJson("/learn/attempts/$attempt->id/save", ['answers' => 'x'])->assertUnprocessable();
    }

    public function test_answers_are_saved_restored_and_handed_in_once(): void
    {
        $exam = $this->exam([QuestionType::Essay]);
        $student = $this->enrolled();
        $this->actingAs($student);
        $this->post("/learn/exams/$exam->id/start")->assertRedirect('/learn/attempts/'.ExamAttempt::sole()->id);
        $attempt = ExamAttempt::sole();
        $id = $attempt->answers()->sole()->id;
        $save = fn (string $text) => $this->postJson("/learn/attempts/$attempt->id/save", ['answers' => [$id => ['response' => $text, 'marked' => true]]]);
        $save('First words')->assertOk()->assertJson(['saved' => true, 'ended' => false]);
        $this->get("/learn/attempts/$attempt->id")->assertSee('First words');
        $this->post("/learn/exams/$exam->id/start");
        $this->assertSame(1, ExamAttempt::count(), 'Starting again goes on with the same paper.');

        $this->post("/learn/attempts/$attempt->id/submit", ['answers' => [$id => ['response' => 'Last words']]])->assertRedirect("/learn/attempts/$attempt->id");
        $time = $attempt->refresh()->submitted_at;
        $this->travel(5)->minutes();
        $this->postJson("/learn/attempts/$attempt->id/submit", ['answers' => [$id => ['response' => 'Too late']]])->assertOk()->assertJsonStructure(['url']);
        $save('Too late')->assertJson(['saved' => false, 'ended' => true]);
        $this->assertSame('Last words', $attempt->answers()->sole()->response);
        $this->assertEquals($time, $attempt->refresh()->submitted_at);
        $this->post("/learn/exams/$exam->id/start")->assertRedirect("/learn/exams/$exam->id")->assertSessionHas('problem');
        $this->assertSame(1, ExamAttempt::count());
    }

    public function test_the_server_ends_the_exam(): void
    {
        $exam = $this->exam([QuestionType::MultipleChoice], ['duration_minutes' => 30]);
        $student = $this->enrolled();
        $attempt = $this->start($exam, $student);
        $answers = $this->correct($attempt);
        $this->travel(30)->minutes();
        $this->travel(5)->seconds();
        $this->assertTrue($attempt->saveAnswers($answers), 'The last save may be a few seconds on its way.');
        ExamAttempt::submitExpired();
        $this->assertNull($attempt->refresh()->submitted_at);
        $this->travel(10)->seconds();
        $this->assertFalse($attempt->saveAnswers([]));
        ExamAttempt::submitExpired();
        $attempt->refresh();
        $this->assertEquals($attempt->deadline_at, $attempt->submitted_at);
        $this->assertTrue($attempt->ended_by_time);
        $this->assertSame(100.0, $attempt->percent);

        // Late answers in the last request do not count.
        $late = $this->start($exam, $other = $this->enrolled());
        $this->travel(31)->minutes();
        $this->actingAs($other)->postJson("/learn/attempts/$late->id/submit", ['answers' => $this->correct($late)])->assertOk();
        $this->assertSame(0.0, $late->refresh()->percent);
    }

    public function test_the_closing_time_shortens_late_papers_and_can_be_moved(): void
    {
        $exam = $this->exam([QuestionType::Essay], ['duration_minutes' => 60, 'closes_at' => now()->addMinutes(20)->startOfSecond()]);
        $attempt = $this->start($exam, $this->enrolled());
        $this->assertEquals($exam->closes_at, $attempt->deadline_at);
        $exam->update(['closes_at' => now()->addMinutes(40)->startOfSecond()]);
        $this->assertEquals($exam->closes_at, $attempt->refresh()->deadline_at);
        $exam->update(['closes_at' => now()->addMinutes(100)]);
        $this->assertEquals($attempt->started_at->addMinutes(60), $attempt->refresh()->deadline_at);
    }

    public function test_only_students_with_access_can_start_and_only_when_it_is_open(): void
    {
        $exam = $this->exam([QuestionType::Essay], ['opens_at' => now()->addHour(), 'closes_at' => now()->addHours(3)]);
        $student = $this->enrolled();
        $refused = function (User $user) use ($exam) {
            try {
                $this->start($exam, $user);
            } catch (ValidationException) {
                return true;
            }

            return false;
        };
        $this->assertTrue($refused($student));
        $this->travel(61)->minutes();
        $this->assertFalse($refused($student));
        $this->assertTrue($refused($this->student()));
        $this->assertTrue($refused($this->enrolled($this->course('money-banking'))));
        $this->travel(2)->hours();
        $this->assertTrue($refused($this->enrolled()));

        $draft = $this->exam([QuestionType::Essay], publish: false);
        $this->actingAs($student)->get("/learn/exams/$draft->id")->assertNotFound();
        $this->post("/learn/exams/$draft->id/start")->assertNotFound();
        $this->get('/learn/exams')->assertOk();
        $this->actingAs($this->student())->get("/learn/exams/$exam->id")->assertNotFound();
        $this->actingAs($this->staff(Role::SupportStaff))->get('/learn/exams')->assertForbidden();
    }

    public function test_nobody_reaches_another_students_paper(): void
    {
        $exam = $this->exam([QuestionType::Essay]);
        $attempt = $this->start($exam, $this->enrolled());
        $this->actingAs($this->enrolled());
        $this->get("/learn/attempts/$attempt->id")->assertNotFound();
        $this->postJson("/learn/attempts/$attempt->id/save", [])->assertNotFound();
        $this->postJson("/learn/attempts/$attempt->id/submit", [])->assertNotFound();
        $this->assertTrue($attempt->refresh()->isRunning());
    }

    public function test_a_published_exam_keeps_its_own_copy(): void
    {
        $exam = $this->exam([QuestionType::MultipleChoice]);
        $attempt = $this->start($exam, $student = $this->enrolled());
        $question = Question::sole();
        $question->write(['text_en' => 'Changed afterwards'], [['text_en' => 'New', 'is_correct' => true], ['text_en' => 'Other', 'is_correct' => false]], []);
        $this->actingAs($student)->get("/learn/attempts/$attempt->id")->assertSee('Question multiple-choice')->assertDontSee('Changed afterwards');
        $attempt->submit($this->correct($attempt));
        $this->assertSame(100.0, $attempt->percent);

        foreach ([fn () => $exam->questions()->first()->update(['marks' => 99]), fn () => $exam->refresh()->update(['pass_percent' => 1]), fn () => $exam->refresh()->delete()] as $change) {
            try {
                $change();
                $this->fail('A published exam was changed.');
            } catch (LogicException) {
            }
        }
        $this->expectException(ValidationException::class);
        $exam->refresh()->backToDraft();
    }

    public function test_an_exam_without_papers_goes_back_to_draft_and_is_frozen_anew(): void
    {
        $exam = $this->exam([QuestionType::MultipleChoice]);
        $exam->backToDraft();
        $this->assertNull(ExamQuestion::sole()->content);
        Question::sole()->write(['text_en' => 'Better wording'], [['text_en' => 'A', 'is_correct' => true], ['text_en' => 'B']], []);
        $exam->publish();
        $this->assertSame('Better wording', ExamQuestion::sole()->wording());
    }

    public function test_drawn_exams_give_each_student_a_fair_paper_without_repeats(): void
    {
        $exam = $this->exam([], ['selection' => 'random'], publish: false);
        foreach (range(1, 12) as $number) {
            $this->question(QuestionType::TrueFalse, ['text_en' => "Statement $number", 'difficulty' => $number <= 4 ? 'hard' : 'easy']);
        }
        $this->question(QuestionType::TrueFalse, ['status' => 'draft', 'difficulty' => 'hard']);
        $exam->rules()->create(['count' => 5, 'marks' => 2]);
        $exam->rules()->create(['count' => 4, 'marks' => 3, 'difficulty' => 'hard']);
        $exam->refresh()->publish();

        $papers = collect(range(1, 4))->map(function () use ($exam) {
            $attempt = $this->start($exam, $this->enrolled());
            $questions = $attempt->answers()->with('examQuestion')->get();
            $this->assertCount(9, $questions->pluck('examQuestion.question_id')->unique());
            $this->assertSame(4, $questions->where('examQuestion.marks', 3.0)->count());
            $this->assertSame(22.0, $attempt->total_marks);

            return $questions->pluck('examQuestion.question_id')->sort()->join(',');
        });
        $this->assertGreaterThan(1, $papers->unique()->count());

        $exam = $this->exam([], ['selection' => 'random'], publish: false);
        $exam->rules()->create(['count' => 5, 'marks' => 1, 'difficulty' => 'hard']);
        $this->expectException(ValidationException::class);
        $exam->refresh()->publish();
    }

    public function test_one_draw_for_everybody(): void
    {
        $exam = $this->exam([], ['selection' => 'random', 'draw_for_each' => false], publish: false);
        foreach (range(1, 10) as $number) {
            $this->question(QuestionType::TrueFalse, ['text_en' => "Statement $number"]);
        }
        $exam->rules()->create(['count' => 3, 'marks' => 1]);
        $exam->refresh()->publish();
        $this->assertSame(3, $exam->questions()->count());
    }

    public function test_a_cancelled_attempt_no_longer_counts(): void
    {
        $exam = $this->exam([QuestionType::Essay]);
        $student = $this->enrolled();
        $first = $this->start($exam, $student);
        $first->cancel($this->staff(Role::SuperAdministrator));
        $this->actingAs($student)->get("/learn/attempts/$first->id")->assertRedirect("/learn/exams/$exam->id");
        $this->assertFalse($first->saveAnswers([]));
        $second = $this->start($exam, $student);
        $this->assertSame(2, $second->number);
        $this->assertSame(CourseStatus::Published, $exam->refresh()->status);
    }

    public function test_marks_given_by_a_person_complete_the_result_and_are_recorded(): void
    {
        $exam = $this->exam([QuestionType::Essay, QuestionType::TrueFalse], ['pass_percent' => 75]);
        $attempt = $this->start($exam, $this->enrolled());
        $attempt->submit($this->correct($attempt));
        $teacher = $this->instructor($this->course());
        $essay = $attempt->answers()->whereNull('marks_awarded')->sole();
        $grade = fn ($marks) => $attempt->grade([$essay->id => ['marks' => $marks, 'feedback' => 'ok']], null, $teacher);
        $grade(1);
        $this->assertSame([75.0, true], [$attempt->percent, $attempt->passed]);
        $grade(0.5);
        $this->assertSame([62.5, false], [$attempt->percent, $attempt->passed]);
        $this->assertSame([null, 1.0], $essay->gradings()->reorder('marks', 'desc')->pluck('marks_before')->map(fn ($marks) => $marks === null ? null : (float) $marks)->all());
        $this->expectException(ValidationException::class);
        $grade(2.5);
    }
}
