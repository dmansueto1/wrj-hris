<?php

namespace App\Http\Controllers;

use App\Exports\AttendanceReportExport;
use App\Exports\ProjectExpenseReportExport;
use App\Http\Requests\Reports\AttendanceReportRequest;
use App\Http\Requests\Reports\ProjectExpenseReportRequest;
use App\Services\ReportService;
use App\Support\ReportPdf;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\Response;

/**
 * Report downloads (T-18), Admin and Staff (reports.export): the attendance report and the project
 * expense report, each as Excel (xlsx) or PDF.
 */
class ReportExportController extends Controller
{
    public function __construct(private readonly ReportService $reports) {}

    public function attendance(AttendanceReportRequest $request, string $format): Response
    {
        $from = $request->string('from')->toString();
        $to = $request->string('to')->toString();
        $user = $request->chosenUser();
        $project = $request->chosenProject();

        $report = $this->reports->attendance($from, $to, $user, $project);
        $fileName = $this->reports->attendanceFileName($from, $to, $user, $project, $format);

        return $format === 'pdf'
            ? ReportPdf::download('reports.pdf.attendance', ['report' => $report], 'landscape', $fileName)
            : Excel::download(new AttendanceReportExport($report), $fileName);
    }

    public function projectExpenses(ProjectExpenseReportRequest $request, string $format): Response
    {
        $project = $request->chosenProject();
        $from = $request->filled('from') ? $request->string('from')->toString() : null;
        $to = $request->filled('to') ? $request->string('to')->toString() : null;

        $report = $this->reports->projectExpenses($project, $from, $to);
        $fileName = $this->reports->projectExpensesFileName($project, $from, $to, $format);

        return $format === 'pdf'
            ? ReportPdf::download('reports.pdf.project-expenses', ['report' => $report], 'portrait', $fileName)
            : Excel::download(new ProjectExpenseReportExport($report), $fileName);
    }
}
