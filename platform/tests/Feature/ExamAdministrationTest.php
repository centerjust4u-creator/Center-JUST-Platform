<?php

namespace Tests\Feature;

use App\Enums\CourseStatus;
use App\Enums\QuestionType;
use App\Enums\Role;
use App\Exams\Analysis;
use App\Exams\QuestionSheet;
use App\Exams\ResultFilters;
use App\Filament\Pages\ExamAnalysis;
use App\Filament\Resources\ExamResults\Pages\ListExamResults;
use App\Filament\Resources\ExamResults\Pages\MarkPaper;
use App\Filament\Resources\Exams\Pages\CreateExam;
use App\Filament\Resources\Exams\Pages\EditExam;
use App\Filament\Resources\Exams\Pages\ListExams;
use App\Filament\Resources\Exams\RelationManagers\QuestionsRelationManager;
use App\Filament\Resources\Exams\RelationManagers\RulesRelationManager;
use App\Filament\Resources\Questions\Pages\CreateQuestion;
use App\Filament\Resources\Questions\Pages\EditQuestion;
use App\Filament\Resources\Questions\Pages\ListQuestions;
use App\Models\Course;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\Question;
use App\Models\User;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Tests\TestCase;

/** The question bank, building exams, marking and the analysis. */
class ExamAdministrationTest extends TestCase
{
    private function as(User $user, string $panel = 'admin'): User
    {
        $this->flushSession()->actingAs($user);
        Filament::setCurrentPanel($panel);

        return $user;
    }

    private function handedIn(Exam $exam, ?User $student = null): ExamAttempt
    {
        $attempt = ExamAttempt::start($exam, ($student ?? $this->enrolled($exam->course))->student);
        $attempt->submit($attempt->answers()->with('examQuestion')->get()->mapWithKeys(fn ($answer) => [$answer->id => ['response' => match ($answer->examQuestion->type) {
            QuestionType::Essay => 'My essay',
            default => array_column(array_filter($answer->examQuestion->content['options'], fn ($option) => $option['correct']), 'id')[0],
        }]])->all());

        return $attempt;
    }

    /** @return array<string, string> */
    private function pages(string $panel, ?Course $course = null): array
    {
        $exam = $this->exam(QuestionType::cases(), course: $course);
        $drawn = $this->exam([], ['selection' => 'random'], publish: false, course: $course);
        $drawn->rules()->create(['count' => 1, 'marks' => 1]);
        $paper = $this->handedIn($this->exam([QuestionType::Essay, QuestionType::MultipleChoice], course: $course));

        return [
            'questions' => "/$panel/questions", 'new question' => "/$panel/questions/create", 'question' => "/$panel/questions/".$exam->questions->first()->question_id.'/edit',
            'exams' => "/$panel/exams", 'new exam' => "/$panel/exams/create", 'exam' => "/$panel/exams/$exam->id/edit", 'drawn exam' => "/$panel/exams/$drawn->id/edit",
            'results' => "/$panel/exam-results", 'paper' => "/$panel/exam-results/$paper->id", 'analysis' => "/$panel/exam-analysis",
            'preview' => "/learn/exams/$exam->id/preview", 'preview of a draft' => "/learn/exams/$drawn->id/preview",
        ];
    }

    public function test_every_page_opens_for_administrators_and_instructors_in_both_languages(): void
    {
        foreach ([['admin', $this->staff(Role::SuperAdministrator)], ['admin', $this->staff(Role::AcademicAdministrator)], ['teach', $this->instructor($this->course())]] as [$panel, $user]) {
            $pages = $this->pages($panel);
            $this->as($user, $panel);
            foreach ($pages as $name => $url) {
                foreach (['en' => 'ltr', 'ar' => 'rtl'] as $locale => $direction) {
                    $this->assertSame(200, $this->get("$url?lang=$locale")->assertSee("dir=\"$direction\"", false)->status(), "$panel / $name / $locale");
                }
            }
        }
    }

    public function test_the_pages_are_closed_to_everyone_else(): void
    {
        $foreign = $this->pages('teach', $this->course('money-banking'));
        $this->as($this->instructor($this->course()), 'teach');
        foreach (['question', 'exam', 'drawn exam', 'paper', 'preview'] as $name) {
            $this->assertContains($this->get($foreign[$name])->status(), [403, 404], $name);
        }
        $this->get('/teach/questions')->assertOk()->assertDontSee('Question essay');
        $this->get('/teach/exam-analysis')->assertOk()->assertSee('No marked papers fit this choice yet.');

        $pages = $this->pages('admin');
        foreach ([$this->staff(Role::SupportStaff), $this->staff(Role::FinancialStaff), $this->instructor($this->course()), $this->enrolled()] as $user) {
            $this->as($user);
            foreach (array_diff_key($pages, $user->teaches() ? ['preview' => 1, 'preview of a draft' => 1] : []) as $name => $url) {
                $this->assertContains($this->get($url)->status(), [403, 404], $name);
            }
        }
    }

