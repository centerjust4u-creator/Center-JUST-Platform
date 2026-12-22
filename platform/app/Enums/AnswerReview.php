<?php

namespace App\Enums;

use Filament\Support\Contracts\HasDescription;
use Filament\Support\Contracts\HasLabel;

/** When a student may see the correct answers. Never before the student's own result is out. */
enum AnswerReview: string implements HasDescription, HasLabel
{
    case Never = 'never';
    case AfterClose = 'after-close';
    case WithResult = 'with-result';

    public function getLabel(): string
    {
        return match ($this) {
            self::Never => __('Never'),
            self::AfterClose => __('After the exam has closed for everybody'),
            self::WithResult => __('Together with the result'),
        };
    }

    public function getDescription(): string
    {
        return match ($this) {
            self::Never => __('Students see only their marks and your comments.'),
            self::AfterClose => __('The safe choice for a real exam. It needs a closing date.'),
            self::WithResult => __('Good for practice. Students who finish early could pass the answers on to others.'),
        };
    }
}
