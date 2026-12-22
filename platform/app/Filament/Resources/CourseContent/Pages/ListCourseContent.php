<?php

namespace App\Filament\Resources\CourseContent\Pages;

use App\Filament\Resources\CourseContent\CourseContentResource;
use Filament\Resources\Pages\ListRecords;

class ListCourseContent extends ListRecords
{
    protected static string $resource = CourseContentResource::class;
}
