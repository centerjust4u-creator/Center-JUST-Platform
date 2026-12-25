<?php

namespace App\Filament\Resources\Subjects\Pages;

use App\Filament\Resources\Subjects\SubjectResource;
use App\Models\Course;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Contracts\Support\Htmlable;

class ListSubjects extends ListRecords
{
    protected static string $resource = SubjectResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }

    /** Every course, whatever its publication and whichever subjects the list shows. */
    public function getSubheading(): Htmlable
    {
        return view('admin.total-courses', ['total' => Course::count()]);
    }
}
