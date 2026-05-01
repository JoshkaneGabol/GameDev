<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use Smalot\PdfParser\Parser;

class PDFService
{
    /**
     * Extract text from a PDF file.
     */
    public function extractText($pdfPath)
    {
        $fullPath = Storage::path($pdfPath);
        $parser = new Parser();
        $pdf = $parser->parseFile($fullPath);
        return $pdf->getText();
    }
}