    public function test_questions_of_every_type_are_written_and_changed(): void
    {
        $user = $this->as($this->instructor($this->course()), 'teach');
        $chapter = $this->course()->subject->chapters()->create(['name_en' => 'Contracts', 'name_ar' => 'العقود']);
        $topic = $chapter->topics()->create(['name_en' => 'Offer', 'name_ar' => 'الإيجاب']);
        $base = ['subject_id' => $this->course()->subject_id, 'chapter_id' => $chapter->id, 'topics' => [$topic->id], 'marks' => 2, 'text_en' => 'What is an offer?'];
        $answers = [
            'multiple-choice' => ['choices' => [['text_en' => 'A', 'is_correct' => true], ['text_en' => 'B', 'is_correct' => false], ['text_en' => null, 'is_correct' => false]]],
            'multiple-select' => ['choices' => [['text_en' => 'A', 'is_correct' => true], ['text_en' => 'B', 'is_correct' => true]]],
            'true-false' => ['is_true' => '0'],
            'short-answer' => ['accepted' => "A proposal\n\n  An offer "],
            'essay' => [],
            'matching' => ['pairs' => [['text_en' => 'A', 'match_en' => '1'], ['text_en' => 'B', 'match_en' => '2']]],
        ];
        foreach ($answers as $type => $answer) {
            Livewire::test(CreateQuestion::class)->fillForm(['type' => $type])->fillForm([...$base, ...$answer])->call('create')->assertHasNoFormErrors()->assertNotNotified('The question is not saved yet');
            $question = Question::where('type', $type)->with(['options', 'topics'])->sole();
            $this->assertSame([$topic->id], $question->topics->modelKeys());
            $this->assertSame($user->id, $question->created_by);
            $before = $question->options->map->line()->all();
            Livewire::test(EditQuestion::class, ['record' => $question->id])->fillForm(['text_ar' => 'ما هو الإيجاب؟'])->call('save')->assertHasNoFormErrors();
            $this->assertSame($before, $question->load('options')->options->map->line()->all(), $type);
            $this->assertSame('ما هو الإيجاب؟', $question->refresh()->text_ar);
        }
        $this->assertSame(['✓ A proposal', '✓ An offer'], Question::where('type', 'short-answer')->sole()->options->map->line()->all());
        $this->assertSame(['True / صحيح', '✓ False / خطأ'], Question::where('type', 'true-false')->sole()->options->map->line()->all());
    }

    public function test_an_incomplete_question_is_not_saved(): void
    {
        $this->as($this->instructor($this->course()), 'teach');
        $base = ['subject_id' => $this->course()->subject_id, 'marks' => 1, 'text_en' => 'What?'];
        foreach ([
            ['choices' => [['text_en' => 'A', 'is_correct' => false], ['text_en' => 'B', 'is_correct' => false]]],
            ['choices' => [['text_en' => 'A', 'is_correct' => true], ['text_en' => 'B', 'is_correct' => true]]],
            ['choices' => [['text_en' => 'A', 'is_correct' => true]]],
            ['choices' => [['text_en' => 'A', 'is_correct' => true], ['text_en' => 'A', 'is_correct' => false]]],
            ['text_en' => ' ', 'choices' => [['text_en' => 'A', 'is_correct' => true], ['text_en' => 'B', 'is_correct' => false]]],
        ] as $wrong) {
            Livewire::test(CreateQuestion::class)->fillForm([...$base, ...$wrong])->call('create')->assertNotified('The question is not saved yet');
        }
        // A subject the instructor does not teach.
        Livewire::test(CreateQuestion::class)->fillForm([...$base, 'subject_id' => $this->course('money-banking')->subject_id])->call('create')->assertHasFormErrors(['subject_id']);
        $this->assertDatabaseCount('questions', 0);
    }

