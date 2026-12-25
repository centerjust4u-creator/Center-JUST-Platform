<?php

namespace App\Filament\Support;

use App\Models\Course;
use Illuminate\Contracts\Support\Htmlable;

/** The number of all courses, under the title of a page. */
trait ShowsTotalCourses
{
    /** Every course, whatever its publication and whatever the list below shows. */
    public function getSubheading(): Htmlable
    {
        return view('admin.total-courses', ['total' => Course::count()]);
    }
}
