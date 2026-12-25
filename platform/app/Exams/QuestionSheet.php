<?php

namespace App\Exams;

use App\Enums\CourseStatus;
use App\Enums\Difficulty;
use App\Enums\QuestionType;
use App\Models\AcademicYear;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\Subject;
use App\Models\User;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use OpenSpout\Common\Entity\Cell\NumericCell;
use OpenSpout\Common\Entity\Cell\StringCell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Common\Exception\OpenSpoutException;
use OpenSpout\Reader\XLSX\Options as ReaderOptions;
use OpenSpout\Reader\XLSX\Reader;
use OpenSpout\Writer\XLSX\Options;
use OpenSpout\Writer\XLSX\Writer;

/** Questions in an Excel file: the empty form, the export, and the import. All three use the same columns. */
class QuestionSheet
{
    private const MAX_ROWS = 1000;

    private const LETTERS = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H'];

    /** The names on the sheet are English in both languages, so that a file works for everybody. */
    private const TYPES = [
        'multiple-choice' => 'Multiple choice', 'true-false' => 'True or false', 'multiple-select' => 'Multiple select',
        'short-answer' => 'Short answer', 'essay' => 'Essay', 'matching' => 'Matching',
    ];

    /** @return list<string> */
    private static function columns(): array
    {
        $choices = collect(self::LETTERS)->flatMap(fn (string $letter) => ["Choice $letter (English)", "Choice $letter (Arabic)"])->all();

        return ['Type', 'Question (English)', 'Question (Arabic)', 'Correct answer', 'Difficulty', 'Marks', 'Chapter', 'Topics', 'Academic year',
            'Explanation (English)', 'Explanation (Arabic)', ...$choices];
    }

    /** An empty sheet to fill in, with a second sheet that explains it. */
    public static function template(): string
    {
        return self::write(function (Writer $writer) {
            $writer->getCurrentSheet()->setName('Questions');
            $writer->addRow(self::header());
            $writer->addNewSheetAndMakeItCurrent()->setName('How to fill it');
            foreach ([
                __('Write your questions on the first sheet, one in each row. This sheet is only an explanation and is not read.'),
                __('Write each question and its choices in English, in Arabic, or in both.'),
                __('Type: Multiple choice, True or false, Multiple select, Short answer, Essay, or Matching.'),
                __('Correct answer: the letter of the choice, such as B. For Multiple select, all letters: A, C. For True or false: True or False.'),
                __('For Short answer, write every accepted answer in "Correct answer" with | between them. For Essay, leave it empty.'),
                __('For Matching, write each pair in a choice column with = between them, such as: Offer = A proposal to be bound'),
                __('Difficulty: Easy, Medium or Hard. Empty means Medium. Marks: empty means 1.'),
                __('Chapter and Topics must have the same names as in the platform. Write ; between two topics. They can stay empty.'),
                __('Examples:'),
            ] as $line) {
                $writer->addRow(self::row([$line]));
            }
            $writer->addRow(self::header());
            foreach ([
                ['Type' => 'Multiple choice', 'Question (English)' => 'Which of these is a source of law?', 'Question (Arabic)' => 'أي مما يلي مصدر من مصادر القانون؟', 'Correct answer' => 'B', 'Marks' => 2,
                    'Choice A (English)' => 'A newspaper', 'Choice A (Arabic)' => 'جريدة', 'Choice B (English)' => 'Legislation', 'Choice B (Arabic)' => 'التشريع'],
                ['Type' => 'True or false', 'Question (English)' => 'A contract needs an offer and an acceptance.', 'Correct answer' => 'True', 'Difficulty' => 'Easy'],
                ['Type' => 'Multiple select', 'Question (English)' => 'Which of these are part of a contract?', 'Correct answer' => 'A, C',
                    'Choice A (English)' => 'Offer', 'Choice B (English)' => 'Verdict', 'Choice C (English)' => 'Acceptance'],
                ['Type' => 'Short answer', 'Question (English)' => 'What do we call the party who brings a civil case?', 'Correct answer' => 'Claimant | Plaintiff'],
                ['Type' => 'Essay', 'Question (English)' => 'Discuss the difference between civil and criminal law.', 'Marks' => 10, 'Difficulty' => 'Hard'],
                ['Type' => 'Matching', 'Question (English)' => 'Match each term with its meaning.', 'Marks' => 2,
                    'Choice A (English)' => 'Offer = A proposal to be bound', 'Choice B (English)' => 'Acceptance = Agreement to the proposal'],
            ] as $example) {
                $writer->addRow(self::row(array_map(fn (string $column) => $example[$column] ?? '', self::columns())));
            }
        });
    }