    public function test_questions_are_found_copied_archived_and_deleted(): void
    {
        $this->as($this->staff(Role::SuperAdministrator));
        $exam = $this->exam([QuestionType::MultipleChoice]);
        $used = $exam->questions->first()->question;
        $free = $this->question(QuestionType::Essay, ['text_en' => null, 'text_ar' => 'اشرح أركان العقد', 'difficulty' => 'hard']);
        $list = Livewire::test(ListQuestions::class);
        $list->searchTable('أركان')->assertCanSeeTableRecords([$free])->assertCanNotSeeTableRecords([$used])->searchTable('');
        $list->filterTable('difficulty', 'hard')->assertCanSeeTableRecords([$free])->assertCanNotSeeTableRecords([$used])->resetTableFilters();
        $list->assertActionHidden(TestAction::make(DeleteAction::class)->table($used));
        $list->callAction(TestAction::make('copy')->table($used));
        $copy = Question::where('status', 'draft')->sole();
        $this->assertSame($used->options->map->line()->all(), $copy->options->map->line()->all());
        $list->callAction(TestAction::make('archive')->table($used));
        $this->assertSame(CourseStatus::Archived, $used->refresh()->status);
        $list->callAction(TestAction::make(DeleteAction::class)->table($free));
        $this->assertModelMissing($free);
    }

    public function test_questions_travel_through_excel_and_back(): void
    {
        $owner = $this->as($this->staff(Role::SuperAdministrator));
        foreach (QuestionType::cases() as $type) {
            $this->question($type, ['text_ar' => '=1+1 سؤال']);
        }
        $lines = fn (string $subject) => Question::where('subject_id', $subject)->with('options')->get()
            ->map(fn (Question $question) => [$question->type->value, $question->text_en, $question->text_ar, $question->marks, $question->options->map->line()->all()])->sort()->values()->all();
        $file = QuestionSheet::export(Question::query());
        $other = $this->course('money-banking')->subject;
        $this->assertSame(['added' => 6, 'skipped' => 0], QuestionSheet::import($file, $other, CourseStatus::Draft, $owner));
        $this->assertSame($lines($this->course()->subject_id), $lines($other->id));
        $this->assertSame(['added' => 0, 'skipped' => 6], QuestionSheet::import($file, $other, CourseStatus::Draft, $owner), 'The same file twice adds nothing.');

        $upload = UploadedFile::fake()->createWithContent('questions.xlsx', file_get_contents($file));
        Livewire::test(ListQuestions::class)->callAction('import', ['subject_id' => $this->course('ai-law')->subject_id, 'file' => $upload, 'status' => 'draft'])->assertHasNoFormErrors()->assertNotified('0 questions added');
        Livewire::test(ListQuestions::class)->callAction('template')->assertFileDownloaded('center-just-questions.xlsx');
        Livewire::test(ListQuestions::class)->callAction('export')->assertFileDownloaded();
    }

    public function test_a_file_with_a_mistake_adds_nothing_and_names_the_row(): void
    {
        $owner = $this->staff(Role::SuperAdministrator);
        $file = tempnam(sys_get_temp_dir(), 'test');
        $write = function (array ...$rows) use ($file) {
            $writer = new Writer;
            $writer->openToFile($file);
            foreach ($rows as $row) {
                $writer->addRow(Row::fromValues($row));
            }
            $writer->close();
        };
        $header = ['Type', 'Question (English)', 'Question (Arabic)', 'Correct answer', 'Choice A (English)', 'Choice B (English)', 'Chapter'];
        $problems = function () use ($file, $owner) {
            try {
                QuestionSheet::import($file, $this->course()->subject, CourseStatus::Draft, $owner);
            } catch (ValidationException $refused) {
                return implode("\n", $refused->errors()['file']);
            }

            return null;
        };
        $this->course()->subject->chapters()->create(['name_en' => 'A chapter without an Arabic name']);
        $write($header, ['Multiple choice', 'Good?', '', 'A', 1952, 1956, ''], ['', ''], ['Multiple choice', 'Bad?', '', 'D', 'Yes', 'No', ''], ['Essay', 'Discuss', '', '', '', '', 'Unknown'], ['Poem', 'x', '', '', '', '', '']);
        $this->assertStringContainsString('Row 4: The correct answer "D"', $text = $problems());
        $this->assertStringContainsString('Row 5: This subject has no chapter named "Unknown"', $text);
        $this->assertStringContainsString('Row 6: Write the type', $text);
        $this->assertDatabaseCount('questions', 0);
        $write(['Name', 'Age'], ['x', 1]);
        $this->assertStringContainsString('The first row must hold the column names', $problems());
        file_put_contents($file, 'not an Excel file');
        $this->assertStringContainsString('cannot be read', $problems());
        $write($header, ['multiple choice', 'Good?', '', 'a', 1952, 1956, '']);
        $this->assertNull($problems());
        $this->assertSame(['✓ 1952', '1956'], Question::sole()->options->map->line()->all());
    }

