<?php

namespace App\Http\Controllers;

use App\Enums\InquiryTopic;
use App\Models\AcademicYear;
use App\Models\Course;
use App\Models\Inquiry;
use App\Rules\PhoneNumber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ContactController extends Controller
{
    public function create(Request $request): View
    {
        $user = $request->user();
        $courses = Course::published()->forYearOf($user)->with('academicYear')->get();
        $course = $courses->firstWhere('slug', $request->query('course'));
        $years = AcademicYear::active()->forYearOf($user)->get();

        return view('pages.contact', [
            'years' => $years,
            'courses' => $courses,
            'course' => $course,
            'year' => $course?->academicYear ?? ($user?->student ? $years->first() : $years->firstWhere('slug', $request->query('year'))),
            'topic' => InquiryTopic::tryFrom((string) $request->string('topic')),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email:rfc,filter', 'max:255'],
            'phone' => ['required', 'string', new PhoneNumber],
            'topic' => ['required', Rule::enum(InquiryTopic::class)->only(InquiryTopic::forContactForm())],
            'academic_year_id' => ['nullable', 'uuid', Rule::in(AcademicYear::forYearOf($request->user())->pluck('id'))],
            'course_id' => ['nullable', Rule::in(Course::published()->forYearOf($request->user())->pluck('id'))],
            'message' => ['required', 'string', 'max:5000'],
        ]);

        Inquiry::create([...$data, 'user_id' => $request->user()?->id, 'locale' => app()->getLocale()]);

        return redirect()->route('contact')->with('status', 'message-sent');
    }
}
