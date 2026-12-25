<?php

namespace App\Http\Controllers;

use App\Enums\CourseLanguage;
use App\Enums\Term;
use App\Models\AcademicYear;
use App\Models\Course;
use App\Models\Instructor;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class WebsiteController extends Controller
{
    private const CARD = ['academicYear', 'subject', 'instructors'];

    public function home(): View
    {
        return view('pages.home', [
            'years' => $this->yearsWithCourses(),
            'featured' => Course::published()->where('is_featured', true)->with(self::CARD)->limit(3)->get(),
        ]);
    }

    public function programs(): View
    {
        return view('pages.programs', ['years' => $this->yearsWithCourses()]);
    }

    public function courses(Request $request): View
    {
        $years = AcademicYear::active()->get();
        $chosen = $years->firstWhere('slug', $request->query('year'));
        $shown = $chosen ? $years->where('id', $chosen->id) : $years;

        $language = (is_string($request->query('language')) ? CourseLanguage::tryFrom($request->query('language')) : null) ?? CourseLanguage::English;
        $taught = Course::published()->where('language', $language);
        $term = is_string($request->query('term')) ? Term::tryFrom($request->query('term')) : null;

        return view('pages.courses', [
            'years' => $years,
            'chosen' => $chosen,
            'shown' => $shown,
            'term' => $term,
            'language' => $language,
            'isEmpty' => $taught->clone()->doesntExist(),
            'hasTerms' => $term || $taught->clone()->whereNotNull('term')->exists(),
            'courses' => $taught->whereIn('academic_year_id', $shown->modelKeys())
                ->with(self::CARD)->get()->groupBy('academic_year_id'),
        ]);
    }

    public function course(Course $course): View
    {
        // An unpublished course looks the same as one that does not exist.
        abort_unless(Gate::allows('view', $course), 404);

        return view('pages.course', ['course' => $course->load(self::CARD)]);
    }

    public function instructors(): View
    {
        return view('pages.instructors', [
            'instructors' => Instructor::published()->with(['courses' => fn ($query) => $query->published()])->get(),
            'courses' => Course::published()->with('academicYear')->get(),
        ]);
    }

    /** @return Collection<int, AcademicYear> */
    private function yearsWithCourses(): Collection
    {
        return AcademicYear::active()->with(['courses' => fn ($query) => $query->published()])->get();
    }
}
