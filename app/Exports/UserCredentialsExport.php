<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use PhpOffice\PhpSpreadsheet\Cell\StringValueBinder;

/**
 * The usernames and temporary passwords of imported users, for the Admin to hand out.
 * Every cell is text, so employee numbers like 0123 keep their zeros.
 */
class UserCredentialsExport extends StringValueBinder implements FromArray, ShouldAutoSize, WithCustomValueBinder, WithHeadings
{
    /**
     * @param  list<array{employee_no: string, name: string, username: string, password: string, role: string}>  $credentials
     */
    public function __construct(public readonly array $credentials) {}

    /**
     * @return list<list<string>>
     */
    public function array(): array
    {
        return array_map(fn (array $row) => [
            $row['employee_no'],
            $row['name'],
            $row['username'],
            $row['password'],
            $row['role'],
        ], $this->credentials);
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return [__('Employee No.'), __('Name'), __('Username'), __('Temporary password'), __('Role')];
    }
}
