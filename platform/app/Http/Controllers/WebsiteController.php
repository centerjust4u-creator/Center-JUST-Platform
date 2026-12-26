<?php

namespace App\Http\Controllers;

use App\Enums\CourseLanguage;
use App\Enums\Term;
use App\Models\AcademicYear;
use App\Models\Course;
use App\Models\Instructor;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class WebsiteController extends Controller
{
    private const CARD = ['academicYear', 'subject', 'instructors'];

    public function home(Request $request): View
    {
        $user = $request->user();

        return view('pages.home', [
            'years' => $this->yearsWithCourses($user),
            'featured' => Course::published()->forYearOf($user)->where('is_featured', true)->with(self::CARD)->limit(3)->get(),
        ]);
    }

    public function programs(Request $request): View
    {
        return view('pages.programs', ['years' => $this->yearsWithCourses($request->user())]);
    }

    public function courses(Request $request): View
    {
        $user = $request->user();
        $years = AcademicYear::active()->forYearOf($user)->get();
        $own = $user?->student !== null;
        $chosen = $own ? null : $years->firstWhere('slug', $request->query('year'));
        $shown = $chosen ? $years->where('id', $chosen->id) : $years;

        $language = (is_string($request->query('language')) ? CourseLanguage::tryFrom($request->query('language')) : null) ?? CourseLanguage::English;
        $term = is_string($request->query('term')) ? Term::tryFrom($request->query('term')) : null;

        return view('pages.courses', [
            'years' => $years,
            'own' => $own,
            'chosen' => $chosen,
            'shown' => $shown,
            'term' => $term,
            'language' => $language,
            'total' => Course::published()->forYearOf($user)->count(),
            'hasTerms' => $term || Course::published()->forYearOf($user)->whereNotNull('term')->exists(),
            'courses' => Course::published()->forYearOf($user)->whereIn('academic_year_id', $shown->modelKeys())
                ->with(self::CARD)->get()->groupBy('academic_year_id'),
        ]);
    }

    public function course(Course $course): View
    {
        // An unpublished course looks the same as one that does not exist.
        abort_unless(Gate::allows('view', $course), 404);

        return view('pages.course', ['course' => $course->load(self::CARD)]);
    }

    public function instructors(Request $request): View
    {
        return view('pages.instructors', [
            'instructors' => Instructor::published()->get(),
            'courses' => Course::published()->forYearOf($request->user())->with('academicYear')->get(),
        ]);
    }

    /** @return Collection<int, AcademicYear> */
    private function yearsWithCourses(?User $user): Collection
    {
        return AcademicYear::active()->forYearOf($user)->with(['courses' => fn ($query) => $query->published()])->get();
    }
}
