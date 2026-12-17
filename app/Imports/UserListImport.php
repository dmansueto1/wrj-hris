<?php

namespace App\Imports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

/**
 * Reads the first sheet of a user list for `php artisan users:import` as plain rows (index 0 is
 * spreadsheet row 1). The heading row may sit below a title such as "YEAR 2026", so
 * UserImportService finds it; this class only reads.
 */
class UserListImport implements ToCollection, WithMultipleSheets
{
    /** @var Collection<int, Collection<int, mixed>> */
    public Collection $rows;

    public function __construct()
    {
        $this->rows = new Collection;
    }

    /**
     * @return array<int, self>
     */
    public function sheets(): array
    {
        return [0 => $this];
    }

    /**
     * @param  Collection<int, Collection<int, mixed>>  $rows
     */
    public function collection(Collection $rows): void
    {
        $this->rows = $rows;
    }
}
