<?php

namespace App\Filament\Resources\Exams\RelationManagers;

use App\Enums\CourseStatus;
use App\Enums\QuestionSelection;
use Filament\Resources\RelationManagers\RelationManager;
use Illuminate\Database\Eloquent\Model;

/** What the two lists on the exam page share. Only one of them shows, depending on how the questions are chosen. */
abstract class ExamPartRelationManager extends RelationManager
{
    protected const SELECTION = QuestionSelection::Manual;

    protected static bool $isLazy = false;

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return $ownerRecord->selection === static::SELECTION && auth()->user()->can('update', $ownerRecord);
    }

    public function isReadOnly(): bool
    {
        return false;
    }

    /** Asked again at every click: another person may have published the exam in the meantime. */
    protected function mayChange(): bool
    {
        $exam = $this->getOwnerRecord()->refresh();

        return $exam->status === CourseStatus::Draft && auth()->user()->can('update', $exam);
    }

    protected function canReorder(): bool
    {
        return $this->mayChange();
    }
}
