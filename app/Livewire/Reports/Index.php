<?php

namespace App\Livewire\Reports;

use App\Models\Project;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Reports (T-18, PRD US-32), Admin and Staff: choose the filters of the attendance report or the
 * project expense report and download it as Excel or PDF. The download itself is the export URL
 * (ReportExportController), so this page only checks the filters and sends the browser there.
 *
 * @property-read list<array{value: string, label: string, hint: string|null}> $employeeOptions
 * @property-read Collection<int, Project> $projects
 */
#[Title('Reports')]
class Index extends Component
{
    public const REPORTS = ['attendance', 'project-expenses'];

    public const FORMATS = ['xlsx', 'pdf'];

    /** Attendance report: the date range (this month by default), employee and project ('' = all). */
    public string $attendanceFrom = '';

    public string $attendanceTo = '';

    public string $attendanceUser = '';

    public string $attendanceProject = '';

    /** Project expense report: the project (required) and an optional date range. */
    public string $expenseProject = '';

    public string $expenseFrom = '';

    public string $expenseTo = '';

    /**
     * Runs on every request (first render and every action), so the permission is re-checked each time.
     */
    public function boot(): void
    {
        abort_unless(Auth::user()?->can('reports.export'), 403);
    }

    public function mount(): void
    {
        $this->attendanceFrom = now()->startOfMonth()->toDateString();
        $this->attendanceTo = now()->endOfMonth()->toDateString();
    }

    /**
     * Check the report's filters, then send the browser to its download URL.
     */
    public function export(string $report, string $format): void
    {
        abort_unless(in_array($report, self::REPORTS, true) && in_array($format, self::FORMATS, true), 404);

        if ($report === 'attendance') {
            $this->validate([
                'attendanceFrom' => ['required', 'date_format:Y-m-d'],
                'attendanceTo' => ['required', 'date_format:Y-m-d', 'after_or_equal:attendanceFrom'],
                'attendanceUser' => ['nullable', 'integer', 'exists:users,id'],
                'attendanceProject' => ['nullable', 'integer', 'exists:projects,id'],
            ], [], [
                'attendanceFrom' => __('from date'),
                'attendanceTo' => __('to date'),
                'attendanceUser' => __('employee'),
                'attendanceProject' => __('project'),
            ]);

            $this->redirect(route('reports.attendance', array_filter([
                'format' => $format,
                'from' => $this->attendanceFrom,
                'to' => $this->attendanceTo,
                'user' => $this->attendanceUser,
                'project' => $this->attendanceProject,
            ], fn (string $value) => $value !== '')));

            return;
        }

        $this->validate([
            'expenseProject' => ['required', 'integer', Rule::exists('projects', 'id')->whereNull('deleted_at')],
            'expenseFrom' => ['nullable', 'date_format:Y-m-d'],
            'expenseTo' => ['nullable', 'date_format:Y-m-d', Rule::when($this->expenseFrom !== '', 'after_or_equal:expenseFrom')],
        ], [
            'expenseProject.required' => __('Choose a project.'),
        ], [
            'expenseProject' => __('project'),
            'expenseFrom' => __('from date'),
            'expenseTo' => __('to date'),
        ]);

        $this->redirect(route('reports.project-expenses', array_filter([
            'format' => $format,
            'project' => $this->expenseProject,
            'from' => $this->expenseFrom,
            'to' => $this->expenseTo,
        ], fn (string $value) => $value !== '')));
    }

    /**
     * Back to this month, all employees and all projects.
     */
    public function clearAttendanceFilters(): void
    {
        $this->reset('attendanceUser', 'attendanceProject');
        $this->mount();
        $this->resetValidation();
    }

    public function clearExpenseFilters(): void
    {
        $this->reset('expenseProject', 'expenseFrom', 'expenseTo');
        $this->resetValidation();
    }

    /**
     * Employees for the attendance report, "Abad, Ana" with the employee no. as hint. Inactive and
     * archived employees are included so their past attendance can still be reported.
     *
     * @return list<array{value: string, label: string, hint: string|null}>
     */
    #[Computed]
    public function employeeOptions(): array
    {
        return User::withTrashed()
            ->permission('attendance.clock')
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get(['id', 'first_name', 'last_name', 'employee_no'])
            ->map(fn (User $person) => ['value' => (string) $person->id, 'label' => $person->listName(), 'hint' => $person->employee_no])
            ->values()
            ->all();
    }

    /**
     * Every project that is not archived, A–Z.
     *
     * @return Collection<int, Project>
     */
    #[Computed]
    public function projects(): Collection
    {
        return Project::query()->orderBy('name')->get(['id', 'code', 'name']);
    }

    public function render(): View
    {
        return view('livewire.reports.index', [
            'thisMonth' => [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()],
        ]);
    }
}
