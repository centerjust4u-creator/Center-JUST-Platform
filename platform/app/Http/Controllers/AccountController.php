<?php

namespace App\Http\Controllers;

use App\Enums\InquiryTopic;
use App\Enums\StudyMode;
use App\Models\Course;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function show(Request $request): View|RedirectResponse
    {
        $user = $request->user()->load(['student.academicYear', 'roles']);
        $courses = Course::published()->forYearOf($user)->with('academicYear')->get();
        $wanted = $request->query('course', $request->session()->get('wanted_course'));
        // Chosen before signing in, or before registering with another year.
        if ($user->student && is_string($wanted) && Course::published()->where('slug', $wanted)->first()?->isFor($user) === false) {
            $request->session()->forget('wanted_course');

            return redirect()->route('courses')->with('status', 'other-year');
        }

        if ($user->student && $courses->firstWhere('slug', $wanted)?->acceptsPayments()) {
            $request->session()->forget('wanted_course');

            return redirect()->route('learn.join', $wanted);
        }

        return view('account.show', [
            'user' => $user,
            // The others have a price and are paid for on their own page.
            'courses' => $courses->where('is_enrollment_open', true)->reject->acceptsPayments(),
            'wanted' => $wanted,
            'requests' => $user->inquiries()->where('topic', InquiryTopic::PlaceRequest)->with('course')->latest()->get(),
        ]);
    }

    /** Staff turn two-step sign-in on and off here. Fortify handles the forms. */
    public function twoStep(Request $request): View
    {
        abort_unless($request->user()->isStaff(), 404);

        return view('account.two-step', ['user' => $request->user()]);
    }

    /** A request only: it never opens access to a course. The center confirms the place. */
    public function requestPlace(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless((bool) $user->student, 403);

        $data = $request->validateWithBag('place', [
            'course_id' => ['required', Rule::in(Course::published()->forYearOf($user)->where('is_enrollment_open', true)->pluck('id'))],
            'study_mode' => ['nullable', Rule::enum(StudyMode::class)],
            'message' => ['nullable', 'string', 'max:5000'],
        ]);

        $alreadyAsked = $user->inquiries()->where('topic', InquiryTopic::PlaceRequest)
            ->where('course_id', $data['course_id'])->whereNull('handled_at')->exists();
        if ($alreadyAsked) {
            throw ValidationException::withMessages([
                'course_id' => __('You have already asked for a place in this course. We will reply to you.'),
            ])->errorBag('place');
        }

        $user->inquiries()->create([
            ...$data,
            'topic' => InquiryTopic::PlaceRequest,
            'academic_year_id' => $user->student->academic_year_id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'locale' => app()->getLocale(),
        ]);
        $request->session()->forget('wanted_course');

        return redirect()->route('account')->with('status', 'place-requested');
    }
}
