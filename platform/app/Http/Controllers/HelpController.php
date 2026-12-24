<?php

namespace App\Http\Controllers;

use App\Enums\InquiryTopic;
use App\Enums\NoticeKind;
use App\Models\Course;
use App\Models\Inquiry;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Help & Support: a student writes to the center or to an instructor, and reads the answers. */
class HelpController extends Controller
{
    public function index(Request $request): View
    {
        $student = $this->student($request);

        return view('learn.help', [
            'courses' => $this->openCourses($student),
            'topics' => InquiryTopic::forStudents(),
            'inquiries' => $student->requests()->with(['course', 'messages'])->latest('updated_at')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $student = $this->student($request);
        $data = $request->validate([
            'topic' => ['required', Rule::enum(InquiryTopic::class)->only(InquiryTopic::forStudents())],
            'course_id' => ['nullable', 'required_if:topic,'.InquiryTopic::CourseQuestion->value, Rule::in($this->openCourses($student)->pluck('id'))],
            'message' => ['required', 'string', 'max:5000'],
        ], ['course_id.required_if' => __('Choose the course you are asking about.')]);

        $user = $student->user;
        $inquiry = $user->inquiries()->create([
            ...$data, 'academic_year_id' => $student->academic_year_id,
            'name' => $user->name, 'email' => $user->email, 'phone' => $user->phone, 'locale' => app()->getLocale(),
        ]);

        return redirect()->route('learn.help.show', $inquiry)->with('status', 'message-sent');
    }

    public function show(Request $request, Inquiry $inquiry): View
    {
        $student = $this->own($request, $inquiry);
        $student->user->notices()->unread()->where('kind', NoticeKind::MessageAnswered)->where('link', route('learn.help.show', $inquiry, false))->update(['read_at' => now()]);

        return view('learn.conversation', ['inquiry' => $inquiry->load(['course', 'messages.author'])]);
    }

    public function reply(Request $request, Inquiry $inquiry): RedirectResponse
    {
        $this->own($request, $inquiry);
        $data = $request->validate(['message' => ['required', 'string', 'max:5000']]);
        $inquiry->writeAgain($data['message']);

        return redirect()->route('learn.help.show', $inquiry)->with('status', 'message-sent');
    }

    private function own(Request $request, Inquiry $inquiry): Student
    {
        $student = $this->student($request);
        abort_unless($inquiry->user_id === $student->user_id, 404);

        return $student;
    }

    private function openCourses(Student $student)
    {
        return Course::whereIn('id', $student->enrollments()->open()->select('course_id'))->orderBy('position')->get();
    }

    private function student(Request $request): Student
    {
        return $request->user()->student ?? abort(403);
    }
}
