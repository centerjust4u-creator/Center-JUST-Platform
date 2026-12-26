<?php

namespace App\Http\Middleware;

use App\Models\Course;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** A signed-in student who follows a link to a course of another year is sent to the courses of their own year. */
class OwnYearOnly
{
    public function handle(Request $request, Closure $next): Response
    {
        $course = $request->route('course');
        // An unpublished course goes on, so that it looks the same as one that does not exist.
        if ($course instanceof Course && $course->isPublic() && ! $course->isFor($request->user())) {
            return redirect()->route('courses')->with('status', 'other-year');
        }

        return $next($request);
    }
}
