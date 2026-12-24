<?php

namespace App\Filament\Resources\Exams;

use App\Filament\Resources\Questions\QuestionResource;
use App\Models\Exam;
use App\Models\Question;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Table;

/** The list in the "Choose questions" window: what the exam could still use. */
class QuestionPicker
{
    public static function configure(Table $table): Table
    {
        $exam = fn () => Exam::with('course.subject')->findOrFail($table->getArguments()['exam']);

        return $table
            ->query(function () use ($exam) {
                $exam = $exam();
                abort_unless(auth()->user()->can('update', $exam), 403);

                return Question::usableIn($exam->course)->whereNotIn('id', $exam->questions()->select('question_id'))->with(['subject', 'chapter', 'topics']);
            })
            ->defaultSort('created_at', 'desc')
            ->columns(QuestionResource::columns())
            ->filters(QuestionResource::filters(fn () => $exam()->course->subject), FiltersLayout::AboveContentCollapsible)
            ->filtersFormColumns(['sm' => 2, 'lg' => 4])
            ->defaultPaginationPageOption(10)
            ->emptyStateHeading(__('No questions to choose'))
            ->emptyStateDescription(__('Published questions of this subject appear here.'));
    }
}
