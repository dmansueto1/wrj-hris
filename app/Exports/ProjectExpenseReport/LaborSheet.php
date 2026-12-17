<?php

namespace App\Exports\ProjectExpenseReport;

use App\Exports\Concerns\ReportSheet;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;

/**
 * Hours and labor cost per employee on the project (counted attendance), by last name, with totals.
 */
class LaborSheet implements FromArray, ShouldAutoSize, WithColumnFormatting, WithEvents, WithHeadings, WithTitle
{
    use ReportSheet;

    /**
     * @param  array<string, mixed>  $report  ReportService::projectExpenses()
     */
    public function __construct(private readonly array $report) {}

    public function title(): string
    {
        return __('Labor by worker');
    }

    /**
     * @return list<list<string>>
     */
    public function headings(): array
    {
        return $this->reportHeadings(__('Project expense report: labor by worker'), $this->report['filters'], $this->report['generated_at'], [
            __('Employee No.'), __('Name'), __('Attendance'), __('Hours'), __('Labor cost'),
        ]);
    }

    /**
     * @return list<list<string|int>>
     */
    public function array(): array
    {
        return $this->report['laborByWorker']->map(fn (array $row) => [
            $row['user']->employee_no,
            $row['user']->listName(),
            $row['attendances'],
            $row['hours'],
            $row['cost'],
        ])->all();
    }

    /**
     * @return array<string, string>
     */
    public function columnFormats(): array
    {
        return ['D' => self::MONEY_FORMAT, 'E' => self::MONEY_FORMAT];
    }

    /**
     * @return array<class-string, callable>
     */
    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();

                $this->styleReportHeader($sheet, 'E');
                $this->appendTotalRow($sheet, [
                    'B' => __('Total labor'),
                    'C' => $this->report['laborTotals']['attendances'],
                    'D' => $this->report['laborTotals']['hours'],
                    'E' => $this->report['totals']['labor'],
                ], ['D', 'E'], 'E');
            },
        ];
    }
}
