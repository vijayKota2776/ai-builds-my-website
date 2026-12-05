<?php

namespace App\Services;

use App\Models\Business;
use App\Models\Source;
use App\Services\Extraction\PdfExtractor;
use App\Services\Extraction\SocialMediaExtractor;
use App\Services\Extraction\WebsiteExtractor;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class SourceService
{
    public function __construct(
        private readonly PdfExtractor $pdfExtractor,
        private readonly WebsiteExtractor $websiteExtractor,
        private readonly SocialMediaExtractor $socialMediaExtractor,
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

    public function createImageSource(Business $business, UploadedFile $file, ?string $caption = null): Source
    {
        $path = $file->store("sources/{$business->id}/images", 'public');
        $label = ! empty($caption) ? trim($caption) : $file->getClientOriginalName();

        return Source::create([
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
        if (in_array($source->type, [Source::TYPE_IMAGE, Source::TYPE_MANUAL], true)) {
            return $source;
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