    /** @param Builder<Question> $questions */
    public static function export(Builder $questions): string
    {
        return self::write(function (Writer $writer) use ($questions) {
            $writer->getCurrentSheet()->setName('Questions');
            $writer->addRow(self::header());
            foreach ($questions->with(['options', 'topics', 'chapter', 'academicYear'])->lazy(200) as $question) {
                $values = [
                    'Type' => self::TYPES[$question->type->value], 'Question (English)' => $question->text_en, 'Question (Arabic)' => $question->text_ar,
                    'Correct answer' => self::correctAnswer($question), 'Difficulty' => ucfirst($question->difficulty->value), 'Marks' => $question->marks,
                    'Chapter' => $question->chapter?->name_en, 'Topics' => $question->topics->pluck('name_en')->join('; '), 'Academic year' => $question->academicYear?->name_en,
                    'Explanation (English)' => $question->explanation_en, 'Explanation (Arabic)' => $question->explanation_ar,
                ];
                if (in_array($question->type, [QuestionType::MultipleChoice, QuestionType::MultipleSelect, QuestionType::Matching], true)) {
                    foreach ($question->options as $index => $option) {
                        foreach (['en' => 'English', 'ar' => 'Arabic'] as $locale => $language) {
                            $values['Choice '.self::LETTERS[$index]." ($language)"] = $question->type === QuestionType::Matching && filled($option["text_$locale"].$option["match_$locale"])
                                ? $option["text_$locale"].' = '.$option["match_$locale"] : $option["text_$locale"];
                        }
                    }
                }
                $writer->addRow(self::row(array_map(fn (string $column) => $values[$column] ?? '', self::columns())));
            }
        });
    }

    private static function correctAnswer(Question $question): string
    {
        return match ($question->type) {
            QuestionType::Essay, QuestionType::Matching => '',
            QuestionType::ShortAnswer => $question->options->pluck('text_en')->join(' | '),
            QuestionType::TrueFalse => $question->options->firstWhere('is_correct', true)->text_en,
            default => $question->options->map(fn (QuestionOption $option, int $index) => $option->is_correct ? self::LETTERS[$index] : null)->filter()->join(', '),
        };
    }

    /**
     * Adds the questions of a file, or none of them when a row has a mistake.
     *
     * @return array{added: int, skipped: int} skipped: already in the bank
     */
    public static function import(string $path, Subject $subject, CourseStatus $status, User $by): array
    {
        $rows = self::read($path);
        $chapters = $subject->chapters()->with('topics')->get();
        $years = AcademicYear::all();
        $problems = [];
        $result = ['added' => 0, 'skipped' => 0];

        DB::transaction(function () use ($rows, $subject, $status, $by, $chapters, $years, &$problems, &$result) {
            $known = $subject->questions()->get(['type', 'text_en', 'text_ar'])->mapWithKeys(fn (Question $question) => [self::key($question->type, $question->text_en, $question->text_ar) => true])->all();
            foreach ($rows as $number => $row) {
                try {
                    [$details, $options, $topics] = self::question($row, $chapters, $years);
                    $key = self::key($details['type'], $details['text_en'], $details['text_ar']);
                    if (isset($known[$key])) {
                        $result['skipped']++;

                        continue;
                    }
                    (new Question)->write([...$details, 'subject_id' => $subject->getKey(), 'status' => $status, 'created_by' => $by->getKey()], $options, $topics);
                    $known[$key] = true;
                    $result['added']++;
                } catch (ValidationException $refused) {
                    $problems[] = __('Row :number: :problem', ['number' => $number, 'problem' => collect($refused->errors())->flatten()->join(' ')]);
                }
            }
            if ($problems !== []) {
                throw ValidationException::withMessages(['file' => $problems]);
            }
        });

        return $result;
    }

