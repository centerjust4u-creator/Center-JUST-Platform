<?php

namespace App\Filament\Resources\Students\RelationManagers;

use App\Filament\Resources\Enrollments\EnrollmentResource;
use App\Filament\Support\AccessActions;
use App\Models\Enrollment;
use Filament\Actions\ActionGroup;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class EnrollmentsRelationManager extends RelationManager
{
    protected static string $relationship = 'enrollments';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('Courses');
    }

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading(__('Courses this student can open'))
            ->modifyQueryUsing(fn ($query) => $query->select('enrollments.*')->withProgress()->with(['student.user', 'course', 'subscriptions']))
            ->columns(EnrollmentResource::columns(student: false))
            ->headerActions([AccessActions::give(fn () => $this->getOwnerRecord())])
            ->recordActions([ActionGroup::make([AccessActions::extend(), AccessActions::stop()])])
            ->recordUrl(fn (Enrollment $record) => EnrollmentResource::getUrl('view', ['record' => $record]))
            ->emptyStateHeading(__('No courses yet'))
            ->emptyStateDescription(__('Press "Open a course" after the student has paid.'));
    }
}
