<?php

namespace App\Exports\ProjectExpenseReport;

use App\Exports\Concerns\ReportSheet;
use App\Models\ProjectMaterialEntry;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

/**
 * Every material purchase on the project, oldest first, with the markup rate saved on it, and totals.
 */
class MaterialsSheet implements FromArray, ShouldAutoSize, WithColumnFormatting, WithEvents, WithHeadings, WithTitle
{
    use ReportSheet;

    /**
     * @param  array<string, mixed>  $report  ReportService::projectExpenses()
     */
    public function __construct(private readonly array $report) {}

    public function title(): string
    {
        return __('Materials');
    }

    /**
     * @return list<list<string>>
     */
    public function headings(): array
    {
        return $this->reportHeadings(__('Project expense report: materials'), $this->report['filters'], $this->report['generated_at'], [
            __('Date'), __('Code'), __('Material'), __('Unit'), __('Quantity'), __('Unit price'), __('Subtotal'), __('Markup rate'), __('Markup'), __('Total cost'),
        ]);
    }

    /**
     * @return list<list<string>>
     */
    public function array(): array
    {
        return $this->report['materials']->map(fn (ProjectMaterialEntry $entry) => [
            $entry->entry_date->toDateString(),
            $entry->material->code,
            $entry->material->name,
            $entry->material->unit,
            $entry->quantity,
            $entry->unit_price,
            $entry->subtotal,
            $entry->markup_rate,
            $entry->markup_amount,
            $entry->total_cost,
        ])->all();
    }

    /**
     * @return array<string, string>
     */
    public function columnFormats(): array
    {
        return [
            'E' => self::MONEY_FORMAT,
            'F' => self::MONEY_FORMAT,
            'G' => self::MONEY_FORMAT,
            'H' => NumberFormat::FORMAT_PERCENTAGE,
            'I' => self::MONEY_FORMAT,
            'J' => self::MONEY_FORMAT,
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
                $totals = $this->report['materialTotals'];

                $this->styleReportHeader($sheet, 'J');
                $this->appendTotalRow($sheet, [
                    'C' => __('Total materials'),
                    'G' => $totals['subtotal'],
                    'I' => $totals['markup'],
                    'J' => $totals['total'],
                ], ['G', 'I', 'J'], 'J');
            },
        ];
    }
}