    private static function key(QuestionType $type, ?string $english, ?string $arabic): string
    {
        return md5($type->value.'|'.Str::squish((string) $english).'|'.Str::squish((string) $arabic));
    }

    /**
     * @param  array<string, string>  $row
     * @return array{array<string, mixed>, list<array<string, mixed>>, list<string>}
     */
    private static function question(array $row, $chapters, $years): array
    {
        $cell = fn (string $column) => ($row[$column] ?? '') === '' ? null : $row[$column];
        $refuse = fn (string $problem) => throw ValidationException::withMessages(['row' => $problem]);
        $same = fn (?string $one, string $other) => $one !== null && Wording::simplify($one) === Wording::simplify($other);
        $named = fn ($records, string $name) => $records->first(fn ($record) => $same($record->name_en, $name) || $same($record->name_ar, $name));

        $type = collect(QuestionType::cases())->first(fn (QuestionType $type) => $same(self::TYPES[$type->value], (string) $cell('Type')))
            ?? $refuse(__('Write the type as on the second sheet, such as "Multiple choice".'));
        $difficulty = $cell('Difficulty') === null ? Difficulty::Medium
            : (Difficulty::tryFrom(Str::lower($cell('Difficulty'))) ?? $refuse(__('The difficulty must be Easy, Medium or Hard.')));
        $marks = $cell('Marks') ?? '1';
        if (! is_numeric($marks) || $marks <= 0 || $marks > 1000) {
            $refuse(__('The marks must be a number above 0.'));
        }
        foreach ($row as $text) {
            if (mb_strlen($text) > 5000) {
                $refuse(__('A text is longer than :max characters.', ['max' => 5000]));
            }
        }

        $chapter = $cell('Chapter') === null ? null : ($named($chapters, $cell('Chapter')) ?? $refuse(__('This subject has no chapter named ":name".', ['name' => $cell('Chapter')])));
        $topics = collect(explode(';', (string) $cell('Topics')))->map(trim(...))->filter()->map(function (string $name) use ($chapter, $named, $refuse) {
            $chapter ?? $refuse(__('Write the chapter of the topics too.'));

            return $named($chapter->topics, $name)?->id ?? $refuse(__('This chapter has no topic named ":name".', ['name' => $name]));
        })->values()->all();
        $year = $cell('Academic year') === null ? null : ($named($years, $cell('Academic year')) ?? $refuse(__('There is no academic year named ":name".', ['name' => $cell('Academic year')])));

        return [[
            'type' => $type, 'difficulty' => $difficulty, 'marks' => round((float) $marks, 2), 'chapter_id' => $chapter?->id, 'academic_year_id' => $year?->id,
            'text_en' => $cell('Question (English)'), 'text_ar' => $cell('Question (Arabic)'),
            'explanation_en' => $cell('Explanation (English)'), 'explanation_ar' => $cell('Explanation (Arabic)'),
        ], self::options($type, $cell, $refuse), $topics];
    }

