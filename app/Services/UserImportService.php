<?php

namespace App\Services;

use App\Imports\UserListImport;
use App\Livewire\Users\Concerns\UserFormRules;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Adds users from a spreadsheet (`php artisan users:import`). Each row needs an employee no., a
 * first name and a last name; role, hourly rate, position and email are optional columns, and the
 * role and rate fall back to the command's defaults. Every row is checked with the Add user rules
 * first: if any row has a problem, nothing is saved. Users are created through UserService, so
 * usernames, the rate history, the default shift and the audit log work as on the Add user screen.
 */
class UserImportService
{
    use UserFormRules;

    /**
     * Accepted headings per field, as slugged by the reader ("EE NO" → ee_no).
     *
     * @var array<string, list<string>>
     */
    public const COLUMNS = [
        'employee_no' => ['employee_no', 'ee_no', 'emp_no', 'employee_number', 'ee_number'],
        'first_name' => ['first_name', 'firstname'],
        'last_name' => ['last_name', 'lastname', 'surname'],
        'role' => ['role'],
        'hourly_rate' => ['hourly_rate', 'rate'],
        'position' => ['position'],
        'email' => ['email', 'email_address'],
    ];

    /**
     * Every imported user starts with this password (the developer's choice; it meets the
     * 4-character minimum). Users who can sign in must change it at first sign-in; workers only
     * use the kiosk and keep it until an Admin resets it.
     */
    public const TEMPORARY_PASSWORD = '1234';

    private const REQUIRED = ['employee_no', 'first_name', 'last_name'];

    public function __construct(private UserService $users) {}

    /** How far down the sheet the heading row is looked for (it may sit below a title such as "YEAR 2026"). */
    private const HEADING_SEARCH_ROWS = 20;

    /**
     * The rows below the heading row of the file's first sheet, keyed by spreadsheet row number,
     * each keyed by its slugged heading ("EE NO" → ee_no). The heading row is the first row that has
     * an employee no., a first name and a last name heading; rows above it (a title, the year) are
     * ignored. Empty when the file has no such row.
     *
     * @return Collection<int, Collection<string, mixed>>
     */
    public function read(string $path): Collection
    {
        $import = new UserListImport;
        Excel::import($import, $path);
        $rows = $import->rows->values();

        foreach ($rows->take(self::HEADING_SEARCH_ROWS) as $index => $cells) {
            $headings = $cells->map(fn (mixed $cell) => Str::slug($this->text($cell), '_'));

            if (array_diff(self::REQUIRED, array_keys($this->columnsIn($headings->all()))) !== []) {
                continue;
            }

            return $rows->slice($index + 1)->mapWithKeys(fn (Collection $row, int $rowIndex) => [
                $rowIndex + 1 => $headings
                    ->filter(fn (string $heading) => $heading !== '')
                    ->mapWithKeys(fn (string $heading, int $column) => [$heading => $row->get($column)]),
            ]);
        }

        return new Collection;
    }

