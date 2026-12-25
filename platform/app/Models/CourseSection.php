<?php

namespace App\Models;

use App\Models\Concerns\Bilingual;
use App\Models\Concerns\HasPosition;
use App\Models\Concerns\RecordsChanges;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/** Courses were once divided into sections. Quizzes took their place; the old rows are kept, so that the activity record can still name them. */
class CourseSection extends Model
{
    use Bilingual, HasPosition, HasUuids, RecordsChanges;

    protected $guarded = [];
}
