<?php

namespace App\Support;

use Barryvdh\DomPDF\PDF;

/** Footer tiap halaman PDF: teks kiri + "Hal X / Y". Tanpa enable_php Dompdf (render dulu, lalu gambar lewat canvas). */
class PdfFooter
{
    public static function apply(PDF $pdf, string $leftText): void
    {
        $pdf->render();
        $dompdf = $pdf->getDomPDF();
        $canvas = $dompdf->getCanvas();
        $font = $dompdf->getFontMetrics()->getFont('DejaVu Sans', 'normal');
        $y = $canvas->get_height() - 30;
        $color = [0.45, 0.5, 0.6];

        $canvas->page_text(36, $y, $leftText, $font, 7.5, $color);
        $canvas->page_text($canvas->get_width() - 96, $y, 'Hal {PAGE_NUM} / {PAGE_COUNT}', $font, 7.5, $color);
    }
}
