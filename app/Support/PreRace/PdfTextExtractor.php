<?php

namespace App\Support\PreRace;

use Illuminate\Support\Facades\Process;
use RuntimeException;

/**
 * The text of a PDF, laid out as on the page, from the first installed tool
 * of config fia.pdf_to_text (pdftotext or Ghostscript).
 */
class PdfTextExtractor
{
    /**
     * @throws RuntimeException when no tool is installed or it fails
     */
    public function extract(string $pdf): string
    {
        $tool = $this->tool();
        $path = tempnam(sys_get_temp_dir(), 'fia-pdf-');

        try {
            file_put_contents($path, $pdf);
            $result = Process::timeout(60)->run($this->command($tool, $path));

            if ($result->failed()) {
                throw new RuntimeException("{$tool} could not read the PDF: ".trim($result->errorOutput()));
            }

            return $result->output();
        } finally {
            @unlink($path);
        }
    }

    private function tool(): string
    {
        foreach (config('fia.pdf_to_text') as $tool) {
            if (Process::run(['sh', '-c', 'command -v '.escapeshellarg($tool)])->successful()) {
                return $tool;
            }
        }

        throw new RuntimeException('No PDF text tool found: install poppler-utils (pdftotext) or Ghostscript (gs).');
    }

    /**
     * @return list<string>
     */
    private function command(string $tool, string $path): array
    {
        return match ($tool) {
            'pdftotext' => ['pdftotext', '-layout', $path, '-'],
            'gs' => ['gs', '-q', '-dNOPAUSE', '-dBATCH', '-dSAFER', '-sDEVICE=txtwrite', '-sOutputFile=-', $path],
            default => throw new RuntimeException("Unknown PDF text tool {$tool}."),
        };
    }
}
