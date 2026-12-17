<?php

namespace Tests\Feature\Reports;

use App\Models\Attendance;
use App\Models\Project;
use App\Models\ProjectMaterialEntry;
use App\Models\User;
use App\Services\ProjectExpenseService;
use App\Services\ReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * T-18: the attendance report lists attendance only; the project report's numbers come from the same
 * queries as /projects/{project}.
 */
class ReportServiceTest extends TestCase
{
    use RefreshDatabase;

    private User $ana;

    private User $ben;

    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-10-21 15:00:00');

        $this->ana = User::factory()->worker()->create(['first_name' => 'Ana', 'last_name' => 'Abad']);
        $this->ben = User::factory()->worker()->create(['first_name' => 'Ben', 'last_name' => 'Bautista']);
        $this->project = Project::factory()->ongoing()->create(['code' => 'ABC-01', 'budget' => '10000.00']);

        // Ana, Oct 1: morning and afternoon, ₱360.00 each (PRD 7.1).
        Attendance::factory()->for($this->ana)->for($this->project)->onDate('2026-10-01')->create();
        Attendance::factory()->for($this->ana)->for($this->project)->onDate('2026-10-01')->create([
            'clock_in_at' => '2026-10-01 12:30:00',
            'clock_out_at' => '2026-10-01 17:00:00',
        ]);
        // Ana, Oct 2: an adjusted 7:00–11:20 (PRD 10.2: 4.33 h, ₱346.67).
        Attendance::factory()->for($this->ana)->for($this->project)->onDate('2026-10-02')->create([
            'status' => Attendance::STATUS_ADJUSTED,
            'minutes_worked' => 260,
            'hours_worked' => '4.33',
            'labor_cost' => '346.67',
        ]);
        // Listed but not totaled: Ana still Clocked In, Ben flagged.
        Attendance::factory()->for($this->ana)->for($this->project)->onDate('2026-10-03')->open()->create();
        Attendance::factory()->for($this->ben)->for($this->project)->onDate('2026-10-03')->flagged()->create();
        // Never listed: void, and outside the range.
        Attendance::factory()->for($this->ben)->for($this->project)->onDate('2026-10-02')->void()->create();
        Attendance::factory()->for($this->ben)->for($this->project)->onDate('2026-09-30')->create();
        Attendance::factory()->for($this->ben)->for($this->project)->onDate('2026-11-01')->create();
    }

    public function testTheAttendanceReportListsEveryNonVoidAttendanceInTheRange(): void
    {
        $report = app(ReportService::class)->attendance('2026-10-01', '2026-10-31', null, null);

        $this->assertCount(5, $report['attendances']);
        $this->assertSame(
            [Attendance::STATUS_ADJUSTED, Attendance::STATUS_CLOSED, Attendance::STATUS_FLAGGED, Attendance::STATUS_OPEN],
            $report['attendances']->pluck('status')->unique()->sort()->values()->all(),
        );
        // Sorted by date, then employee (last name), then clock-in.
        $this->assertSame(
            ['2026-10-01 Abad', '2026-10-01 Abad', '2026-10-02 Abad', '2026-10-03 Abad', '2026-10-03 Bautista'],
            $report['attendances']->map(fn (Attendance $attendance) => $attendance->work_date->toDateString().' '.$attendance->user->last_name)->all(),
        );
    }

    public function testTheAttendanceReportHasNoHoursOrCosts(): void
    {
        $report = app(ReportService::class)->attendance('2026-10-01', '2026-10-31', null, null);

        $this->assertSame(['from', 'to', 'filters', 'generated_at', 'attendances'], array_keys($report));
    }

    public function testTheAttendanceReportFiltersByEmployeeAndProject(): void
    {
        $other = Project::factory()->ongoing()->create();
        Attendance::factory()->for($this->ana)->for($other)->onDate('2026-10-05')->create();
        $reports = app(ReportService::class);

        $this->assertCount(1, $reports->attendance('2026-10-01', '2026-10-31', null, $other)['attendances']);
        $this->assertCount(1, $reports->attendance('2026-10-01', '2026-10-31', $this->ben, null)['attendances']);
    }

    public function testTheProjectReportGrandTotalEqualsRunningExpensesForTheSameProjectAndRange(): void
    {
        ProjectMaterialEntry::factory()->for($this->project)->create(['entry_date' => '2026-10-20']);
        ProjectMaterialEntry::factory()->for($this->project)->create(['entry_date' => '2026-09-15']);

        $reports = app(ReportService::class);

        // All dates: the same as the project's running expenses.
        $all = $reports->projectExpenses($this->project, null, null);
        $this->assertSame($this->project->runningExpenses(), $all['totals']['running']);
        $this->assertSame('8986.67', $all['totals']['running']);

        // A range: the same as the project page's totals for that range.
        $october = $reports->projectExpenses($this->project, '2026-10-01', '2026-10-31');
        $this->assertSame(app(ProjectExpenseService::class)->totals($this->project, '2026-10-01', '2026-10-31'), $october['totals']);
        $this->assertSame(['labor' => '1066.67', 'materials' => '3600.00', 'running' => '4666.67'], $october['totals']);
        $this->assertSame('46.7', $october['budget']['percent']);
    }

    public function testTheProjectReportListsLaborByWorkerAndEveryMaterialEntryWithMarkup(): void
    {
        ProjectMaterialEntry::factory()->for($this->project)->create(['entry_date' => '2026-10-20']);
        ProjectMaterialEntry::factory()->for($this->project)->create(['entry_date' => '2026-09-15']);

        $report = app(ReportService::class)->projectExpenses($this->project, '2026-10-01', '2026-10-31');

        $this->assertSame(
            [['Abad', 3, '13.33', '1066.67']],
            $report['laborByWorker']->map(fn (array $row) => [$row['user']->last_name, $row['attendances'], $row['hours'], $row['cost']])->all(),
        );
        $this->assertCount(1, $report['materials']);
        $entry = $report['materials']->first();
        $this->assertSame(['3000.00', '0.2000', '600.00', '3600.00'], [$entry->subtotal, $entry->markup_rate, $entry->markup_amount, $entry->total_cost]);
    }

    public function testFileNamesIncludeTheFilters(): void
    {
        $reports = app(ReportService::class);

        $this->assertSame('attendance_2026-10-01_to_2026-10-31.xlsx', $reports->attendanceFileName('2026-10-01', '2026-10-31', null, null, 'xlsx'));
        $this->assertSame(
            "attendance_2026-10-01_to_2026-10-31_ABC-01_{$this->ana->employee_no}.pdf",
            $reports->attendanceFileName('2026-10-01', '2026-10-31', $this->ana, $this->project, 'pdf'),
        );
        $this->assertSame('project-ABC-01_expenses.pdf', $reports->projectExpensesFileName($this->project, null, null, 'pdf'));
        $this->assertSame('project-ABC-01_expenses_2026-10-01_to_2026-10-31.xlsx', $reports->projectExpensesFileName($this->project, '2026-10-01', '2026-10-31', 'xlsx'));
    }
}
