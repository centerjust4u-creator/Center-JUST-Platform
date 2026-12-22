<?php

namespace App\Models;

use App\Exams\Wording;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/** A choice, an accepted short answer, or one pair of a matching question. */
class QuestionOption extends Model
{
    use HasUuids;

    public $timestamps = false;

    protected $guarded = [];

    protected $attributes = ['is_correct' => false, 'text_en' => null, 'text_ar' => null, 'match_en' => null, 'match_ar' => null];

    protected function casts(): array
    {
        return ['is_correct' => 'boolean'];
    }

    /** One line for the activity record. */
    public function line(): string
    {
        $match = Wording::of($this, 'match');

        return ($this->is_correct ? '✓ ' : '').implode(' / ', array_filter([$this->text_en, $this->text_ar])).($match === null ? '' : ' = '.$match);
    }
}
