<?php

namespace Tests\Feature\Reports;

use App\Exports\AttendanceReportExport;
use App\Exports\ProjectExpenseReportExport;
use App\Livewire\Reports\Index;
use App\Models\Attendance;
use App\Models\Project;
use App\Models\ProjectMaterialEntry;
use App\Models\User;
use App\Services\ReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Maatwebsite\Excel\Excel as ExcelWriter;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * T-18: /reports and the attendance and project expense exports (Excel and PDF).
 */
class ReportsTest extends TestCase
{
    use RefreshDatabase;

    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-10-21 15:00:00');

        $this->project = Project::factory()->ongoing()->create(['code' => 'ABC-01', 'budget' => '10000.00']);
        Attendance::factory()->for($this->project)->onDate('2026-10-01')->create();
        ProjectMaterialEntry::factory()->for($this->project)->create(['entry_date' => '2026-10-20']);
    }

    /**
     * The report page and every export URL (route name, format).
     *
     * @return array<string, array{string, string|null}>
     */
    public static function urls(): array
    {
        return [
            'Reports page' => ['reports.index', null],
            'Attendance Excel' => ['reports.attendance', 'xlsx'],
            'Attendance PDF' => ['reports.attendance', 'pdf'],
            'Project expenses Excel' => ['reports.project-expenses', 'xlsx'],
            'Project expenses PDF' => ['reports.project-expenses', 'pdf'],
        ];
    }

    /**
     * @return array<string, array{string, string|null, string, int}>
     */
    public static function urlsAndRoles(): array
    {
        $cases = [];

        foreach (self::urls() as $label => [$route, $format]) {
            foreach (['admin' => 200, 'staff' => 200, 'warehouseman' => 403, 'worker' => 302] as $role => $status) {
                $cases["{$label}, {$role}"] = [$route, $format, $role, $status];
            }
        }

        return $cases;
    }

    #[DataProvider('urlsAndRoles')]
    public function testOnlyAdminAndStaffCanOpenReportsAndExports(string $route, ?string $format, string $role, int $status): void
    {
        // Only the status matters here; the real workbooks are checked by the tests below.
        Excel::fake();

        $response = $this->actingAs(User::factory()->{$role}()->create())->get($this->url($route, $format));

        $response->assertStatus($status);

        // Workers cannot sign in (T-21): signed out and sent to the login page.
        if ($role === 'worker') {
            $response->assertRedirect(route('login'));
            $this->assertGuest();
        }
    }

    #[DataProvider('urls')]
    public function testGuestsAreSentToLogin(string $route, ?string $format): void
    {
        $this->get($this->url($route, $format))->assertRedirect(route('login'));
    }

    public function testTheAttendanceExcelDownloadsWithTheFiltersInItsName(): void
    {
        Excel::fake();

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('reports.attendance', ['format' => 'xlsx', 'from' => '2026-10-01', 'to' => '2026-10-31']))
            ->assertOk();

        Excel::assertDownloaded('attendance_2026-10-01_to_2026-10-31.xlsx', fn (AttendanceReportExport $export) => $export->collection()->count() === 1);
    }

    public function testTheProjectExpenseExcelDownloadsWithTheProjectCodeInItsName(): void
    {
        Excel::fake();

        $this->actingAs(User::factory()->staff()->create())
            ->get(route('reports.project-expenses', ['format' => 'xlsx', 'project' => $this->project->id]))
            ->assertOk();

        Excel::assertDownloaded('project-ABC-01_expenses.xlsx', fn (ProjectExpenseReportExport $export) => $export->report['totals']['running'] === '3960.00');
    }

    public function testTheExportCollectionHasOneRowPerAttendanceInTheRangeAndNoneOutsideIt(): void
    {
        $inRange = Attendance::factory()->for($this->project)->onDate('2026-10-31')->create();
        $open = Attendance::factory()->for($this->project)->onDate('2026-10-15')->open()->create();
        Attendance::factory()->for($this->project)->onDate('2026-10-10')->void()->create();
        Attendance::factory()->for($this->project)->onDate('2026-09-30')->create();
        Attendance::factory()->for($this->project)->onDate('2026-11-01')->create();

        $report = app(ReportService::class)->attendance('2026-10-01', '2026-10-31', null, null);
        $rows = (new AttendanceReportExport($report))->collection();

        $this->assertCount(3, $rows);
        $this->assertContains($inRange->id, $rows->modelKeys());
        $this->assertContains($open->id, $rows->modelKeys());
        $this->assertTrue($rows->every(fn (Attendance $attendance) => $attendance->work_date->between('2026-10-01', '2026-10-31')));
    }

    public function testTheAttendanceExcelHasNoHoursRateOrLaborCostColumns(): void
    {
        $report = app(ReportService::class)->attendance('2026-10-01', '2026-10-31', null, null);
        $sheet = $this->load(Excel::raw(new AttendanceReportExport($report), ExcelWriter::XLSX))->getActiveSheet();

        $headings = $sheet->rangeToArray('A'.AttendanceReportExport::HEADING_ROW.':Z'.AttendanceReportExport::HEADING_ROW)[0];
        $this->assertSame(['Date', 'Employee No.', 'Name', 'Project', 'In', 'Out', 'Status'], array_values(array_filter($headings)));
    }

    public function testProjectExpenseExcelAmountsAreNumericCellsWithTheMoneyFormat(): void
    {
        $report = app(ReportService::class)->projectExpenses($this->project, null, null);
        $sheet = $this->load(Excel::raw(new ProjectExpenseReportExport($report), ExcelWriter::XLSX))->getSheetByName('Labor by worker');

        // Header block (rows 1–4), a blank row, the column headings (row 6), the first employee (row 7).
        $labor = $sheet->getCell('E'.AttendanceReportExport::FIRST_DATA_ROW);
        $this->assertSame(DataType::TYPE_NUMERIC, $labor->getDataType());
        $this->assertEquals(360, $labor->getValue());
        $this->assertSame('#,##0.00', $labor->getStyle()->getNumberFormat()->getFormatCode());
    }

    public function testThePdfEndpointsRespondWithAPdf(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('reports.attendance', ['format' => 'pdf', 'from' => '2026-10-01', 'to' => '2026-10-31']))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertDownload('attendance_2026-10-01_to_2026-10-31.pdf');

        $this->actingAs($admin)
            ->get(route('reports.project-expenses', ['format' => 'pdf', 'project' => $this->project->id]))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertDownload('project-ABC-01_expenses.pdf');
    }

    public function testTheAttendanceReportNeedsADateRange(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('reports.attendance', ['format' => 'xlsx']))
            ->assertSessionHasErrors(['from', 'to']);
    }

    public function testTheProjectExpenseReportNeedsAProject(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('reports.project-expenses', ['format' => 'pdf']))
            ->assertSessionHasErrors('project');
    }

    public function testThePageSendsTheChosenFiltersToTheExport(): void
    {
        Livewire::actingAs(User::factory()->staff()->create())
            ->test(Index::class)
            ->set('attendanceFrom', '2026-10-01')
            ->set('attendanceTo', '2026-10-31')
            ->set('attendanceProject', (string) $this->project->id)
            ->call('export', 'attendance', 'pdf')
            ->assertHasNoErrors()
            ->assertRedirect(route('reports.attendance', ['format' => 'pdf', 'from' => '2026-10-01', 'to' => '2026-10-31', 'project' => $this->project->id]));
    }

    public function testThePageAsksForAProjectBeforeExportingProjectExpenses(): void
    {
        Livewire::actingAs(User::factory()->admin()->create())
            ->test(Index::class)
            ->call('export', 'project-expenses', 'xlsx')
            ->assertHasErrors(['expenseProject' => 'required'])
            ->assertNoRedirect();
    }

    private function load(string $contents): Spreadsheet
    {
        $file = tempnam(sys_get_temp_dir(), 'report').'.xlsx';
        file_put_contents($file, $contents);

        try {
            return IOFactory::load($file);
        } finally {
            unlink($file);
        }
    }

    private function url(string $route, ?string $format): string
    {
        return match ($route) {
            'reports.attendance' => route($route, ['format' => $format, 'from' => '2026-10-01', 'to' => '2026-10-31']),
            'reports.project-expenses' => route($route, ['format' => $format, 'project' => $this->project->id]),
            default => route($route),
        };
    }
}