    /** @return list<array<string, mixed>> */
    private static function options(QuestionType $type, \Closure $cell, \Closure $refuse): array
    {
        $answer = (string) $cell('Correct answer');
        if ($type === QuestionType::Essay) {
            return [];
        }
        if ($type === QuestionType::ShortAnswer) {
            return collect(explode('|', $answer))->map(trim(...))->filter()->map(fn (string $text) => ['text_en' => $text, 'is_correct' => true])->values()->all();
        }
        if ($type === QuestionType::TrueFalse) {
            return Question::trueFalse(match (Wording::simplify($answer)) {
                'true', 'صحيح', 'صح', '1' => true,
                'false', 'خطا', '0' => false,
                default => $refuse(__('The correct answer must be True or False.')),
            });
        }

        $options = [];
        foreach (self::LETTERS as $letter) {
            $english = $cell("Choice $letter (English)");
            $arabic = $cell("Choice $letter (Arabic)");
            if ($english === null && $arabic === null) {
                continue;
            }
            if ($type === QuestionType::Matching) {
                [$left, $right] = collect(['en' => $english, 'ar' => $arabic])->map(fn (?string $text) => array_pad(array_map(trim(...), explode('=', (string) $text, 2)), 2, null))->pipe(fn ($pairs) => [$pairs->map(fn ($pair) => $pair[0] ?: null), $pairs->map(fn ($pair) => $pair[1] ?: null)]);
                $options[$letter] = ['text_en' => $left['en'], 'text_ar' => $left['ar'], 'match_en' => $right['en'], 'match_ar' => $right['ar']];
            } else {
                $options[$letter] = ['text_en' => $english, 'text_ar' => $arabic, 'is_correct' => false];
            }
        }
        if ($type !== QuestionType::Matching) {
            foreach (preg_split('/[^\p{L}\p{N}]+/u', Str::upper($answer), flags: PREG_SPLIT_NO_EMPTY) as $letter) {
                isset($options[$letter]) || $refuse(__('The correct answer ":answer" is not one of the choices. Write its letter, such as B.', ['answer' => $letter]));
                $options[$letter]['is_correct'] = true;
            }
        }

        return array_values($options);
    }

    /** @return array<int, array<string, string>> the filled rows by their number in the file */
    private static function read(string $path): array
    {
        // Empty rows are kept, so that the row numbers are those the person sees in Excel.
        $options = new ReaderOptions;
        $options->SHOULD_PRESERVE_EMPTY_ROWS = true;
        $reader = new Reader($options);
        $rows = [];
        $columns = null;
        try {
            $reader->open($path);
            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $number => $row) {
                    $values = array_map(self::text(...), $row->toArray());
                    if (implode('', $values) === '') {
                        continue;
                    }
                    if ($columns === null) {
                        $columns = $values;
                        if (array_diff(['Type', 'Question (English)', 'Question (Arabic)', 'Correct answer'], $columns)) {
                            throw ValidationException::withMessages(['file' => __('The first row must hold the column names of the empty Excel file. Please download that file and fill it in.')]);
                        }

                        continue;
                    }
                    if (count($rows) === self::MAX_ROWS) {
                        throw ValidationException::withMessages(['file' => __('A file can hold at most :count questions. Please divide it.', ['count' => self::MAX_ROWS])]);
                    }
                    $rows[$number] = array_combine($columns, array_slice(array_pad($values, count($columns), ''), 0, count($columns)));
                }
                break;
            }
        } catch (OpenSpoutException|\ValueError) {
            throw ValidationException::withMessages(['file' => __('This file cannot be read. Save it as an Excel workbook (.xlsx) and try again.')]);
        } finally {
            $reader->close();
        }
        if ($rows === []) {
            throw ValidationException::withMessages(['file' => __('The file has no questions on its first sheet.')]);
        }

        return $rows;
    }

    private static function text(mixed $value): string
    {
        return match (true) {
            is_bool($value) => $value ? 'True' : 'False',
            $value instanceof DateTimeInterface => $value->format('Y-m-d'),
            $value instanceof \DateInterval => '',
            default => trim((string) $value),
        };
    }

    private static function header(): Row
    {
        return new Row(array_map(fn (string $name) => new StringCell($name, null), self::columns()), (new Style)->setFontBold()->setBackgroundColor('F5D77F'));
    }

    /** Texts are written as texts: one that begins with "=" must never become a formula. */
    private static function row(array $values): Row
    {
        return new Row(array_map(fn (mixed $value) => is_numeric($value) && ! is_string($value) ? new NumericCell($value, null) : new StringCell((string) $value, null), $values));
    }

    /** @return string the path of a temporary file */
    private static function write(\Closure $fill): string
    {
        $options = new Options;
        $options->setColumnWidth(18, 1);
        $options->setColumnWidthForRange(50, 2, 3);
        $options->setColumnWidthForRange(20, 4, 27);
        $writer = new Writer($options);
        $writer->openToFile($path = tempnam(sys_get_temp_dir(), 'questions'));
        $fill($writer);
        $writer->close();

        return $path;
    }
}
