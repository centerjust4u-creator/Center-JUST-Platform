<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Exam;
use App\Models\Lecture;
use App\Models\LectureProgress;
use App\Models\Material;
use App\Models\Student;
use App\Models\VideoAgreement;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** The students' learning portal. Staff can open the course and lecture pages of their courses to see them as a student does. */
class LearnController extends Controller
{
    /** A video counts as watched at this part of its length, because few people sit through the closing seconds. */
    private const WATCHED = 0.9;

    public function dashboard(Request $request): View|RedirectResponse
    {
        if (! $request->user()->student) {
            return redirect($request->user()->homeUrl());
        }
        $student = $request->user()->student->load('academicYear');
        $open = $this->enrollments($student)->filter->isOpen();
        $courses = $open->pluck('course_id');

        return view('learn.dashboard', [
            'student' => $student,
            'enrollments' => $open,
            'payments' => $student->paymentNews(),
            'announcements' => Announcement::visibleTo($student)->where('sent_at', '>', now()->subDays(30))
                ->with(['notices' => fn ($query) => $query->where('user_id', $student->user_id)])->latest('sent_at')->limit(3)->get(),
            'exams' => Exam::published()->whereIn('course_id', $courses)->where(fn ($query) => $query->whereNull('closes_at')->orWhere('closes_at', '>', now()))
                ->with(['course', 'attempts' => fn ($query) => $query->counted()->where('student_id', $student->id)])->orderBy('opens_at')->get()
                ->filter(fn (Exam $exam) => $exam->attempts->count() < $exam->attempts_allowed || $exam->attempts->contains->isRunning())->take(5),
            'results' => $student->examAttempts()->released()->with('exam.course')->latest('submitted_at')->limit(5)->get(),
            'continue' => $student->progress()->whereNull('completed_at')
                ->whereHas('lecture', fn ($query) => $query->open()->whereIn('course_id', $courses))
                ->with('lecture.course')->latest('updated_at')->first(),
            'recent' => Lecture::open()->whereIn('course_id', $courses)->with(['course', 'video', 'progress' => $this->own($student)])
                ->orderByRaw('coalesce(available_from, created_at) desc')->limit(5)->get(),
            'materials' => Material::open()->whereIn('course_id', $courses)->with('course')->latest()->limit(5)->get(),
        ]);
    }

    public function courses(Request $request): View
    {
        $student = $this->student($request);

        return view('learn.courses', ['enrollments' => $this->enrollments($student), 'payments' => $student->paymentNews()]);
    }

    public function course(Request $request, Course $course): View
    {
        $student = $request->user()->student;
        $staff = Gate::allows('manageContent', $course);
        abort_unless($staff || $student?->canStudy($course), 403);

        $course->load([
            'subject', 'instructors', 'academicYear',
            'sections.lectures' => fn ($query) => $query->published()->with(['video', 'progress' => $this->own($student)]),
            'materials' => fn ($query) => $query->whereNull('lecture_id')->open(),
        ]);
        $course->sections->flatMap->lectures->each->setRelation('course', $course);

        return view('learn.course', [
            'course' => $course,
            'sections' => $course->sections->filter(fn ($section) => $section->lectures->isNotEmpty()),
            'enrollment' => $staff ? null : $this->enrollments($student)->firstWhere('course_id', $course->id),
        ]);
    }

    public function lectures(Request $request): View
    {
        return view('learn.lectures', $this->filtered($request, fn (Student $student, $courses) => Lecture::open()
            ->join('course_sections', 'course_sections.id', '=', 'lectures.course_section_id')->select('lectures.*')
            ->whereIn('lectures.course_id', $courses)->with(['section', 'video', 'progress' => $this->own($student)])
            ->orderBy('course_sections.position')->orderBy('lectures.position')->get()));
    }

    public function materials(Request $request): View
    {
        return view('learn.materials', $this->filtered($request, fn (Student $student, $courses) => Material::open()
            ->whereIn('course_id', $courses)->with('lecture')->orderBy('position')->get()));
    }

    public function progress(Request $request): View
    {
        $student = $this->student($request);

        return view('learn.progress', [
            'enrollments' => $this->enrollments($student),
            'results' => $student->examAttempts()->released()->with('exam.course')->oldest('submitted_at')->get()->groupBy('exam.course_id'),
            'done' => $student->progress()->whereNotNull('completed_at')->with('lecture.course')->latest('completed_at')->limit(20)->get(),
        ]);
    }

