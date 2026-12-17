<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Project;
use App\Models\ProjectMaterialEntry;
use App\Models\User;
use App\Support\Money;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * The attendance report and the project expense report (T-18, PRD US-32), downloaded as Excel or PDF
 * from /reports. The attendance report is attendance only (every record that is not void, as All
 * Attendance), without hours or costs; project figures come from ProjectExpenseService.
 */
class ReportService
{
    /** Printed at the top of every report. */
    public const COMPANY_NAME = 'WRJ88 Construction Corporation';

    public function __construct(private readonly ProjectExpenseService $expenses) {}

    /**
     * Attendance only, no hours or costs: every attendance that is not void between two work dates
     * (Y-m-d, both included), optionally for one employee and/or one project, sorted by date,
     * employee (last name) and clock-in.
     *
     * @return array{
     *     from: string,
     *     to: string,
     *     filters: list<string>,
     *     generated_at: CarbonInterface,
     *     attendances: EloquentCollection<int, Attendance>
     * }
     */
    public function attendance(string $from, string $to, ?User $user, ?Project $project): array
    {
        $attendances = Attendance::query()
            ->whereBetween('attendances.work_date', [$from, $to])
            ->when($user, fn (Builder $query, User $user) => $query->where('attendances.user_id', $user->id))
            ->when($project, fn (Builder $query, Project $project) => $query->where('attendances.project_id', $project->id))
            ->whereIn('attendances.status', Attendance::PRESENT_STATUSES)
            ->join('users', 'users.id', '=', 'attendances.user_id')
            ->select('attendances.*')
            ->with(['project', 'user' => fn ($query) => $query->withTrashed()])
            ->orderBy('attendances.work_date')
            ->orderBy('users.last_name')
            ->orderBy('users.first_name')
            ->orderBy('attendances.user_id')
            ->orderBy('attendances.clock_in_at')
            ->orderBy('attendances.id')
            ->get();

        return [
            'from' => $from,
            'to' => $to,
            'filters' => array_values(array_filter([
                self::rangeLabel($from, $to),
                $user ? __('Employee: :name (:no)', ['name' => $user->listName(), 'no' => $user->employee_no]) : __('All employees'),
                $project ? __('Project: :code · :name', ['code' => $project->code, 'name' => $project->name]) : __('All projects'),
            ])),
            'generated_at' => now(),
            'attendances' => $attendances,
        ];
    }

    /**
     * A project's expenses over an optional date range (Y-m-d, both included; null = all dates):
     * the totals and budget used as on the project page, labor by worker, and every material entry.
     *
     * @return array{
     *     project: Project,
     *     from: string|null,
     *     to: string|null,
     *     filters: list<string>,
     *     generated_at: CarbonInterface,
     *     totals: array{labor: string, materials: string, running: string},
     *     budget: array{percent: string, width: int, level: string}|null,
     *     laborByWorker: Collection<int, array{user: User, attendances: int, hours: string, cost: string}>,
     *     laborTotals: array{attendances: int, hours: string},
     *     materials: EloquentCollection<int, ProjectMaterialEntry>,
     *     materialTotals: array{subtotal: string, markup: string, total: string}
     * }
     */
    public function projectExpenses(Project $project, ?string $from, ?string $to): array
    {
        $totals = $this->expenses->totals($project, $from, $to);
        $laborByWorker = $this->expenses->allLaborByWorker($project, $from, $to);
        $materials = $this->expenses->materialEntries($project, $from, $to);

        return [
            'project' => $project,
            'from' => $from,
            'to' => $to,
            'filters' => [
                __('Project: :code · :name', ['code' => $project->code, 'name' => $project->name]),
                $from === null && $to === null ? __('All dates') : self::rangeLabel($from, $to),
            ],
            'generated_at' => now(),
            'totals' => $totals,
            'budget' => $this->expenses->budgetUsage($totals['running'], $project->budget),
            'laborByWorker' => $laborByWorker,
            'laborTotals' => [
                'attendances' => (int) $laborByWorker->sum('attendances'),
                'hours' => self::sum($laborByWorker->pluck('hours')),
            ],
            'materials' => $materials,
            'materialTotals' => [
                'subtotal' => self::sum($materials->pluck('subtotal')),
                'markup' => self::sum($materials->pluck('markup_amount')),
                'total' => self::sum($materials->pluck('total_cost')),
            ],
        ];
    }

    /**
     * "attendance_2026-10-01_to_2026-10-31.xlsx", with the project code and employee no. when chosen.
     */
    public function attendanceFileName(string $from, string $to, ?User $user, ?Project $project, string $extension): string
    {
        $parts = array_filter(['attendance', $from, 'to', $to, $project?->code, $user?->employee_no]);

        return self::safe(implode('_', $parts)).'.'.$extension;
    }

    /**
     * "project-ABC-01_expenses.pdf", with the date range when one is chosen.
     */
    public function projectExpensesFileName(Project $project, ?string $from, ?string $to, string $extension): string
    {
        $name = 'project-'.$project->code.'_expenses';

        if ($from !== null || $to !== null) {
            $name .= '_'.($from ?? 'start').'_to_'.($to ?? 'today');
        }

        return self::safe($name).'.'.$extension;
    }

    /**
     * "Oct 1, 2026 – Oct 31, 2026"; an open end shows "…".
     */
    private static function rangeLabel(?string $from, ?string $to): string
    {
        $date = fn (?string $value) => $value === null ? '…' : Carbon::parse($value)->format('M j, Y');

        return $date($from).' – '.$date($to);
    }

    /**
     * Letters, digits, "-" and "_" only, so a project code never breaks the file name.
     */
    private static function safe(string $name): string
    {
        return (string) preg_replace('/[^A-Za-z0-9_-]+/', '-', $name);
    }

    /**
     * Two-decimal amounts added in centavos ("4.50" + "4.50" → "9.00"). No floats.
     *
     * @param  Collection<int, mixed>  $amounts
     */
    private static function sum(Collection $amounts): string
    {
        return Money::fromCentavos($amounts->sum(fn ($amount) => Money::toCentavos((string) ($amount ?? '0'))));
    }
}
