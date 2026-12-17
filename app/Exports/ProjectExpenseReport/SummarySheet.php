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
 * Labor, materials, running expenses and, when the project has a budget, the budget and its percentage used.
 */
class SummarySheet implements FromArray, ShouldAutoSize, WithColumnFormatting, WithEvents, WithHeadings, WithTitle
{
    use ReportSheet;

    /**
     * @param  array<string, mixed>  $report  ReportService::projectExpenses()
     */
    public function __construct(private readonly array $report) {}

    public function title(): string
    {
        return __('Summary');
    }

    /**
     * @return list<list<string>>
     */
    public function headings(): array
    {
        return $this->reportHeadings(__('Project expense report'), $this->report['filters'], $this->report['generated_at'], [__('Item'), __('Amount')]);
    }

    /**
     * @return list<list<string|null>>
     */
    public function array(): array
    {
        $totals = $this->report['totals'];
        $budget = $this->report['project']->budget;

        return [
            [__('Labor'), $totals['labor']],
            [__('Materials'), $totals['materials']],
            [__('Running expenses'), $totals['running']],
            [__('Budget'), $budget ?? __('No budget set')],
            [__('Budget used'), $this->report['budget'] ? $this->report['budget']['percent'].'%' : '—'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function columnFormats(): array
    {
        return ['B'.self::FIRST_DATA_ROW.':B'.(self::FIRST_DATA_ROW + 3) => self::MONEY_FORMAT];
    }

    /**
     * @return array<class-string, callable>
     */
    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();

                $this->styleReportHeader($sheet, 'B');
                $sheet->getStyle('A'.(self::FIRST_DATA_ROW + 2).':B'.(self::FIRST_DATA_ROW + 2))->getFont()->setBold(true);
                $sheet->getStyle('B'.(self::FIRST_DATA_ROW + 4))->getAlignment()->setHorizontal('right');
            },
        ];
    }
}
