<?php

use App\Exports\UserCredentialsExport;
use App\Models\User;
use App\Services\AttendanceService;
use App\Services\DeviceService;
use App\Services\UserImportService;
use Illuminate\Console\Command;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schedule;
use Maatwebsite\Excel\Excel as ExcelWriter;
use Maatwebsite\Excel\Facades\Excel;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// T-11.1: archive device requests not seen for the days set in System Settings.
Artisan::command('devices:prune-pending', function (DeviceService $devices) {
    $this->info(trans_choice(':count pending device archived.|:count pending devices archived.', $count = $devices->prunePending(), ['count' => $count]));
})->purpose('Archive pending device requests not seen for the days set in System Settings');

// T-13: flag attendance left Clocked In past the flag time in System Settings, for the Admin to correct.
Artisan::command('attendance:flag-open', function (AttendanceService $attendance) {
    $this->info(trans_choice(':count attendance record flagged.|:count attendance records flagged.', $count = $attendance->flagOpen(), ['count' => $count]));
})->purpose('Flag attendance records still Clocked In past the flag time in System Settings');

// Add users from a spreadsheet (EE NO, First Name, Last Name; optional Role, Rate, Position, Email).
// Nothing is saved if any row has a problem. The usernames and temporary passwords go to an .xlsx to hand out.
Artisan::command('users:import
    {file : The .xlsx, .xls or .csv file}
    {--by= : Username of the Admin doing the import (recorded in the audit log)}
    {--role=worker : Role for rows without a Role column}
    {--rate= : Hourly rate for rows without a Rate column}
    {--output= : Where to save the credentials file (default: storage/app/private/user-imports)}
    {--dry-run : Check the file without saving anything}', function (UserImportService $importer) {
    $file = (string) $this->argument('file');
    if (! is_file($file)) {
        $this->error(__('File not found: :file', ['file' => $file]));

        return Command::FAILURE;
    }

    $admin = User::query()->active()->where('username', (string) $this->option('by'))->first();
    if (! $admin?->can('users.manage')) {
        $this->error(__('Use --by=<username> with the username of an active Admin.'));

        return Command::FAILURE;
    }

    $role = mb_strtolower((string) $this->option('role'));
    if (! in_array($role, User::ROLES, true)) {
        $this->error(__('--role must be one of: :roles.', ['roles' => implode(', ', User::ROLES)]));

        return Command::FAILURE;
    }

    $rate = $this->option('rate');
    $checked = $importer->check($importer->read($file), $role, $rate === null ? null : (string) $rate);

    if ($checked['errors'] !== []) {
        foreach ($checked['errors'] as $error) {
            $this->line('  '.$error);
        }
        $this->error(__('Nothing was imported. Fix the rows above and run the command again.'));

        return Command::FAILURE;
    }

    $this->table(
        [__('Row'), __('Employee No.'), __('Name'), __('Role'), __('Rate')],
        array_map(fn (array $user) => [$user['row'], $user['employee_no'], $user['first_name'].' '.$user['last_name'], $user['role'], $user['hourly_rate']], $checked['users']),
    );

    if ($this->option('dry-run')) {
        $this->info(trans_choice(':count user ready to import. Run again without --dry-run to save.|:count users ready to import. Run again without --dry-run to save.', $count = count($checked['users']), ['count' => $count]));

        return Command::SUCCESS;
    }

    // The rate history and audit log record the Admin as the one who added the users.
    Auth::setUser($admin);
    $credentials = $importer->import($checked['users'], $admin);
    $this->info(trans_choice(':count user imported.|:count users imported.', $count = count($credentials), ['count' => $count]));

    $output = (string) ($this->option('output') ?: storage_path('app/private/user-imports/credentials_'.now()->format('Y-m-d_His').'.xlsx'));
    try {
        File::ensureDirectoryExists(dirname($output));
        File::put($output, Excel::raw(new UserCredentialsExport($credentials), ExcelWriter::XLSX));
    } catch (Throwable $e) {
        // The users are saved; show the passwords here so they are not lost.
        $this->error(__('The credentials file could not be saved (:reason). Copy them now:', ['reason' => $e->getMessage()]));
        $this->table([__('Employee No.'), __('Name'), __('Username'), __('Temporary password'), __('Role')], $credentials);

        return Command::FAILURE;
    }

    $this->info(__('Usernames and temporary passwords saved to :path', ['path' => $output]));
    $this->warn(__('The file holds passwords: hand them out, then delete it.'));

    return Command::SUCCESS;
})->purpose('Add users from a spreadsheet and save their usernames and temporary passwords');

// The server needs one cron entry for these: * * * * * php artisan schedule:run
Schedule::command('devices:prune-pending')->daily();
Schedule::command('attendance:flag-open')->hourly();
