<?php

namespace App\Filament\Resources\Subjects\RelationManagers;

use App\Filament\Resources\Courses\CourseResource;
use App\Filament\Support\Fields;
use App\Models\Course;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/** Only a list with links: courses are changed on their own page. */
class CoursesRelationManager extends RelationManager
{
    protected static string $relationship = 'courses';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('Courses and instructors');
    }

    public function table(Table $table): Table
    {
        return $table
            ->modelLabel(__('course'))
            ->pluralModelLabel(__('courses'))
            ->heading(__('Courses and instructors'))
            ->modifyQueryUsing(fn ($query) => $query->with(['academicYear', 'instructors']))
            ->columns([
                Fields::nameColumn(__('Course'), 'title'),
                TextColumn::make('year')->label(__('Academic year'))->state(fn (Course $record) => $record->academicYear->text('name')),
                TextColumn::make('teachers')->label(__('Instructors'))->placeholder(__('Not chosen yet'))->wrap()
                    ->state(fn (Course $record) => $record->instructors->map->text('name')->all()),
                TextColumn::make('status')->label(__('Publication'))->badge(),
            ])
            ->recordUrl(fn (Course $record) => CourseResource::canEdit($record) ? CourseResource::getUrl('edit', ['record' => $record]) : null)
            ->emptyStateHeading(__('No courses for this subject yet'));
    }
}
