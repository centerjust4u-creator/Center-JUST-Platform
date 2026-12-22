<?php

namespace App\Filament\Teach\Widgets;

use App\Models\LectureProgress;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class RecentStudy extends TableWidget
{
    protected static ?int $sort = 2;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->query(LectureProgress::query()->whereHas('lecture.course', fn ($query) => $query->taughtBy(auth()->user()))
                ->with(['student.user', 'lecture.course'])->latest('updated_at')->limit(8))
            ->heading(__('What your students studied last'))
            ->paginated(false)
            ->columns([
                TextColumn::make('student.user.name')->label(__('Student'))->weight('medium')->wrap(),
                TextColumn::make('lecture_title')->label(__('Lecture'))->wrap()->state(fn (LectureProgress $record) => $record->lecture->text('title'))
                    ->description(fn (LectureProgress $record) => $record->lecture->course->text('title')),
                TextColumn::make('state')->label(__('State'))->badge()->color(fn (LectureProgress $record) => $record->completed_at ? 'success' : 'warning')
                    ->state(fn (LectureProgress $record) => $record->completed_at ? __('Completed') : __('Started')),
                TextColumn::make('updated_at')->label(__('When'))->since()->visibleFrom('sm'),
            ])
            ->emptyStateIcon(Heroicon::OutlinedAcademicCap)
            ->emptyStateHeading(__('No student has opened a lecture yet'));
    }
}
