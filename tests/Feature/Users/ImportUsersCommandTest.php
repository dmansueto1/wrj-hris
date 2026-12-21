<?php

namespace Tests\Feature\Users;

use App\Livewire\Attendance\Kiosk;
use App\Models\Attendance;
use App\Models\Project;
use App\Models\User;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ImportUsersCommandTest extends TestCase
{
    use RefreshDatabase;

    private string $dir;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->dir = storage_path('framework/testing/user-import-'.uniqid());
        File::ensureDirectoryExists($this->dir);
        $this->admin = User::factory()->admin()->create(['username' => 'hradmin']);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->dir);

        parent::tearDown();
    }

    public function testItImportsTheListAsWorkersWhoMustChangeTheirPassword(): void
    {
        $file = $this->sheet([
            ['EE NO', 'firstname', 'last name'],
            ['EMP-0101', 'Juan', 'Dela Cruz'],
            ['EMP-0102', 'Maria', 'Santos'],
        ]);

        $this->artisan('users:import', ['file' => $file, '--by' => 'hradmin', '--rate' => '80', '--output' => $this->credentialsPath()])
            ->expectsOutputToContain('2 users imported.')
            ->assertSuccessful();

        $juan = User::where('employee_no', 'EMP-0101')->sole();
        $this->assertSame('jdelacruz', $juan->username);
        $this->assertSame('Juan Dela Cruz', $juan->name);
        $this->assertTrue($juan->hasRole('worker'));
        $this->assertSame('80.00', $juan->hourly_rate);
        $this->assertTrue($juan->must_change_password);
        $this->assertSame(User::STATUS_ACTIVE, $juan->status);
        $this->assertSame(User::SHIFT_TWO, $juan->shift_type);
        $this->assertSame(7, $juan->shifts()->count());
        $this->assertSame($this->admin->id, $juan->rateHistories()->sole()->changed_by);
        $this->assertTrue(User::where('employee_no', 'EMP-0102')->sole()->hasRole('worker'));
    }

    public function testEveryImportedUserGetsTheTemporaryPassword1234InTheCredentialsFile(): void
    {
        $file = $this->sheet([
            ['EE NO', 'firstname', 'last name'],
            ['EMP-0101', 'Juan', 'Dela Cruz'],
        ]);

        $this->artisan('users:import', ['file' => $file, '--by' => 'hradmin', '--rate' => '80', '--output' => $this->credentialsPath()])
            ->assertSuccessful();

        $rows = IOFactory::load($this->credentialsPath())->getActiveSheet()->toArray();

        $this->assertSame(['Employee No.', 'Name', 'Username', 'Temporary password', 'Role'], $rows[0]);
        $this->assertSame(['EMP-0101', 'Juan Dela Cruz', 'jdelacruz'], array_slice($rows[1], 0, 3));
        $this->assertSame('worker', $rows[1][4]);
        $this->assertSame('1234', $rows[1][3]);
        $this->assertTrue(Hash::check('1234', User::where('username', 'jdelacruz')->sole()->password));
    }

    public function testAnImportedWorkerClocksInAtTheKioskWith1234WithoutAPasswordPrompt(): void
    {
        Settings::fake(['kiosk_require_login' => '1']); // T-23: sign-in mode
        $file = $this->sheet([['EE NO', 'firstname', 'last name'], ['EMP-0101', 'Juan', 'Dela Cruz']]);
        $this->artisan('users:import', ['file' => $file, '--by' => 'hradmin', '--rate' => '80', '--output' => $this->credentialsPath()])
            ->assertSuccessful();
        $project = Project::factory()->ongoing()->create();

        Livewire::test(Kiosk::class)
            ->set('username', 'jdelacruz')
            ->set('password', '1234')
            ->call('verify')
            ->assertHasNoErrors()
            ->assertNoRedirect()
            ->assertDontSee('Change password')
            ->assertDontSee('Reset password')
            ->set('projectId', $project->id)
            ->call('clockIn')
            ->assertHasNoErrors()
            ->assertNoRedirect();

        $juan = User::where('username', 'jdelacruz')->sole();
        $this->assertSame(1, Attendance::open()->where('user_id', $juan->id)->count());
        $this->assertTrue(Hash::check('1234', $juan->fresh()->password));
    }

    public function testTheHeadingRowIsFoundBelowATitleRow(): void
    {
        $file = $this->sheet([
            ['YEAR', 2026, null],
            [null, null, null],
            ['EE NO', 'LAST NAME', 'FIRST NAME'],
            [384, 'ABAPO', 'JOSUE'],
            [371, 'ALEMORIN', 'NATHANIEL'],
            [484, 'ANUGOT', 'GEORGELITO'],
        ]);

        $this->artisan('users:import', ['file' => $file, '--by' => 'hradmin', '--rate' => '80', '--output' => $this->credentialsPath()])
            ->expectsOutputToContain('3 users imported.')
            ->assertSuccessful();

        $josue = User::where('employee_no', '384')->sole();
        $this->assertSame('jabapo', $josue->username);
        $this->assertSame('Josue', $josue->first_name);
        $this->assertSame('Abapo', $josue->last_name);
        $this->assertSame('nalemorin', User::where('employee_no', '371')->sole()->username);
        $this->assertSame('ganugot', User::where('employee_no', '484')->sole()->username);
        $this->assertFalse(User::where('first_name', 'YEAR')->orWhere('employee_no', 'YEAR')->exists());
    }

    /**
     * @return array<string, array{0: string, 1: string, 2: string, 3: string}>
     */
    public static function names(): array
    {
        return [
            'all caps' => ['JUAN CARLOS', 'DELA CRUZ', 'Juan Carlos', 'Dela Cruz'],
            'all lower case' => ['maria', 'santos', 'Maria', 'Santos'],
            'mixed case' => ['jOSE', 'rIZAL', 'Jose', 'Rizal'],
            'abbreviation' => ['MA. LUISA', 'REYES', 'Ma. Luisa', 'Reyes'],
            'hyphen' => ['ANNE-MARIE', 'SANTOS-REYES', 'Anne-Marie', 'Santos-Reyes'],
            'suffix III' => ['PEDRO III', 'GARCIA', 'Pedro III', 'Garcia'],
            'suffix jr.' => ['ramon jr.', 'lopez', 'Ramon Jr.', 'Lopez'],
            'accented letters' => ['MARÍA', 'PEÑA', 'María', 'Peña'],
        ];
    }

    #[DataProvider('names')]
    public function testEachNameIsSavedWithOnlyItsFirstLetterCapitalised(string $first, string $last, string $savedFirst, string $savedLast): void
    {
        $file = $this->sheet([['EE NO', 'FIRST NAME', 'LAST NAME'], ['EMP-0101', $first, $last]]);

        $this->artisan('users:import', ['file' => $file, '--by' => 'hradmin', '--rate' => '80', '--output' => $this->credentialsPath()])
            ->assertSuccessful();

        $user = User::where('employee_no', 'EMP-0101')->sole();
        $this->assertSame($savedFirst, $user->first_name);
        $this->assertSame($savedLast, $user->last_name);
        $this->assertSame("{$savedFirst} {$savedLast}", $user->name);
    }

    public function testErrorsGiveTheSpreadsheetRowNumberBelowATitleRow(): void
    {
        $file = $this->sheet([
            ['YEAR', 2026, null],
            ['EE NO', 'LAST NAME', 'FIRST NAME'],
            [384, 'ABAPO', 'JOSUE'],
            [371, '', 'NATHANIEL'],
        ]);

        $this->artisan('users:import', ['file' => $file, '--by' => 'hradmin', '--rate' => '80', '--output' => $this->credentialsPath()])
            ->expectsOutputToContain('Row 4')
            ->expectsOutputToContain('Nothing was imported.')
            ->assertFailed();
    }

    public function testRoleRatePositionAndEmailColumnsOverrideTheDefaults(): void
    {
        $file = $this->sheet([
            ['Employee No.', 'First Name', 'Last Name', 'Role', 'Hourly Rate', 'Position', 'Email'],
            ['EMP-0101', 'Juan', 'Dela Cruz', 'Staff', 95.5, 'Timekeeper', 'juan@example.com'],
            ['EMP-0102', 'Maria', 'Santos', '', '', '', ''],
        ]);

        $this->artisan('users:import', ['file' => $file, '--by' => 'hradmin', '--rate' => '80', '--output' => $this->credentialsPath()])
            ->assertSuccessful();

        $juan = User::where('employee_no', 'EMP-0101')->sole();
        $this->assertTrue($juan->hasRole('staff'));
        $this->assertSame('95.50', $juan->hourly_rate);
        $this->assertSame('Timekeeper', $juan->position);
        $this->assertSame('juan@example.com', $juan->email);

        $maria = User::where('employee_no', 'EMP-0102')->sole();
        $this->assertTrue($maria->hasRole('worker'));
        $this->assertSame('80.00', $maria->hourly_rate);
        $this->assertNull($maria->position);
        $this->assertNull($maria->email);
    }

    public function testNumericEmployeeNumbersBlankRowsAndRepeatedNamesAreHandled(): void
    {
        $file = $this->sheet([
            ['EE NO', 'firstname', 'last name'],
            [1023, 'John', 'Doe'],
            [null, null, null],
            [1024, '  Jane ', ' Doe '],
        ]);

        $this->artisan('users:import', ['file' => $file, '--by' => 'hradmin', '--rate' => '80', '--output' => $this->credentialsPath()])
            ->expectsOutputToContain('2 users imported.')
            ->assertSuccessful();

        $this->assertSame('jdoe', User::where('employee_no', '1023')->sole()->username);
        $jane = User::where('employee_no', '1024')->sole();
        $this->assertSame('jdoe2', $jane->username);
        $this->assertSame('Jane Doe', $jane->name);
    }

    /**
     * @return array<string, array{0: list<list<mixed>>, 1: string}>
     */
    public static function badFiles(): array
    {
        return [
            'employee no. already used' => [[['EE NO', 'firstname', 'last name'], ['EMP-0001', 'Juan', 'Cruz']], 'Row 2'],
            'employee no. twice in the file' => [[['EE NO', 'firstname', 'last name'], ['EMP-0101', 'Juan', 'Cruz'], ['emp-0101', 'Ana', 'Reyes']], 'Row 3'],
            'missing last name' => [[['EE NO', 'firstname', 'last name'], ['EMP-0101', 'Juan', 'Cruz'], ['EMP-0102', 'Ana', '']], 'Row 3'],
            'unknown role' => [[['EE NO', 'firstname', 'last name', 'Role'], ['EMP-0101', 'Juan', 'Cruz', 'Foreman']], 'Row 2'],
            'bad rate' => [[['EE NO', 'firstname', 'last name', 'Rate'], ['EMP-0101', 'Juan', 'Cruz', '-5']], 'Row 2'],
        ];
    }

    /**
     * @param  list<list<mixed>>  $rows
     */
    #[DataProvider('badFiles')]
    public function testOneBadRowStopsTheWholeImport(array $rows, string $reportedRow): void
    {
        User::factory()->create(['employee_no' => 'EMP-0001']);
        $before = User::withTrashed()->count();

        $this->artisan('users:import', ['file' => $this->sheet($rows), '--by' => 'hradmin', '--rate' => '80', '--output' => $this->credentialsPath()])
            ->expectsOutputToContain($reportedRow)
            ->expectsOutputToContain('Nothing was imported.')
            ->assertFailed();

        $this->assertSame($before, User::withTrashed()->count());
        $this->assertFileDoesNotExist($this->credentialsPath());
    }

    public function testARateIsNeededWhenTheFileHasNone(): void
    {
        $file = $this->sheet([['EE NO', 'firstname', 'last name'], ['EMP-0101', 'Juan', 'Cruz']]);

        $this->artisan('users:import', ['file' => $file, '--by' => 'hradmin', '--output' => $this->credentialsPath()])
            ->expectsOutputToContain('Row 2')
            ->assertFailed();

        $this->assertFalse(User::where('employee_no', 'EMP-0101')->exists());
    }

    public function testTheFileMustHaveTheEmployeeNoAndNameColumns(): void
    {
        $file = $this->sheet([['Code', 'Full name'], ['EMP-0101', 'Juan Cruz']]);

        $this->artisan('users:import', ['file' => $file, '--by' => 'hradmin', '--rate' => '80', '--output' => $this->credentialsPath()])
            ->expectsOutputToContain('The file needs these columns')
            ->assertFailed();

        $this->assertFalse(User::where('employee_no', 'EMP-0101')->exists());
    }

    /**
     * @return array<string, array{0: ?string}>
     */
    public static function badImporters(): array
    {
        return [
            'no --by' => [null],
            'unknown username' => ['nobody'],
            'not an admin' => ['staffer'],
        ];
    }

    #[DataProvider('badImporters')]
    public function testItMustBeRunAsAnActiveAdmin(?string $by): void
    {
        User::factory()->staff()->create(['username' => 'staffer']);
        $file = $this->sheet([['EE NO', 'firstname', 'last name'], ['EMP-0101', 'Juan', 'Cruz']]);

        $this->artisan('users:import', array_filter(['file' => $file, '--by' => $by, '--rate' => '80', '--output' => $this->credentialsPath()]))
            ->assertFailed();

        $this->assertFalse(User::where('employee_no', 'EMP-0101')->exists());
    }

    public function testDryRunChecksTheFileWithoutSavingAnything(): void
    {
        $file = $this->sheet([['EE NO', 'firstname', 'last name'], ['EMP-0101', 'Juan', 'Cruz']]);

        $this->artisan('users:import', ['file' => $file, '--by' => 'hradmin', '--rate' => '80', '--output' => $this->credentialsPath(), '--dry-run' => true])
            ->expectsOutputToContain('1 user ready to import')
            ->assertSuccessful();

        $this->assertFalse(User::where('employee_no', 'EMP-0101')->exists());
        $this->assertFileDoesNotExist($this->credentialsPath());
    }

    public function testAMissingFileFails(): void
    {
        $this->artisan('users:import', ['file' => $this->dir.'/missing.xlsx', '--by' => 'hradmin', '--rate' => '80'])
            ->assertFailed();
    }

    /**
     * @param  list<list<mixed>>  $rows
     */
    private function sheet(array $rows): string
    {
        $spreadsheet = new Spreadsheet;
        $spreadsheet->getActiveSheet()->fromArray($rows, null, 'A1', true);

        $path = $this->dir.'/users.xlsx';
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save($path);

        return $path;
    }

    private function credentialsPath(): string
    {
        return $this->dir.'/credentials.xlsx';
    }
}
