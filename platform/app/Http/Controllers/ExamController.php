<?php

namespace App\Http\Controllers;

use App\Enums\CourseStatus;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\ExamQuestion;
use App\Models\Student;
use App\Models\StudentAnswer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Taking exams. A student reaches only published exams of their open courses, and only their own papers. */
class ExamController extends Controller
{
    public function index(Request $request): View
    {
        $student = $this->student($request);
        $exams = Exam::published()->whereIn('course_id', $student->enrollments()->open()->select('course_id'))
            ->with(['course', 'questions', 'rules', 'attempts' => $this->own($student)])
            ->orderByRaw('case when opens_at is null then 1 else 0 end')->orderBy('opens_at')->orderBy('created_at')->get();
        $canTake = fn (Exam $exam) => ! $exam->hasClosed() && ($exam->attempts->count() < $exam->attempts_allowed || $exam->attempts->contains->isRunning());

        return view('learn.exams', [
            'hasCourses' => $student->enrollments()->open()->exists(),
            'open' => $exams->filter(fn (Exam $exam) => $exam->isOpen() && $canTake($exam)),
            'later' => $exams->filter(fn (Exam $exam) => $exam->opens_at?->isFuture() && $canTake($exam)),
            'finished' => $exams->reject($canTake)->reverse(),
        ]);
    }

    public function show(Request $request, Exam $exam): View
    {
        $student = $this->student($request);
        $attempts = $exam->attempts()->counted()->where('student_id', $student->id)->with('exam')->orderBy('number')->get();
        // An archived exam stays readable for those who took it.
        abort_unless($attempts->isNotEmpty() || ($exam->status === CourseStatus::Published && $student->canStudy($exam->course)), 404);

        return view('learn.exam', [
            'exam' => $exam->load(['course', 'questions', 'rules']),
            'attempts' => $attempts,
            'running' => $attempts->first(fn (ExamAttempt $attempt) => $attempt->isRunning() && ! $attempt->timeIsOver()),
            'left' => max(0, $exam->attempts_allowed - $attempts->count()),
            'canStudy' => $student->canStudy($exam->course),
        ]);
    }

    public function start(Request $request, Exam $exam): RedirectResponse
    {
        abort_if($exam->status === CourseStatus::Draft, 404);
        try {
            return redirect()->route('learn.attempt', ExamAttempt::start($exam, $this->student($request)));
        } catch (ValidationException $refused) {
            return redirect()->route('learn.exam', $exam)->with('problem', $refused->getMessage());
        }
    }

    /** The paper while it runs, the result afterwards. */
    public function attempt(Request $request, ExamAttempt $attempt): View|RedirectResponse
    {
        $this->mine($request, $attempt);
        if ($attempt->isRunning() && $attempt->timeIsOver()) {
            $attempt->submit();
        }
        if ($attempt->cancelled_at !== null) {
            return redirect()->route('learn.exam', $attempt->exam)->with('problem', __('This attempt was cancelled by the center.'));
        }
        $attempt->load(['exam.course', 'answers.examQuestion']);

        return $attempt->isRunning() ? view('learn.paper', ['attempt' => $attempt, 'preview' => false]) : view('learn.result', ['attempt' => $attempt]);
    }

    /** Keeps answers while the student works, and tells the page the server's time. */
    public function save(Request $request, ExamAttempt $attempt): JsonResponse
    {
        $this->mine($request, $attempt);
        $saved = $attempt->saveAnswers($this->answers($request));

        return response()->json(['saved' => $saved, 'ended' => ! $attempt->isRunning() || $attempt->timeIsOver(), 'left' => $attempt->secondsLeft()]);
    }

    public function submit(Request $request, ExamAttempt $attempt): RedirectResponse|JsonResponse
    {
        $this->mine($request, $attempt);
        $attempt->submit($this->answers($request));
        $url = route('learn.attempt', $attempt);

        return $request->expectsJson() ? response()->json(['url' => $url]) : redirect($url);
    }

    public function results(Request $request): View
    {
        $student = $this->student($request);

        return view('learn.results', [
            'attempts' => $student->examAttempts()->counted()->whereNotNull('submitted_at')->with('exam.course')->latest('submitted_at')->paginate(20),
        ]);
    }

    /** The exam as a student would get it. Nothing is saved. */
    public function preview(Exam $exam): View|RedirectResponse
    {
        Gate::authorize('update', $exam);
        try {
            $questions = $exam->status === CourseStatus::Draft ? $exam->frozenQuestions() : $exam->questions;
        } catch (ValidationException $refused) {
            abort(404, $refused->getMessage());
        }
        $attempt = (new ExamAttempt(['number' => 1, 'started_at' => now(), 'deadline_at' => now()->addMinutes($exam->duration_minutes), 'total_marks' => $exam->totalMarks()]))
            ->setRelation('exam', $exam->load('course'));
        $attempt->setRelation('answers', $exam->paper($questions)->map(fn (ExamQuestion $question, int $index) => (new StudentAnswer([
            'position' => $index + 1, 'option_order' => $question->optionOrder($exam->shuffle_options),
        ]))->forceFill(['id' => "preview-$index"])->setRelation('examQuestion', $question)));

        return view('learn.paper', ['attempt' => $attempt, 'preview' => true]);
    }

    /** @return array<string, mixed> */
    private function answers(Request $request): array
    {
        return $request->validate(['answers' => ['sometimes', 'array', 'max:1000']])['answers'] ?? [];
    }

    private function mine(Request $request, ExamAttempt $attempt): void
    {
        abort_unless($attempt->student_id === $this->student($request)->id, 404);
    }

    private function student(Request $request): Student
    {
        return $request->user()->student ?? abort(403);
    }

    private function own(Student $student): \Closure
    {
        return fn ($query) => $query->counted()->where('student_id', $student->id)->orderBy('number');
    }
}
