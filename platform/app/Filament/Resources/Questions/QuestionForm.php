<?php

namespace App\Filament\Resources\Questions;

use App\Enums\CourseStatus;
use App\Enums\Difficulty;
use App\Enums\QuestionType;
use App\Filament\Support\Fields;
use App\Models\Chapter;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\Subject;
use App\Models\Topic;
use App\Models\User;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Exceptions\Halt;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;

/** The form of a question. The answer part changes with the type. */
class QuestionForm
{
    public static function configure(Schema $schema): Schema
    {
        $is = fn (QuestionType ...$types) => fn (Get $get) => in_array(self::type($get), $types, true);

        return $schema->columns(1)->components([
            Section::make(__('Where it belongs'))->columns(['sm' => 2, 'lg' => 4])->components([
                Select::make('subject_id')->label(__('Subject'))->required()->searchable()->live()
                    ->options(fn () => QuestionResource::subjectChoices())
                    ->afterStateUpdated(function (Set $set) {
                        $set('chapter_id', null);
                        $set('academic_year_id', null);
                        $set('topics', []);
                    }),
                Select::make('academic_year_id')->label(__('Academic year'))->placeholder(__('Every year of this subject'))
                    ->options(fn (Get $get) => Subject::find($get('subject_id'))?->academicYears()->orderBy('position')->get()->mapWithKeys(fn ($year) => [$year->id => $year->text('name')])),
                Select::make('chapter_id')->label(__('Chapter'))->live()
                    ->options(fn (Get $get) => Chapter::where('subject_id', $get('subject_id'))->orderBy('position')->get()->mapWithKeys(fn (Chapter $chapter) => [$chapter->id => $chapter->text('name')]))
                    ->placeholder(fn (Get $get) => filled($get('subject_id')) && Chapter::where('subject_id', $get('subject_id'))->doesntExist() ? __('This subject has no chapters yet') : null)
                    ->afterStateUpdated(fn (Set $set) => $set('topics', [])),
                Select::make('topics')->label(__('Topics'))->multiple()
                    ->options(fn (Get $get) => Topic::where('chapter_id', $get('chapter_id'))->orderBy('position')->get()->mapWithKeys(fn (Topic $topic) => [$topic->id => $topic->text('name')])),
            ]),
            Section::make(__('Question'))->columns(2)->components([
                Select::make('type')->label(__('Type'))->options(QuestionType::class)->default(QuestionType::MultipleChoice)->required()->live()->selectablePlaceholder(false)
                    ->helperText(fn (Get $get) => self::type($get)?->description()),
                Section::make()->contained(false)->columns(2)->components([
                    Select::make('difficulty')->label(__('Difficulty'))->options(Difficulty::class)->default(Difficulty::Medium)->required()->selectablePlaceholder(false),
                    TextInput::make('marks')->label(__('Marks'))->numeric()->minValue(0.25)->maxValue(1000)->step('0.25')->default(1)->required(),
                ]),
                ...Fields::wording('text', __('Question in English'), __('Question in Arabic'), 3),
            ])->description(__('Write it in English, in Arabic, or in both. If one language is empty, every student sees the other one.')),
            Section::make(__('Answer'))->components([
                Repeater::make('choices')->label(__('Choices'))->visible($is(QuestionType::MultipleChoice, QuestionType::MultipleSelect))
                    ->schema([
                        ...Fields::wording('text', __('English'), __('Arabic')),
                        Toggle::make('is_correct')->label(__('This is a correct answer'))->columnSpanFull(),
                    ])->columns(2)->defaultItems(4)->maxItems(Question::MAX_OPTIONS)->addActionLabel(__('Add a choice'))->reorderableWithButtons(),
                Radio::make('is_true')->label(__('The statement is'))->options(['1' => __('True'), '0' => __('False')])->inline()->required()
                    ->visible($is(QuestionType::TrueFalse)),
                Textarea::make('accepted')->label(__('Accepted answers, one on each line'))->rows(4)->maxLength(5000)->visible($is(QuestionType::ShortAnswer))->extraInputAttributes(['dir' => 'auto'])
                    ->helperText(__('Capital letters, extra spaces and punctuation make no difference. Leave it empty to mark every answer yourself.')),
                Repeater::make('pairs')->label(__('Pairs'))->visible($is(QuestionType::Matching))
                    ->schema([
                        ...Fields::wording('text', __('Item in English'), __('Item in Arabic')),
                        ...Fields::wording('match', __('Its match in English'), __('Its match in Arabic')),
                    ])->columns(2)->defaultItems(3)->maxItems(Question::MAX_OPTIONS)->addActionLabel(__('Add a pair'))->reorderable(false)
                    ->helperText(__('Students see the matches in a mixed order.')),
                Section::make()->contained(false)->columns(2)->components(Fields::wording('explanation', __('Explanation in English'), __('Explanation in Arabic'), 3))
                    ->description(fn (Get $get) => self::type($get) === QuestionType::Essay
                        ? __('A model answer. You see it while marking, and students see it with the correct answers.')
                        : __('Why the answer is correct. Students see it with the correct answers. It can stay empty.')),
            ]),
            Section::make(__('Publication'))->components([
                Radio::make('status')->hiddenLabel()->options(CourseStatus::class)->default(CourseStatus::Published)->required()->descriptions([
                    CourseStatus::Draft->value => __('Not finished. Exams cannot use it yet.'),
                    CourseStatus::Published->value => __('Ready for exams. Students see it only inside an exam.'),
                    CourseStatus::Archived->value => __('No longer offered for new exams. Earlier exams keep it.'),
                ]),
            ]),
        ]);
    }