    public function test_an_exam_is_built_published_and_its_results_released(): void
    {
        $this->as($this->instructor($this->course()), 'teach');
        $questions = collect(range(1, 5))->map(fn (int $number) => $this->question(QuestionType::TrueFalse, ['text_en' => "Statement $number"]));
        $details = ['course_id' => $this->course()->id, 'title_en' => 'Midterm', 'duration_minutes' => 30, 'attempts_allowed' => 1, 'pass_percent' => 50, 'selection' => 'manual', 'review' => 'after-close'];
        Livewire::test(CreateExam::class)->fillForm($details)->call('create')->assertHasFormErrors(['closes_at']);
        Livewire::test(CreateExam::class)->fillForm([...$details, 'course_id' => $this->course('money-banking')->id, 'closes_at' => now()->addWeek()])->call('create')->assertHasFormErrors(['course_id']);
        Livewire::test(CreateExam::class)->fillForm([...$details, 'closes_at' => now()->addWeek()])->call('create')->assertHasNoFormErrors();
        $exam = Exam::sole();
        $this->assertNull($exam->title_ar);
        Livewire::test(CreateExam::class)->assertFormFieldHidden('title_ar')->fillForm(['course_id' => $this->course()->id])->assertFormFieldHidden('title_ar');
        $page = fn () => Livewire::test(EditExam::class, ['record' => $exam->id]);
        $list = fn () => Livewire::test(QuestionsRelationManager::class, ['ownerRecord' => $exam->refresh(), 'pageClass' => EditExam::class]);

        $page()->callAction('publish')->assertNotified('Add at least one question first.');
        $list()->callAction(TestAction::make('choose')->table(), ['questions' => $questions->take(2)->pluck('id')->all()])->assertHasNoFormErrors();
        $list()->callAction(TestAction::make('suggest')->table(), ['count' => 2, 'marks' => 3])->assertHasNoFormErrors();
        $this->assertSame(10.0, $exam->load('questions')->totalMarks());
        $list()->callAction(TestAction::make('suggest')->table(), ['count' => 9])->assertNotified('1 questions added');
        $list()->callAction(TestAction::make(DeleteAction::class)->table($exam->questions->first()));
        $this->assertSame(4, $exam->questions()->count());

        $page()->fillForm(['title_en' => 'Midterm 2027'])->callAction('publish');
        $this->assertSame(['Midterm 2027', CourseStatus::Published], [$exam->refresh()->title_en, $exam->status]);
        $list()->assertActionHidden(TestAction::make('choose')->table());
        $page()->assertFormFieldIsDisabled('duration_minutes')->fillForm(['attempts_allowed' => 2])->call('save')->assertHasNoFormErrors();
        $this->assertSame(2, $exam->refresh()->attempts_allowed);

        $attempt = $this->handedIn($exam);
        $page()->assertActionHidden('draft')->callAction('publishResults');
        $this->assertTrue($attempt->refresh()->isReleased());
        $page()->callAction('hideResults')->callAction('archive');
        $this->assertFalse($attempt->fresh()->isReleased());
        $this->assertFalse($exam->refresh()->isOpen());
    }

    public function test_a_drawn_exam_is_built(): void
    {
        $this->as($this->staff(Role::AcademicAdministrator));
        $exam = $this->exam([], ['selection' => 'random', 'closes_at' => now()->addWeek()], publish: false);
        $list = Livewire::test(RulesRelationManager::class, ['ownerRecord' => $exam, 'pageClass' => EditExam::class]);
        $list->callAction(TestAction::make(CreateAction::class)->table(), ['count' => 2, 'marks' => 5, 'difficulty' => 'hard'])->assertHasNoFormErrors();
        Livewire::test(EditExam::class, ['record' => $exam->id])->callAction('publish')->assertNotified('There are not enough published questions for "Hard": 2 needed, 0 found.');
        $this->question(QuestionType::Essay, ['difficulty' => 'hard']);
        $this->question(QuestionType::Essay, ['difficulty' => 'hard', 'text_en' => 'Another']);
        Livewire::test(EditExam::class, ['record' => $exam->id])->callAction('publish');
        $this->assertSame(CourseStatus::Published, $exam->refresh()->status);
        $this->assertSame(2, $exam->questions()->count());
        Livewire::test(ListExams::class)->assertActionHidden(TestAction::make(DeleteAction::class)->table($exam));
    }

