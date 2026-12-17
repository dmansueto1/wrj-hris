<?php

namespace App\Exports\Concerns;

use App\Services\ReportService;
use Carbon\CarbonInterface;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * The layout every report sheet shares (T-18): company name, report title, filters used and the
 * generated date and time (Manila) in rows 1–4, a blank row, then the column headings in row 6.
 * Amounts are written as numbers ("360.00" becomes a numeric cell) and shown as #,##0.00.
 */
trait ReportSheet
{
    /** Excel number format for pesos and hours. */
    public const MONEY_FORMAT = '#,##0.00';

    /** Row of the column headings; the data starts on the row after it. */
    public const HEADING_ROW = 6;

    public const FIRST_DATA_ROW = 7;

    /**
     * @param  list<string>  $filters
     * @param  list<string>  $columns
     * @return list<list<string>>
     */
    protected function reportHeadings(string $title, array $filters, CarbonInterface $generatedAt, array $columns): array
    {
        return [
            [ReportService::COMPANY_NAME],
            [$title],
            [implode(' · ', $filters)],
            [__('Generated :date', ['date' => $generatedAt->copy()->timezone(config('app.timezone'))->format('M j, Y g:i A')])],
            [''],
            $columns,
        ];
    }

    /**
     * Bold company name and title, and a shaded heading row from A to $lastColumn.
     */
    protected function styleReportHeader(Worksheet $sheet, string $lastColumn): void
    {
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(12);

        $headings = $sheet->getStyle('A'.self::HEADING_ROW.':'.$lastColumn.self::HEADING_ROW);
        $headings->getFont()->setBold(true);
        $headings->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('E8EEF7');
    }

    /**
     * Writes a bold totals row after the last row and formats the given columns as amounts.
     *
     * @param  array<string, string|int>  $cells  column letter => value
     * @param  list<string>  $amountColumns
     */
    protected function appendTotalRow(Worksheet $sheet, array $cells, array $amountColumns, string $lastColumn): void
    {
        $row = $sheet->getHighestRow() + 1;

        foreach ($cells as $column => $value) {
            $sheet->setCellValue($column.$row, $value);
        }

        foreach ($amountColumns as $column) {
            $sheet->getStyle($column.$row)->getNumberFormat()->setFormatCode(self::MONEY_FORMAT);
        }

        $sheet->getStyle('A'.$row.':'.$lastColumn.$row)->getFont()->setBold(true);
        $sheet->getStyle('A'.$row.':'.$lastColumn.$row)->getBorders()->getTop()->setBorderStyle(Border::BORDER_THIN);
    }
}
