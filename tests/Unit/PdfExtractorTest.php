<?php

namespace Tests\Unit;

use App\Models\Source;
use App\Services\Extraction\PdfExtractor;
use PHPUnit\Framework\TestCase;

class PdfExtractorTest extends TestCase
{
    public function test_extracts_plain_text_file_and_handles_missing_or_invalid_pdf(): void
    {
        $extractor = new PdfExtractor();

        $missing = $extractor->extractFromPath('/nonexistent/file.pdf');
        $this->assertEquals(Source::STATUS_FAILED, $missing['status']);

        $tmpTxt = tempnam(sys_get_temp_dir(), 'menu_') . '.txt';
        file_put_contents($tmpTxt, "Masala Dosa - Rs 120\nFilter Coffee - Rs 60");
        $txtResult = $extractor->extractFromPath($tmpTxt, 'text/plain');
        @unlink($tmpTxt);

        $this->assertEquals(Source::STATUS_EXTRACTED, $txtResult['status']);
        $this->assertStringContainsString('Masala Dosa', (string) $txtResult['text']);

        $badPdf = tempnam(sys_get_temp_dir(), 'bad_') . '.pdf';
        file_put_contents($badPdf, 'not a real pdf binary');
        $badResult = $extractor->extractFromPath($badPdf, 'application/pdf');
        @unlink($badPdf);

        $this->assertEquals(Source::STATUS_FAILED, $badResult['status']);
        $this->assertNotNull($badResult['error']);
    }
}