    /**
     * Check every row. Blank rows are skipped.
     *
     * @param  Collection<int, Collection<string, mixed>>  $rows  keyed by spreadsheet row number
     * @return array{users: list<array{row: int, employee_no: string, first_name: string, last_name: string, email: ?string, role: string, position: ?string, hourly_rate: string}>, errors: list<string>}
     */
    public function check(Collection $rows, string $defaultRole, ?string $defaultRate): array
    {
        $headings = array_map('strval', array_keys($rows->first()?->all() ?? []));
        $columns = $this->columnsIn($headings);

        $missing = array_diff(self::REQUIRED, array_keys($columns));
        if ($rows->isEmpty() || $missing !== []) {
            return ['users' => [], 'errors' => [__('The file needs these columns on a heading row near the top, with users below it: :columns.', [
                'columns' => 'EE NO (or Employee No.), First Name, Last Name',
            ])]];
        }

        $users = [];
        $errors = [];
        $seen = ['employee_no' => [], 'email' => []];

        foreach ($rows as $rowNumber => $row) {
            $values = [];
            foreach (array_keys(self::COLUMNS) as $field) {
                $values[$field] = isset($columns[$field]) ? $this->text($row->get($columns[$field])) : '';
            }

            if (implode('', $values) === '') {
                continue;
            }

            $data = [
                'employee_no' => $values['employee_no'],
                'first_name' => $this->properName($values['first_name']),
                'last_name' => $this->properName($values['last_name']),
                'email' => $values['email'] === '' ? null : $values['email'],
                'role' => mb_strtolower($values['role'] === '' ? $defaultRole : $values['role']),
                'position' => $values['position'] === '' ? null : $values['position'],
                'hourly_rate' => $values['hourly_rate'] === '' ? (string) $defaultRate : $values['hourly_rate'],
            ];

            $validator = Validator::make($data, $this->userRules(), [
                ...$this->userMessages(),
                'hourly_rate.required' => __('The hourly rate is missing: add a Rate column or use --rate.'),
            ]);

            $rowErrors = $validator->errors()->all();

            foreach (['employee_no', 'email'] as $field) {
                $key = mb_strtolower((string) $data[$field]);
                if ($key === '') {
                    continue;
                }
                if (isset($seen[$field][$key])) {
                    $rowErrors[] = __('The :field :value is also on row :row.', [
                        'field' => $field === 'employee_no' ? __('employee no.') : __('email'),
                        'value' => $data[$field],
                        'row' => $seen[$field][$key],
                    ]);
                } else {
                    $seen[$field][$key] = $rowNumber;
                }
            }

            foreach ($rowErrors as $message) {
                $errors[] = __('Row :row: :message', ['row' => $rowNumber, 'message' => $message]);
            }

            if ($rowErrors === []) {
                $users[] = ['row' => $rowNumber, ...$data];
            }
        }

        if ($users === [] && $errors === []) {
            $errors[] = __('The file has no users.');
        }

        return ['users' => $users, 'errors' => $errors];
    }

    /**
     * Create the checked users in one transaction, each with the temporary password 1234.
     *
     * @param  list<array{row: int, employee_no: string, first_name: string, last_name: string, email: ?string, role: string, position: ?string, hourly_rate: string}>  $users
     * @return list<array{employee_no: string, name: string, username: string, password: string, role: string}>
     */
    public function import(array $users, User $admin): array
    {
        if ($admin->status !== User::STATUS_ACTIVE || ! $admin->can('users.manage')) {
            throw new AuthorizationException;
        }

        return DB::transaction(function () use ($users) {
            $credentials = [];

            foreach ($users as $data) {
                $user = $this->users->create([...$data, 'password' => self::TEMPORARY_PASSWORD]);

                $credentials[] = [
                    'employee_no' => $user->employee_no,
                    'name' => $user->name,
                    'username' => $user->username,
                    'password' => self::TEMPORARY_PASSWORD,
                    'role' => $data['role'],
                ];
            }

            return $credentials;
        });
    }

    /**
     * Map each field to the heading the file uses for it.
     *
     * @param  array<int|string, string>  $headings
     * @return array<string, string>
     */
    private function columnsIn(array $headings): array
    {
        $columns = [];
        foreach (self::COLUMNS as $field => $aliases) {
            foreach ($aliases as $alias) {
                if (in_array($alias, $headings, true)) {
                    $columns[$field] = $alias;
                    break;
                }
            }
        }

        return $columns;
    }

    /**
     * A name with only the first letter of each part capitalised, however it was typed:
     * "DELA CRUZ" → "Dela Cruz", "ma. luisa" → "Ma. Luisa", "ANNE-MARIE" → "Anne-Marie".
     * The suffixes II, III and IV stay upper case ("PEDRO III" → "Pedro III").
     */
    private function properName(string $name): string
    {
        $name = (string) preg_replace_callback(
            '/(^|[\s-])(\p{L})/u',
            fn (array $match) => $match[1].mb_strtoupper($match[2]),
            mb_strtolower($name),
        );

        return (string) preg_replace_callback('/(?<=\s)(ii|iii|iv)(?=\s|$)/ui', fn (array $match) => mb_strtoupper($match[1]), $name);
    }

    /**
     * A cell as trimmed text with single spaces. Whole numbers (an employee no. typed as 1023)
     * lose the ".0" Excel gives them.
     */
    private function text(mixed $value): string
    {
        if (is_float($value) && floor($value) === $value) {
            $value = (int) $value;
        }

        return trim((string) preg_replace('/\s+/u', ' ', (string) $value));
    }
}
