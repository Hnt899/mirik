<?php

namespace common\writers;

use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;

class Dompdf extends \PhpOffice\PhpSpreadsheet\Writer\Pdf\Dompdf
{
    public function save($filename, int $flags = 0): void
    {
        $fileHandle = parent::prepareForSave($filename);

        //  Check for paper size and page orientation
        $setup = $this->spreadsheet->getSheet($this->getSheetIndex() ?? 0)->getPageSetup();
        $orientation = $this->getOrientation() ?? $setup->getOrientation();
        $orientation = ($orientation === PageSetup::ORIENTATION_LANDSCAPE) ? 'L' : 'P';
        $printPaperSize = $this->getPaperSize() ?? $setup->getPaperSize();
        $paperSize = self::$paperSizes[$printPaperSize] ?? PageSetup::getPaperSizeDefault();
        if (is_array($paperSize) && count($paperSize) === 2) {
            $paperSize = [0.0, 0.0, $paperSize[0], $paperSize[1]];
        }

        $orientation = ($orientation == 'L') ? 'landscape' : 'portrait';

        //  Create PDF
        $pdf = $this->createExternalWriterInstance();
        $pdf->setPaper([0, 0, 800, 2400], $orientation);

        $options = new \Dompdf\Options();
        $options->set('defaultFont', 'DejaVu Sans');
        $pdf->setOptions($options);

        $pdf->loadHtml($this->generateHTMLAll());
        $pdf->render();

        fwrite($fileHandle, $pdf->output() ?? '');

        parent::restoreStateAfterSave();
    }
}