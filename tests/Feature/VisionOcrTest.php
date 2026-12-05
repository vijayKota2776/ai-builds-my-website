<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Source;
use App\Models\User;
use App\Services\AI\GeminiService;
use App\Services\Extraction\PdfExtractor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VisionOcrTest extends TestCase
{
    use RefreshDatabase;

    public function test_image_upload_with_run_ocr_calls_gemini_vision_and_stores_text(): void
    {
        Storage::fake('public');
        config(['services.gemini.api_key' => 'test-gemini-key']);

        Http::fake([
            '*' => Http::response([
                'candidates' => [[
                    'content' => ['parts' => [[
                        'text' => "Menu Board:\nMasala Chai - Rs 40\nBun Maska - Rs 60\nOpen 7am - 10pm",
                    ]]],
                ]],
            ], 200),
        ]);

        $user = User::factory()->create();
        $business = Business::create([
            'user_id' => $user->id,
            'name' => 'Irani Cafe',
            'slug' => 'irani-cafe',
        ]);

        $image = UploadedFile::fake()->image('menu-board.jpg', 800, 600);

        $this->actingAs($user)
            ->post(route('businesses.sources.image', $business), [
                'image' => $image,
                'caption' => 'Menu Board Photo',
                'run_ocr' => '1',
            ])
            ->assertRedirect(route('businesses.sources.index', $business));

        $source = Source::where('business_id', $business->id)->firstOrFail();
        $this->assertEquals(Source::STATUS_EXTRACTED, $source->extraction_status);
        $this->assertTrue((bool) ($source->metadata['ocr'] ?? false));
        $this->assertStringContainsString('Masala Chai - Rs 40', (string) $source->extracted_text);
    }

    public function test_reextract_on_image_triggers_ocr_and_handles_missing_api_key_gracefully(): void
    {
        Storage::fake('public');
        config(['services.gemini.api_key' => '']);

        $user = User::factory()->create();
        $business = Business::create([
            'user_id' => $user->id,
            'name' => 'Irani Cafe',
            'slug' => 'irani-cafe',
        ]);

        $image = UploadedFile::fake()->image('flyer.png', 400, 400);
        $this->actingAs($user)->post(route('businesses.sources.image', $business), [
            'image' => $image,
            'caption' => 'Flyer',
        ]);

        $source = Source::firstOrFail();

        $this->actingAs($user)
            ->post(route('businesses.sources.extract', [$business, $source]))
            ->assertRedirect(route('businesses.sources.index', $business))
            ->assertSessionHas('error');

        $this->assertStringContainsString('Gemini API key is not configured', (string) $source->fresh()->extraction_error);
    }

    public function test_pdf_extractor_uses_gemini_ocr_fallback_for_empty_text_pdf(): void
    {
        config(['services.gemini.api_key' => 'test-gemini-key']);

        Http::fake([
            '*' => Http::response([
                'candidates' => [[
                    'content' => ['parts' => [[
                        'text' => 'Scanned Brochure: Phone +91 9876543210',
                    ]]],
                ]],
            ], 200),
        ]);

        // Build a valid minimal 1-page PDF with accurate xref offsets and no text objects
        $obj1 = "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n";
        $obj2 = "2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n";
        $obj3 = "3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 200 200] >>\nendobj\n";

        $header = "%PDF-1.4\n";
        $offset1 = strlen($header);
        $offset2 = $offset1 + strlen($obj1);
        $offset3 = $offset2 + strlen($obj2);
        $xrefOffset = $offset3 + strlen($obj3);

        $blankPdf = $header . $obj1 . $obj2 . $obj3
            . "xref\n0 4\n"
            . "0000000000 65535 f \n"
            . sprintf("%010d 00000 n \n", $offset1)
            . sprintf("%010d 00000 n \n", $offset2)
            . sprintf("%010d 00000 n \n", $offset3)
            . "trailer\n<< /Size 4 /Root 1 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF";

        $tmpPdf = tempnam(sys_get_temp_dir(), 'scan_') . '.pdf';
        file_put_contents($tmpPdf, $blankPdf);

        $extractor = new PdfExtractor(app(GeminiService::class));
        $result = $extractor->extractFromPath($tmpPdf, 'application/pdf');
        @unlink($tmpPdf);

        $this->assertEquals(Source::STATUS_EXTRACTED, $result['status']);
        $this->assertTrue((bool) ($result['metadata']['ocr'] ?? false));
        $this->assertStringContainsString('+91 9876543210', (string) $result['text']);
    }
}
