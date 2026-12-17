<?php

namespace App\Support;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;

/**
 * Renders a report view (resources/views/reports/pdf) to an A4 PDF with "Page X of Y" in the
 * bottom-right corner of every page (T-18).
 */
class ReportPdf
{
    /**
     * @param  array<string, mixed>  $data
     * @param  'portrait'|'landscape'  $orientation
     */
    public static function download(string $view, array $data, string $orientation, string $fileName): Response
    {
        $pdf = Pdf::loadView($view, $data)
            ->setPaper('a4', $orientation)
            // Embed only the characters used, not the whole DejaVu font (about 850 KB per file).
            ->setOption('isFontSubsettingEnabled', true);
        $pdf->render();

        // Page numbers are written after rendering, when the page count is known.
        $dompdf = $pdf->getDomPDF();
        $canvas = $dompdf->getCanvas();
        $canvas->page_text(
            $canvas->get_width() - 110,
            $canvas->get_height() - 30,
            __('Page {PAGE_NUM} of {PAGE_COUNT}'),
            $dompdf->getFontMetrics()->getFont('DejaVu Sans'),
            8,
            [0.35, 0.35, 0.35],
        );

        return $pdf->download($fileName);
    }
}