    private static function type(Get $get): ?QuestionType
    {
        $type = $get('type');

        return $type instanceof QuestionType ? $type : QuestionType::tryFrom((string) $type);
    }

    /** What the form shows for a saved question. @return array<string, mixed> */
    public static function fill(Question $question): array
    {
        $options = $question->options->map(fn (QuestionOption $option) => $option->only(['text_en', 'text_ar', 'match_en', 'match_ar', 'is_correct']))->all();

        return [
            'topics' => $question->topics->modelKeys(),
            ...match ($question->type) {
                QuestionType::MultipleChoice, QuestionType::MultipleSelect => ['choices' => $options],
                QuestionType::TrueFalse => ['is_true' => $options[0]['is_correct'] ? '1' : '0'],
                QuestionType::ShortAnswer => ['accepted' => implode("\n", array_column($options, 'text_en'))],
                QuestionType::Matching => ['pairs' => $options],
                QuestionType::Essay => [],
            },
        ];
    }

    /** Saves the form, or keeps it open and says what is wrong. */
    public static function save(Question $question, array $data, User $by): Question
    {
        $type = $data['type'] instanceof QuestionType ? $data['type'] : QuestionType::from($data['type']);
        $filled = fn (array $row) => Arr::first($row, fn ($value) => is_string($value) && trim($value) !== '') !== null || ($row['is_correct'] ?? false);
        $options = match ($type) {
            QuestionType::MultipleChoice, QuestionType::MultipleSelect => array_filter($data['choices'] ?? [], $filled),
            QuestionType::TrueFalse => Question::trueFalse((bool) $data['is_true']),
            QuestionType::ShortAnswer => array_map(fn (string $line) => ['text_en' => trim($line), 'is_correct' => true], array_filter(explode("\n", $data['accepted'] ?? ''), fn (string $line) => trim($line) !== '')),
            QuestionType::Matching => array_filter($data['pairs'] ?? [], $filled),
            QuestionType::Essay => [],
        };
        $details = Arr::except($data, ['choices', 'is_true', 'accepted', 'pairs', 'topics']);
        try {
            return $question->write([...$details, ...($question->exists ? [] : ['created_by' => $by->getKey()])], $options, $data['topics'] ?? []);
        } catch (ValidationException $refused) {
            Notification::make()->danger()->title(__('The question is not saved yet'))->body(collect($refused->errors())->flatten()->join(' '))->persistent()->send();

            throw new Halt;
        }
    }
}
