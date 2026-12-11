<?php

namespace App\Domains\Reporting;

/**
 * A report's result as one table: shown on screen, or exported as CSV or
 * PDF from the same data.
 */
final class ReportTable
{
    /**
     * @param  list<string>  $columns
     * @param  list<list<string|int|float|null>>  $rows
     * @param  list<string|int|float|null>|null  $totals
     * @param  list<string>  $notes
     */
    public function __construct(
        public readonly string $title,
        public readonly string $subtitle,
        public readonly array $columns,
        public readonly array $rows,
        public readonly ?array $totals = null,
        public readonly array $notes = [],
    ) {}

    /**
     * Rows for a CSV file. Cells that a spreadsheet would run as a formula
     * are prefixed with an apostrophe.
     *
     * @return list<list<string>>
     */
    public function csvRows(): array
    {
        $rows = [$this->columns, ...$this->rows];
        if ($this->totals !== null) {
            $rows[] = $this->totals;
        }

        return array_map(fn (array $row) => array_map(function ($cell) {
            $cell = (string) ($cell ?? '');

            return $cell !== '' && in_array($cell[0], ['=', '+', '-', '@', "\t", "\r"], true) && ! is_numeric($cell) ? "'".$cell : $cell;
        }, $row), $rows);
    }
}
