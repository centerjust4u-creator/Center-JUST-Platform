<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;
use Illuminate\Support\Collection;

/** The half of the academic year a course belongs to. Empty on a course means that nobody has decided it yet. */
enum Term: string implements HasLabel
{
    case First = 'first';
    case Second = 'second';

    public function getLabel(): string
    {
        return match ($this) {
            self::First => __('First Term'),
            self::Second => __('Second Term'),
        };
    }

    /**
     * The courses under the heading of their term. Both terms are listed, also an empty one, unless only one is asked for.
     * While the courses of the year have no term, there is one group without a heading.
     *
     * @return list<array{heading: ?string, courses: Collection}>
     */
    public static function divide(Collection $courses, ?self $only = null): array
    {
        $groups = [];
        if ($only || $courses->isEmpty() || $courses->contains(fn ($course) => $course->term !== null)) {
            foreach ($only ? [$only] : self::cases() as $term) {
                $groups[] = ['heading' => $term->getLabel(), 'courses' => $courses->where('term', $term)->values()];
            }
        }
        $undecided = $courses->whereNull('term')->values();
        if (! $only && $undecided->isNotEmpty()) {
            $groups[] = ['heading' => $groups ? __('Term not announced yet') : null, 'courses' => $undecided];
        }

        return $groups;
    }
}
