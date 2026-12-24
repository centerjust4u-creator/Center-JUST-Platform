<?php

namespace App\Reports;

/** What a column of a report holds, which decides how it is shown and written to a file. */
enum Column
{
    case Text;
    case Number;
    case Money;
    case Percent;
    case Date;
    case Moment;

    public function isNumber(): bool
    {
        return in_array($this, [self::Number, self::Money, self::Percent], true);
    }
}
