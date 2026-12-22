<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum QuestionType: string implements HasLabel
{
    case MultipleChoice = 'multiple-choice';
    case TrueFalse = 'true-false';
    case MultipleSelect = 'multiple-select';
    case ShortAnswer = 'short-answer';
    case Essay = 'essay';
    case Matching = 'matching';

    public function getLabel(): string
    {
        return match ($this) {
            self::MultipleChoice => __('Multiple choice'),
            self::TrueFalse => __('True or false'),
            self::MultipleSelect => __('Multiple select'),
            self::ShortAnswer => __('Short answer'),
            self::Essay => __('Essay'),
            self::Matching => __('Matching'),
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::MultipleChoice => __('Several choices, one is correct.'),
            self::TrueFalse => __('A statement the student judges.'),
            self::MultipleSelect => __('Several choices, one or more are correct. The student must find exactly the correct ones.'),
            self::ShortAnswer => __('A word or a short phrase. It is marked by itself when it equals an accepted answer. Other answers wait for you.'),
            self::Essay => __('A long written answer. You read it and give the marks.'),
            self::Matching => __('The student connects two lists. Each correct pair earns its share of the marks.'),
        };
    }

    /** The student picks from a list of choices. */
    public function hasChoices(): bool
    {
        return in_array($this, [self::MultipleChoice, self::TrueFalse, self::MultipleSelect], true);
    }
}
