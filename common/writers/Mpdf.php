<?php

namespace common\writers;

use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;

class Mpdf extends \PhpOffice\PhpSpreadsheet\Writer\Pdf\Mpdf
{
    protected function createExternalWriterInstance(array $config): \Mpdf\Mpdf
    {
        return new \Mpdf\Mpdf($config);
    }

    /**
     * Save Spreadsheet to file.
     *
     * @param string $filename Name of the file to save as
     */
    public function save($filename, int $flags = 0): void
    {
        $fileHandle = parent::prepareForSave($filename);

        //  Check for paper size and page orientation
        $setup = $this->spreadsheet->getSheet($this->getSheetIndex() ?? 0)->getPageSetup();
        $orientation = $this->getOrientation() ?? $setup->getOrientation();
        $orientation = ($orientation === PageSetup::ORIENTATION_LANDSCAPE) ? 'L' : 'P';
        $printPaperSize = $this->getPaperSize() ?? $setup->getPaperSize();
        $paperSize = self::$paperSizes[$printPaperSize] ?? PageSetup::getPaperSizeDefault();

        //  Create PDF
        $config = ['tempDir' => $this->tempDir . '/mpdf'];
        $pdf = $this->createExternalWriterInstance($config);
        $ortmp = $orientation;
        $pdf->_setPageSize($paperSize, $ortmp);
        $pdf->DefOrientation = $orientation;
        
        // Конвертируем дюймы в миллиметры (1 дюйм = 25.4 мм)
        $margins = $this->spreadsheet->getActiveSheet()->getPageMargins();
        // Используем прямое вычисление вместо вызова приватного метода inchesToMm()
        $marginLeft = $margins->getLeft() * 25.4;
        $marginRight = $margins->getRight() * 25.4;
        $marginTop = $margins->getTop() * 25.4;
        $marginBottom = $margins->getBottom() * 25.4;
        
        $pdf->AddPageByArray([
            'orientation' => $orientation,
            'margin-left' => $marginLeft,
            'margin-right' => $marginRight,
            'margin-top' => $marginTop,
            'margin-bottom' => $marginBottom,
        ]);

        //  Document info
        $pdf->SetTitle($this->spreadsheet->getProperties()->getTitle());
        $pdf->SetAuthor($this->spreadsheet->getProperties()->getCreator());
        $pdf->SetSubject($this->spreadsheet->getProperties()->getSubject());
        $pdf->SetKeywords($this->spreadsheet->getProperties()->getKeywords());
        $pdf->SetCreator($this->spreadsheet->getProperties()->getCreator());

        $html = $this->generateHTMLAll();
        
        // Ищем начало body тега
        $bodyLocation = strpos($html, '<body');
        if ($bodyLocation === false) {
            $bodyLocation = strpos($html, '<BODY');
        }
        
        // Если нашли body тег, ищем его закрытие
        if ($bodyLocation !== false) {
            $bodyEndTag = strpos($html, '>', $bodyLocation);
            if ($bodyEndTag !== false) {
                $bodyLocation = $bodyEndTag + 1;
            }
        }
        
        // Make sure first data presented to Mpdf includes body tag
        //   (and any htmlpageheader/htmlpagefooter tags)
        //   so that Mpdf doesn't parse it as content. Issue 2432.
        if ($bodyLocation !== false) {
            $pdf->WriteHTML(substr($html, 0, $bodyLocation));
            $html = substr($html, $bodyLocation);
        }
        
        foreach (explode("\n", $html) as $line) {
            $pdf->WriteHTML("$line\n");
        }

        //  Write to file
        fwrite($fileHandle, $pdf->Output('', 'S'));

        parent::restoreStateAfterSave();
    }
}