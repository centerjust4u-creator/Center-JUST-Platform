<?php

namespace App\Http\Controllers;

use App\Enums\StudyMode;
use App\Filament\Support\Uploads;
use App\Models\Course;
use App\Models\Payment;
use App\Models\PaymentProof;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Joining a course: the price, where to send the money, and the receipt. Nothing here opens a course. */
class PaymentController extends Controller
{
    public function index(Request $request): View
    {
        $student = $request->user()->student ?? abort(403);

        return view('learn.payments', [
            'payments' => $student->payments()->with(['course.academicYear', 'decisions', 'subscription'])->latest()->latest('id')->get(),
        ]);
    }

    public function create(Request $request, Course $course): View|RedirectResponse
    {
        if (! $request->user()->student) {
            return redirect($request->user()->homeUrl());
        }
        abort_unless($course->isPublic(), 404);
        if (! $course->acceptsPayments()) {
            return $course->is_enrollment_open
                ? redirect()->to(route('account', ['course' => $course->slug]).'#place')
                : redirect()->route('course', $course);
        }
        $student = $request->user()->student;
        $enrollment = $student->enrollments()->where('course_id', $course->id)->with('subscriptions')->first()?->setRelation('course', $course);

        return view('learn.join', [
            'course' => $course->load(['subject', 'instructors']),
            'enrollment' => $enrollment,
            'canPay' => ! $enrollment || $enrollment->canBeRenewed(),
            'waiting' => $student->payments()->pending()->where('course_id', $course->id)->first(),
            'megabytes' => intdiv(Uploads::receiptKilobytes(), 1024),
        ]);
    }

    public function store(Request $request, Course $course): RedirectResponse
    {
        $student = $request->user()->student ?? abort(403);
        abort_unless($course->isPublic(), 404);
        $enrollment = $student->enrollments()->where('course_id', $course->id)->with('subscriptions')->first()?->setRelation('course', $course);
        if (! $course->acceptsPayments() || ($enrollment && ! $enrollment->canBeRenewed())) {
            return redirect()->route('learn.join', $course);
        }

        $request->merge(['reference' => Payment::cleanReference((string) $request->string('reference'))]);
        $data = $request->validate([
            'price' => ['required', 'numeric'],
            'reference' => ['required', 'string', 'min:6', 'max:40'],
            'receipt' => ['required', File::types(array_keys(PaymentProof::TYPES))->max(Uploads::receiptKilobytes())],
            'study_mode' => ['nullable', Rule::enum(StudyMode::class)],
            'message' => ['nullable', 'string', 'max:5000'],
        ]);
        // The page may have been open since before the owner changed the price.
        if ((float) $data['price'] !== (float) $course->price_egp) {
            throw ValidationException::withMessages(['price' => __('The price of this course has changed. Please look at the new price before you continue.')]);
        }

        Payment::submit($student, $course, $request->only(['reference', 'study_mode', 'message']), $request->file('receipt'));
        $request->session()->forget('wanted_course');

        return redirect()->route('learn.payments')->with('status', 'payment-sent');
    }
}
