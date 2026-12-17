<?php

namespace App\Exports;

use App\Exports\ProjectExpenseReport\LaborSheet;
use App\Exports\ProjectExpenseReport\MaterialsSheet;
use App\Exports\ProjectExpenseReport\SummarySheet;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

/**
 * The project expense report as Excel (T-18): Summary (labor, materials, running expenses, budget
 * used), Labor by worker, and Materials (every purchase with its markup).
 */
class ProjectExpenseReportExport implements Export, WithMultipleSheets
{
    /**
     * @param  array<string, mixed>  $report  ReportService::projectExpenses()
     */
    public function __construct(public readonly array $report) {}

    /**
     * @return list<object>
     */
    public function sheets(): array
    {
        return [new SummarySheet($this->report), new LaborSheet($this->report), new MaterialsSheet($this->report)];
    }
}
