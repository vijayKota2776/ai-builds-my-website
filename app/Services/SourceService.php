<?php

namespace App\Services;

use App\Models\Business;
use App\Models\Source;
use App\Services\AI\GeminiService;
use App\Services\Extraction\PdfExtractor;
use App\Services\Extraction\SocialMediaExtractor;
use App\Services\Extraction\WebsiteExtractor;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Throwable;

class SourceService
{
    public function __construct(
        private readonly PdfExtractor $pdfExtractor,
        private readonly WebsiteExtractor $websiteExtractor,
        private readonly SocialMediaExtractor $socialMediaExtractor,
        private readonly GeminiService $geminiService,
    ) {
    }

    public function createUrlSource(Business $business, array $data): Source
    {
        $type = $data['type'];
        $url = trim($data['url']);
        $host = parse_url($url, PHP_URL_HOST) ?: $url;

        $source = Source::create([
            'business_id' => $business->id,
            'type' => $type,
            'label' => ! empty($data['label']) ? trim($data['label']) : $host,
            'url' => $url,
            'extraction_status' => Source::STATUS_PENDING,
        ]);

        return $this->extractSource($source);
    }

    public function createDocumentSource(Business $business, UploadedFile $file, string $type, ?string $label = null): Source
    {
        $path = $file->store("sources/{$business->id}/documents", 'local');

        $source = Source::create([
            'business_id' => $business->id,
            'type' => $type,
            'label' => ! empty($label) ? trim($label) : $file->getClientOriginalName(),
            'file_path' => $path,
            'mime_type' => $file->getClientMimeType(),
            'file_size' => $file->getSize(),
            'extraction_status' => Source::STATUS_PENDING,
        ]);

        return $this->extractSource($source);
    }

    public function createImageSource(Business $business, UploadedFile $file, ?string $caption = null, bool $runOcr = false): Source
    {
        $path = $file->store("sources/{$business->id}/images", 'public');
        $label = ! empty($caption) ? trim($caption) : $file->getClientOriginalName();

        $source = Source::create([
            'business_id' => $business->id,
            'type' => Source::TYPE_IMAGE,
            'label' => $label,
            'file_path' => $path,
            'mime_type' => $file->getClientMimeType(),
            'file_size' => $file->getSize(),
            'extraction_status' => Source::STATUS_EXTRACTED,
            'extracted_text' => ! empty($caption) ? "Gallery photo caption: {$label}" : null,
            'metadata' => ['disk' => 'public', 'caption' => $label],
            'extracted_at' => now(),
        ]);

        if ($runOcr && filled(config('services.gemini.api_key'))) {
            return $this->extractImageWithOcr($source);
        }

        return $source;
    }

    public function extractImageWithOcr(Source $source): Source
    {
        $caption = $source->metadata['caption'] ?? $source->label;
        $absolutePath = Storage::disk('public')->path((string) $source->file_path);
        $mimeType = $source->mime_type ?: 'image/jpeg';

        try {
            $ocrText = $this->geminiService->extractTextFromFile($absolutePath, $mimeType, (string) $source->label);
            $combined = collect([
                ! empty($caption) ? "Photo caption: {$caption}" : null,
                $ocrText ? "OCR text: {$ocrText}" : null,
            ])->filter()->implode("\n");

            $source->update([
                'extraction_status' => Source::STATUS_EXTRACTED,
                'extracted_text' => $combined !== '' ? $combined : $source->extracted_text,
                'extraction_error' => null,
                'metadata' => array_merge($source->metadata ?? [], ['ocr' => true]),
                'extracted_at' => now(),
            ]);
        } catch (Throwable $e) {
            $source->update([
                'extraction_error' => 'Photo saved, but OCR could not read text: ' . $e->getMessage(),
            ]);
        }

        return $source->fresh();
    }

    public function createManualNoteSource(Business $business, string $label, string $content): Source
    {
        return Source::create([
            'business_id' => $business->id,
            'type' => Source::TYPE_MANUAL,
            'label' => trim($label),
            'extraction_status' => Source::STATUS_EXTRACTED,
            'extracted_text' => trim($content),
            'metadata' => ['manual_entry' => true],
            'extracted_at' => now(),
        ]);
    }

    public function extractSource(Source $source): Source
    {
        if ($source->type === Source::TYPE_MANUAL) {
            return $source;
        }

        if ($source->type === Source::TYPE_IMAGE) {
            return $this->extractImageWithOcr($source);
        }

        $result = match ($source->type) {
            Source::TYPE_WEBSITE => $this->websiteExtractor->extract((string) $source->url),
            Source::TYPE_SOCIAL, Source::TYPE_GOOGLE_BUSINESS => $this->socialMediaExtractor->extract((string) $source->url),
            Source::TYPE_PDF, Source::TYPE_PRICE_LIST => $this->pdfExtractor->extractFromPath(
                Storage::disk('local')->path((string) $source->file_path),
                $source->mime_type
            ),
            default => [
                'status' => Source::STATUS_FAILED,
                'text' => null,
                'error' => 'Unsupported source type.',
                'metadata' => [],
            ],
        };

        $source->update([
            'extraction_status' => $result['status'],
            'extracted_text' => $result['text'],
            'extraction_error' => $result['error'],
            'metadata' => array_merge($source->metadata ?? [], $result['metadata']),
            'extracted_at' => now(),
        ]);

        return $source->fresh();
    }

    public function deleteSource(Source $source): void
    {
        if ($source->file_path) {
            $disk = $source->type === Source::TYPE_IMAGE ? 'public' : 'local';
            Storage::disk($disk)->delete($source->file_path);
        }

        $source->delete();
    }
}