    public function lecture(Request $request, Lecture $lecture): View
    {
        Gate::authorize('view', $lecture);
        $student = $request->user()->student;
        $lecture->load(['course', 'section', 'video', 'materials' => fn ($query) => $query->open()]);

        // In the order of the course page: by section, then by lecture.
        $all = $lecture->course->sections()->with(['lectures' => fn ($query) => $query->open()])->get()->flatMap->lectures;
        $index = $all->search(fn (Lecture $other) => $other->is($lecture));

        $staff = Gate::allows('manageContent', $lecture->course);

        return view('learn.lecture', [
            'mustAccept' => ! $staff && VideoAgreement::isMissingFor($student) ? VideoAgreement::version() : null,
            'lecture' => $lecture,
            'previous' => $index === false ? null : $all->get($index - 1),
            'next' => $index === false ? null : $all->get($index + 1),
            'tracked' => $staff ? null : $lecture->progress()->firstOrNew(['student_id' => $student->id]),
        ]);
    }

    /** The student's yes to the rule about the videos. */
    public function acceptVideoRule(Request $request, Lecture $lecture): RedirectResponse
    {
        Gate::authorize('study', $lecture);
        $request->validate(['accept' => ['accepted']], ['accept.accepted' => __('Please accept the rule to watch the video.')]);
        // If the words changed while the page was open, the page shows the new ones first.
        if ($request->input('version') === VideoAgreement::version()) {
            VideoAgreement::accept($request->user()->student);
        }

        return redirect()->route('learn.lecture', $lecture);
    }

    /** Sent by the player every few seconds. */
    public function saveProgress(Request $request, Lecture $lecture): JsonResponse
    {
        $progress = $this->ownProgress($request, $lecture);
        $data = $request->validate([
            'position' => ['required', 'integer', 'min:0', 'max:86400'],
            'duration' => ['required', 'integer', 'min:1', 'max:86400'],
        ]);
        $progress->position_seconds = $data['position'];
        if ($data['position'] >= $data['duration'] * self::WATCHED) {
            $progress->completed_at ??= now();
        }
        $progress->save();

        return response()->json(['completed' => $progress->completed_at !== null]);
    }

    /** The student's own button, for lectures without a video or watched elsewhere. */
    public function complete(Request $request, Lecture $lecture): RedirectResponse
    {
        $this->ownProgress($request, $lecture)
            ->fill(['completed_at' => $request->boolean('completed') ? now() : null])->save();

        return redirect()->route('learn.lecture', $lecture);
    }

    private function ownProgress(Request $request, Lecture $lecture): LectureProgress
    {
        Gate::authorize('study', $lecture);

        // createOrFirst: two saves at the same moment must not collide.
        return $lecture->progress()->createOrFirst(['student_id' => $request->user()->student->id]);
    }

    private function student(Request $request): Student
    {
        return $request->user()->student ?? abort(403);
    }

    /** @return Collection<int, Enrollment> */
    private function enrollments(Student $student): Collection
    {
        return $student->enrollments()->select('enrollments.*')->withProgress()
            ->whereHas('course', fn ($query) => $query->where('status', '!=', 'draft'))
            ->with(['subscriptions', 'course.subject', 'course.instructors', 'course.academicYear'])
            ->withCount(['materials as materials_total' => fn ($query) => $query->open()])
            ->get()->sortBy('course.position')->values();
    }

    private function own(?Student $student): \Closure
    {
        return fn ($query) => $query->where('student_id', $student?->id);
    }

    /** One list for all open courses, which the student can narrow to one course. */
    private function filtered(Request $request, \Closure $items): array
    {
        $student = $this->student($request);
        $courses = $this->enrollments($student)->filter->isOpen()->map->course->values();
        $chosen = $courses->firstWhere('slug', $request->query('course'));
        $shown = $chosen ? $courses->where('id', $chosen->id) : $courses;

        return ['courses' => $courses, 'chosen' => $chosen, 'shown' => $shown, 'items' => $items($student, $shown->pluck('id'))->groupBy('course_id')];
    }
}
