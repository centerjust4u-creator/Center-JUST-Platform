<?php

namespace App\Reports;

use Illuminate\Support\Enumerable;

/** A finished table: its columns, its rows, and a last row with totals where that makes sense. */
readonly class Report
{
    /**
     * @param  list<array{string, Column}>  $columns  names and what they hold
     * @param  Enumerable<int, list<mixed>>  $rows  read as they are needed, so that long reports stay small in memory
     * @param  list<mixed>|null  $totals
     */
    public function __construct(public array $columns, public Enumerable $rows, public ?array $totals = null) {}

    /** @return list<string> */
    public function names(): array
    {
        return array_column($this->columns, 0);
    }

    /** @return list<Column> */
    public function types(): array
    {
        return array_column($this->columns, 1);
    }
}
