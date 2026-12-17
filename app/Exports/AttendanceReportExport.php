<?php

namespace App\Exports;

use App\Exports\Concerns\ReportSheet;
use App\Models\Attendance;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;

/**
 * The attendance report as Excel (T-18): attendance only, no hours or costs. One row per attendance
 * that is not void, sorted by date and employee, and the number of attendance at the end.
 */
class AttendanceReportExport implements FromCollection, ShouldAutoSize, WithEvents, WithHeadings, WithMapping, WithTitle
{
    use ReportSheet;

    private const LAST_COLUMN = 'G';

    /**
     * @param  array<string, mixed>  $report  ReportService::attendance()
     */
    public function __construct(public readonly array $report) {}

    public function title(): string
    {
        return __('Attendance');
    }

    /**
     * @return EloquentCollection<int, Attendance>
     */
    public function collection(): EloquentCollection
    {
        return $this->report['attendances'];
    }

    /**
     * @return list<list<string>>
     */
    public function headings(): array
    {
        return $this->reportHeadings(__('Attendance report'), $this->report['filters'], $this->report['generated_at'], [
            __('Date'), __('Employee No.'), __('Name'), __('Project'), __('In'), __('Out'), __('Status'),
        ]);
    }

    /**
     * @param  Attendance  $attendance
     * @return list<string>
     */
    public function map($attendance): array
    {
        return [
            $attendance->work_date->toDateString(),
            $attendance->user->employee_no,
            $attendance->user->listName(),
            $attendance->project->code.' · '.$attendance->project->name,
            $attendance->clock_in_at->format('g:i A'),
            $attendance->clock_out_at === null ? '' : $attendance->clock_out_at->format('g:i A').($attendance->clockOutDayOffset() > 0 ? ' (+'.$attendance->clockOutDayOffset().'d)' : ''),
            __($attendance->statusLabel()),
        ];
    }

    /**
     * @return array<class-string, callable>
     */
    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();

                $this->styleReportHeader($sheet, self::LAST_COLUMN);
                $this->appendTotalRow($sheet, [
                    'A' => __('Total: :count attendance', ['count' => $this->report['attendances']->count()]),
                ], [], self::LAST_COLUMN);
            },
        ];
    }
}
