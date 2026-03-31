<?php

namespace App\Libraries;

use Dompdf\Dompdf;
use Dompdf\Options;

class Pdf
{
    /**
     * Generate PDF from HTML
     *
     * @param string $html
     * @param string $filename
     * @param bool $stream
     * @param mixed $paper
     * @param string $orientation
     * @return mixed
     */
    public function generate($html, $filename = 'document', $stream = true, $paper = 'A4', $orientation = 'portrait')
    {
        $options = new Options();
        $options->set('isRemoteEnabled', true);
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('defaultEncoding', 'UTF-8');

        $dompdf = new Dompdf($options);

        // Trik khusus PHP 8.1/8.2+: Ubah karakter ke HTML Entities agar tidak diproses mbstring/iconv
        $html = mb_convert_encoding($html, 'HTML-ENTITIES', 'UTF-8');

        $dompdf->loadHtml($html);
        $dompdf->setPaper($paper, $orientation);
        $dompdf->render();

        if ($stream) {
            $dompdf->stream($filename . '.pdf', ["Attachment" => false]);
            exit(); 
        } else {
            return $dompdf->output();
        }
    }
}
