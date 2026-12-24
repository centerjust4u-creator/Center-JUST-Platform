<?php

namespace App\Enums;

use Filament\Support\Contracts\HasDescription;
use Filament\Support\Contracts\HasLabel;

/** How an exam gets its questions. */
enum QuestionSelection: string implements HasDescription, HasLabel
{
    case Manual = 'manual';
    case Random = 'random';

    public function getLabel(): string
    {
        return match ($this) {
            self::Manual => __('I choose the questions'),
            self::Random => __('Draw the questions at random'),
        };
    }

    public function getDescription(): string
    {
        return match ($this) {
            self::Manual => __('You pick them from the question bank, or let the system suggest some and change what you like.'),
            self::Random => __('You say how many questions to draw from each topic or difficulty, and the marks for each.'),
        };
    }
}
