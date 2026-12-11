<?php

namespace App\Domains\Imports\Importers;

interface RowImporter
{
    /**
     * Column headings the CSV must have (others are ignored).
     *
     * @return list<string>
     */
    public static function requiredColumns(): array;

    /**
     * All recognised columns, in template order.
     *
     * @return list<string>
     */
    public static function columns(): array;

    /**
     * Import one row. Throw ValidationException to report a row error.
     *
     * @param  array<string, string>  $row
     */
    public function import(array $row): void;
}
