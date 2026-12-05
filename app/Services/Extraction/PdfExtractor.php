<?php

namespace App\Services\Extraction;

use App\Models\Source;
use App\Services\AI\GeminiService;
use Smalot\PdfParser\Parser;
use Throwable;

class PdfExtractor
{
    public function __construct(private readonly ?GeminiService $geminiService = null)
    {
    }
    /**
     * Extract text from an uploaded PDF or plain-text document.
     *
     * @return array{status: string, text: ?string, error: ?string, metadata: array<string, mixed>}
     */
    public function extractFromPath(string $absolutePath, ?string $mimeType = null): array
    {
        if (! is_file($absolutePath) || ! is_readable($absolutePath)) {
            return [
                'status' => Source::STATUS_FAILED,
                'text' => null,
                'error' => 'Uploaded document could not be read from storage.',
                'metadata' => [],
            ];
        }

        $extension = strtolower(pathinfo($absolutePath, PATHINFO_EXTENSION));

        if (in_array($extension, ['txt', 'csv'], true) || in_array($mimeType, ['text/plain', 'text/csv'], true)) {
            $raw = file_get_contents($absolutePath);
            $text = $this->normalizeText((string) $raw);

            if ($text === '') {
                return [
                    'status' => Source::STATUS_FAILED,
                    'text' => null,
                    'error' => 'The uploaded text file is empty.',
                    'metadata' => [],
                ];
            }

            return [
                'status' => Source::STATUS_EXTRACTED,
                'text' => $text,
                'error' => null,
                'metadata' => ['format' => $extension ?: 'text'],
            ];
        }

        try {
            $parser = new Parser();
            $pdf = $parser->parseFile($absolutePath);
            $text = $this->normalizeText($pdf->getText());
            $pages = count($pdf->getPages());

            if ($text === '') {
                if ($this->geminiService && filled(config('services.gemini.api_key'))) {
                    try {
                        $ocrText = $this->geminiService->extractTextFromFile(
                            $absolutePath,
                            'application/pdf',
                            basename($absolutePath)
                        );
                        if ($ocrText !== null && trim($ocrText) !== '') {
                            return [
                                'status' => Source::STATUS_EXTRACTED,
                                'text' => $this->normalizeText($ocrText),
                                'error' => null,
                                'metadata' => ['pages' => $pages, 'format' => 'pdf', 'ocr' => true],
                            ];
                        }
                    } catch (Throwable $ocrError) {
                        return [
                            'status' => Source::STATUS_RESTRICTED,
                            'text' => null,
                            'error' => 'Scanned PDF detected and Gemini OCR failed: ' . $ocrError->getMessage(),
                            'metadata' => ['pages' => $pages],
                        ];
                    }
                }

                return [
                    'status' => Source::STATUS_RESTRICTED,
                    'text' => null,
                    'error' => 'No selectable text was found in this PDF (it may be a scanned document requiring OCR). Please configure GEMINI_API_KEY for OCR or enter key details manually.',
                    'metadata' => ['pages' => $pages],
                ];
            }

            return [
                'status' => Source::STATUS_EXTRACTED,
                'text' => $text,
                'error' => null,
                'metadata' => ['pages' => $pages, 'format' => 'pdf'],
            ];
        } catch (Throwable $e) {
            return [
                'status' => Source::STATUS_FAILED,
                'text' => null,
                'error' => 'Unable to parse PDF document: ' . $e->getMessage(),
                'metadata' => [],
            ];
        }
    }

    private function normalizeText(string $text): string
    {
        $text = preg_replace('/[ \t]+/', ' ', $text) ?? $text;
        $text = preg_replace("/\r\n|\r/", "\n", $text) ?? $text;
        $text = preg_replace("/\n{3,}/", "\n\n", $text) ?? $text;

        return mb_substr(trim($text), 0, 50000);
    }
}
