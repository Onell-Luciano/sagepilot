<?php

declare(strict_types=1);

namespace SagePilot\Service;

use Dompdf\Dompdf;
use Dompdf\Options;

final class PdfRenderer
{
    public function generer(string $html, bool $paysage = false): string
    {
        $options = new Options();
        $options->set('defaultFont', 'DejaVu Sans');   // accents, espaces fines
        $options->set('isRemoteEnabled', false);        // aucune ressource externe (images en data URI)
        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', $paysage ? 'landscape' : 'portrait');
        $dompdf->render();

        return (string) $dompdf->output();
    }
}