    public function test_deleting_a_topic_does_not_widen_a_draft_exam(): void
    {
        $topic = $this->course()->subject->chapters()->create(['name_en' => 'C', 'name_ar' => 'C'])->topics()->create(['name_en' => 'T', 'name_ar' => 'T']);
        $exam = $this->exam([], ['selection' => 'random'], publish: false);
        $exam->rules()->create(['count' => 2, 'marks' => 1, 'topic_id' => $topic->id]);
        $topic->chapter->delete();
        $this->assertSame(0, $exam->rules()->count());
    }

    public function test_an_instructor_marks_papers_one_after_the_other(): void
    {
        $this->as($this->instructor($this->course()), 'teach');
        $exam = $this->exam([QuestionType::Essay, QuestionType::MultipleChoice]);
        [$first, $second] = [$this->handedIn($exam), $this->handedIn($exam)];
        $essay = $first->answers()->whereNull('marks_awarded')->sole();
        Livewire::test(ListExamResults::class)->filterTable('state', 'waiting')->assertCanSeeTableRecords([$first, $second]);
        $page = Livewire::test(MarkPaper::class, ['record' => $first->id])->assertSee('My essay');
        $page->fillForm(["answers.$essay->id.marks" => 5])->call('save')->assertHasFormErrors(["answers.$essay->id.marks"]);
        $page->fillForm(["answers.$essay->id.marks" => 1.5, "answers.$essay->id.feedback" => 'Name the article.', 'feedback' => 'Good'])->call('saveAndNext')
            ->assertHasNoFormErrors()->assertRedirect("/teach/exam-results/$second->id");
        $this->assertSame([3.5, 87.5, 'Good'], [$first->refresh()->score, $first->percent, $first->feedback]);
        $this->assertDatabaseCount('grading_records', 1);
        Livewire::test(MarkPaper::class, ['record' => $second->id])->callAction('cancel');
        $this->assertNotNull($second->refresh()->cancelled_at);

        $page->instance()->record->exam->course->instructors()->detach();
        $page->fillForm(["answers.$essay->id.marks" => 0])->call('save');
        $this->assertSame(3.5, $first->refresh()->score, 'Who has left the course can no longer mark.');
    }

    public function test_the_analysis_adds_up(): void
    {
        $this->as($this->staff(Role::SuperAdministrator));
        $chapter = $this->course()->subject->chapters()->create(['name_en' => 'Contracts', 'name_ar' => 'العقود']);
        $topic = $chapter->topics()->create(['name_en' => 'Offer', 'name_ar' => 'الإيجاب']);
        $exam = $this->exam([QuestionType::MultipleChoice, QuestionType::TrueFalse]);
        Question::where('type', 'true-false')->sole()->write(['chapter_id' => $chapter->id], Question::trueFalse(true), [$topic->id]);
        $this->handedIn($exam);
        ExamAttempt::start($exam, $this->enrolled()->student)->submit();
        $this->handedIn($exam)->cancel(auth()->user());
        $this->handedIn($this->exam([QuestionType::Essay]));

        $analysis = new Analysis(ExamAttempt::marked());
        $this->assertSame(['papers' => 2, 'students' => 2, 'average' => 50.0, 'passed' => 50.0], $analysis->overview());
        $this->assertSame([50.0, 2], [$analysis->exams()->sole()['average'], $analysis->subjects()->sole()['papers']]);
        $this->assertSame([50.0, 2], [$analysis->chapters()->sole()['average'], $analysis->topics()->sole()['answers']]);
        $this->assertSame([0.0, 100.0], $analysis->students()->pluck('average')->all());
        $this->assertSame(2, $analysis->months()->sole()['papers']);
        $filtered = fn (array $chosen) => ResultFilters::apply(ExamAttempt::marked(), $chosen)->count();
        $this->assertSame([2, 0], [$filtered(['course' => $this->course()->id]), $filtered(['subject' => $this->course('money-banking')->subject_id])]);
        $this->assertSame([2, 0], [$filtered(['from' => now(config('app.display_timezone'))->toDateString()]), $filtered(['until' => now()->subDays(2)->toDateString()])]);
        Livewire::test(ExamAnalysis::class)->assertSee('Contracts')->fillForm(['subject' => $this->course('money-banking')->subject_id])->assertSee('No marked papers fit this choice yet.');
    }
}
