<?php

namespace App\Filament\Resources\Exams;

use App\Enums\Difficulty;
use App\Enums\QuestionType;
use App\Models\Chapter;
use App\Models\Exam;
use App\Models\ExamRule;
use App\Models\Question;
use App\Models\Topic;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Database\Eloquent\Builder;

/** Which kind of questions to take, and how many. For drawn exams, and for suggestions in the others. */
class RuleFields
{
    /** @return list<mixed> */
    public static function all(Exam $exam, bool $marksRequired): array
    {
        return [
            Select::make('chapter_id')->label(__('Chapter'))->placeholder(__('Any'))->live()
                ->options(fn () => Chapter::where('subject_id', $exam->course->subject_id)->orderBy('position')->get()->mapWithKeys(fn (Chapter $chapter) => [$chapter->id => $chapter->text('name')]))
                ->afterStateUpdated(fn (Set $set) => $set('topic_id', null)),
            Select::make('topic_id')->label(__('Topic'))->placeholder(__('Any'))->live()
                ->options(fn (Get $get) => Topic::where('chapter_id', $get('chapter_id'))->orderBy('position')->get()->mapWithKeys(fn (Topic $topic) => [$topic->id => $topic->text('name')])),
            Select::make('difficulty')->label(__('Difficulty'))->placeholder(__('Any'))->options(Difficulty::class)->live(),
            Select::make('type')->label(__('Type'))->placeholder(__('Any'))->options(QuestionType::class)->live(),
            TextInput::make('count')->label(__('How many questions'))->integer()->minValue(1)->maxValue(300)->default(10)->required(),
            TextInput::make('marks')->label(__('Marks for each question'))->numeric()->minValue(0.25)->maxValue(1000)->step('0.25')->required($marksRequired)->default($marksRequired ? 1 : null)
                ->helperText($marksRequired ? __('The same for each of them, so that every paper has the same total.') : __('Empty means the marks from the question bank.')),
            TextEntry::make('found')->hiddenLabel()->columnSpanFull()->weight('medium')
                ->state(fn (Get $get) => __(':count published questions fit this choice.', ['count' => self::unused(self::rule($exam, [
                    'chapter_id' => $get('chapter_id'), 'topic_id' => $get('topic_id'), 'difficulty' => $get('difficulty'), 'type' => $get('type'),
                ]))->count()])),
        ];
    }

    /** The questions that fit and are not in the exam yet. @return Builder<Question> */
    public static function unused(ExamRule $rule): Builder
    {
        return $rule->pool()->whereNotIn('id', $rule->exam->questions()->select('question_id'));
    }

    /** @param array<string, mixed> $data */
    public static function rule(Exam $exam, array $data): ExamRule
    {
        return (new ExamRule(array_map(fn ($value) => $value === '' ? null : $value, $data)))->setRelation('exam', $exam);
    }
}
