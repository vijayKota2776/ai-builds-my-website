<?php

namespace App\Services\AI;

use App\Models\Business;
use App\Models\Source;
use Illuminate\Support\Facades\Http;
use Throwable;

class GeminiService
{
    /**
     * Extract factual business attributes strictly from a single source's extracted text.
     *
     * @return array<int, array{key: string, label: string, value: string}>
     */
    public function extractFactsFromSource(Business $business, Source $source): array
    {
        $sourceText = trim((string) $source->extracted_text);
        if ($sourceText === '') {
            return [];
        }

        $prompt = <<<PROMPT
You are a strict fact-extraction assistant for small business websites.
Business Name: {$business->name}
Source Type: {$source->type}
Source Label: {$source->label}

CORE RULE:
- NEVER invent, guess, extrapolate, or assume any business information.
- Extract ONLY facts that are explicitly stated in the Source Content below.
- If a detail is not explicitly present, omit it completely.

Allowed fact keys and labels:
- business_name (Business Name)
- category (Business Category)
- description (Business Description)
- phone (Phone Number)
- email (Email Address)
- address (Street Address)
- city (City)
- country (Country)
- opening_hours (Opening Hours)
- services (Services Offered)
- menu_items (Menu / Product Items)
- pricing (Pricing Details)
- social_instagram (Instagram URL)
- social_facebook (Facebook URL)
- website_url (Website URL)

Return valid JSON only with this exact shape:
{
  "facts": [
    { "key": "phone", "label": "Phone Number", "value": "..." }
  ]
}

Source Content:
{$sourceText}
PROMPT;

        $decoded = $this->generateJson($prompt);
        $facts = $decoded['facts'] ?? [];
        if (! is_array($facts)) {
            return [];
        }

        $allowedKeys = [
            'business_name' => 'Business Name',
            'category' => 'Business Category',
            'description' => 'Business Description',
            'phone' => 'Phone Number',
            'email' => 'Email Address',
            'address' => 'Street Address',
            'city' => 'City',
            'country' => 'Country',
            'opening_hours' => 'Opening Hours',
            'services' => 'Services Offered',
            'menu_items' => 'Menu / Product Items',
            'pricing' => 'Pricing Details',
            'social_instagram' => 'Instagram URL',
            'social_facebook' => 'Facebook URL',
            'website_url' => 'Website URL',
        ];

        $normalized = [];
        foreach ($facts as $item) {
            if (! is_array($item)) {
                continue;
            }
            $key = trim((string) ($item['key'] ?? ''));
            $value = trim((string) ($item['value'] ?? ''));
            if ($key === '' || $value === '' || ! array_key_exists($key, $allowedKeys)) {
                continue;
            }
            $normalized[] = [
                'key' => $key,
                'label' => trim((string) ($item['label'] ?? $allowedKeys[$key])) ?: $allowedKeys[$key],
                'value' => $value,
            ];
        }

        return $normalized;
    }

    /**
     * Generate structured website sections strictly from verified facts and gallery photos.
     *
     * @param  array<int, array{key: string, label: string, value: string}>  $verifiedFacts
     * @param  array<int, array{id: int, label: string, url: string}>  $galleryImages
     * @return array<int, array{type: string, heading: string, content: array<string, mixed>}>
     */
    public function generateWebsiteSections(
        Business $business,
        array $verifiedFacts,
        array $galleryImages,
        ?string $onlySectionType = null,
        string $languageName = 'English'
    ): array {
        $factsJson = json_encode($verifiedFacts, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        $imagesJson = json_encode($galleryImages, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

        $scopeInstruction = $onlySectionType
            ? "Generate ONLY a single section of type \"{$onlySectionType}\"."
            : 'Generate appropriate sections from: hero, about, services, menu, gallery, contact, location. Omit any section whose verified facts are missing (except hero and contact if basic business name exists).';

        $languageInstruction = $languageName !== 'English'
            ? "Write all customer-facing headings, taglines, descriptions, CTA labels, and service/menu labels in {$languageName}, while keeping phone numbers, emails, URLs, prices, and street addresses strictly accurate and unchanged."
            : 'Write all customer-facing copy in natural, clear English.';

        $prompt = <<<PROMPT
You are an expert copywriter and structured website content generator for a small business.
Business Name: {$business->name}
Target Language: {$languageName}

STRICT ACCURACY RULES:
1. Use ONLY the Verified Facts and Gallery Images provided below.
2. NEVER invent phone numbers, addresses, opening hours, prices, menu items, testimonials, awards, years in business, or claims not explicitly supported by Verified Facts.
3. {$languageInstruction}
4. Do NOT output raw HTML. Output structured JSON fields only.
5. {$scopeInstruction}

Supported section schemas:
- hero: { "type": "hero", "heading": "...", "content": { "tagline": "...", "description": "...", "cta_label": "Contact Us", "highlights": ["Verified city or hours pill"] } }
- about: { "type": "about", "heading": "About Us", "content": { "description": "Polished multi-sentence narrative using only verified facts." } }
- services: { "type": "services", "heading": "Our Services", "content": { "summary": "Brief intro grounded in facts", "items": ["Service Name - Optional verified detail"] } }
- menu: { "type": "menu", "heading": "Menu & Pricing", "content": { "summary": "Brief intro grounded in facts", "items": ["Item Name - Verified Price"] } }
- gallery: { "type": "gallery", "heading": "Gallery", "content": { "images": [{"id": 1, "url": "...", "caption": "..."}] } }
- contact: { "type": "contact", "heading": "Contact Us", "content": { "phone": "...", "email": "...", "opening_hours": "...", "social_links": ["..."] } }
- location: { "type": "location", "heading": "Location", "content": { "address": "...", "city": "...", "country": "..." } }

Return valid JSON only with this shape:
{
  "sections": [ ... ]
}

Verified Facts:
{$factsJson}

Gallery Images:
{$imagesJson}
PROMPT;

        $decoded = $this->generateJson($prompt);
        $sections = $decoded['sections'] ?? [];

        return is_array($sections) ? $sections : [];
    }

    /**
     * Translate existing structured website sections into a target language without altering facts.
     *
     * @param  array<int, array<string, mixed>>  $sections
     * @return array<int, array<string, mixed>>
     */
    public function translateWebsiteSections(Business $business, array $sections, string $languageName): array
    {
        $sectionsJson = json_encode($sections, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        $prompt = <<<PROMPT
You are a precise website translator for a small business ({$business->name}).
Target Language: {$languageName}

RULES:
1. Translate headings, taglines, descriptions, CTA labels, summaries, and item descriptions into {$languageName}.
2. Keep every "type" field unchanged (hero, about, services, menu, gallery, contact, location).
3. NEVER alter or invent phone numbers, email addresses, URLs, image URLs, image IDs, prices, or numerical facts.
4. Keep the exact JSON structure and strip any HTML.

Return valid JSON only with this shape:
{
  "sections": [ ... ]
}

Sections to translate:
{$sectionsJson}
PROMPT;

        $decoded = $this->generateJson($prompt);
        $translated = $decoded['sections'] ?? [];

        return is_array($translated) ? $translated : [];
    }

    /**
     * Call the Gemini generateContent endpoint and parse JSON output.
     *
     * @return array<string, mixed>
     */
    public function generateJson(string $prompt): array
    {
        $apiKey = (string) config('services.gemini.api_key');
        if ($apiKey === '') {
            throw new GeminiException('Gemini API key is not configured. Set GEMINI_API_KEY in .env or manage facts manually.');
        }

        $model = (string) config('services.gemini.model', 'gemini-3.5-flash-lite');
        $baseUrl = rtrim((string) config('services.gemini.base_url', 'https://generativelanguage.googleapis.com/v1beta'), '/');
        $endpoint = "{$baseUrl}/models/{$model}:generateContent";

        try {
            $response = Http::timeout(30)
                ->withHeaders([
                    'Content-Type' => 'application/json',
                    'x-goog-api-key' => $apiKey,
                ])
                ->post($endpoint, [
                    'contents' => [
                        [
                            'parts' => [
                                ['text' => $prompt],
                            ],
                        ],
                    ],
                    'generationConfig' => [
                        'temperature' => 0.1,
                        'responseMimeType' => 'application/json',
                    ],
                ]);
        } catch (Throwable $e) {
            throw new GeminiException('Unable to connect to Gemini AI service: ' . $e->getMessage());
        }

        if (! $response->successful()) {
            $status = $response->status();
            $apiMessage = (string) data_get($response->json(), 'error.message', '');
            $detail = $apiMessage !== '' ? " ({$apiMessage})" : '';
            throw new GeminiException("Gemini AI request failed with HTTP {$status}{$detail}. Please try again or enter details manually.");
        }

        $rawText = (string) data_get($response->json(), 'candidates.0.content.parts.0.text', '');
        $cleanJson = $this->stripMarkdownFences($rawText);
        $decoded = json_decode($cleanJson, true);

        if (! is_array($decoded)) {
            throw new GeminiException('Gemini AI returned an unexpected non-JSON response.');
        }

        return $decoded;
    }

    /**
     * Extract visible text/details from an image or scanned PDF using Gemini multimodal OCR.
     */
    public function extractTextFromFile(string $absolutePath, string $mimeType, string $label = 'business file'): ?string
    {
        $apiKey = (string) config('services.gemini.api_key');
        if ($apiKey === '') {
            throw new GeminiException('Gemini API key is not configured for OCR.');
        }

        if (! is_file($absolutePath) || ! is_readable($absolutePath)) {
            throw new GeminiException('File is not readable for OCR.');
        }

        $bytes = file_get_contents($absolutePath);
        if ($bytes === false || $bytes === '') {
            return null;
        }

        $model = (string) config('services.gemini.model', 'gemini-3.5-flash-lite');
        $baseUrl = rtrim((string) config('services.gemini.base_url', 'https://generativelanguage.googleapis.com/v1beta'), '/');
        $endpoint = "{$baseUrl}/models/{$model}:generateContent";

        $prompt = <<<PROMPT
You are a strict OCR and visual fact-reading assistant for a small business ({$label}).
Read ONLY text, prices, phone numbers, addresses, opening hours, services, or menu items clearly visible in this image/document.
Rules:
- Transcribe visible text accurately and cleanly.
- NEVER invent, guess, or extrapolate unreadable or missing information.
- If this is purely a decorative/interior/product photo with no text, reply with a concise 1-sentence factual description of what is visibly shown (without guessing prices or specs).
PROMPT;

        try {
            $response = Http::timeout(45)
                ->withHeaders([
                    'Content-Type' => 'application/json',
                    'x-goog-api-key' => $apiKey,
                ])
                ->post($endpoint, [
                    'contents' => [
                        [
                            'parts' => [
                                ['text' => $prompt],
                                [
                                    'inlineData' => [
                                        'mimeType' => $mimeType,
                                        'data' => base64_encode($bytes),
                                    ],
                                ],
                            ],
                        ],
                    ],
                    'generationConfig' => [
                        'temperature' => 0.1,
                    ],
                ]);
        } catch (Throwable $e) {
            throw new GeminiException('Unable to connect to Gemini Vision OCR: ' . $e->getMessage());
        }

        if (! $response->successful()) {
            $status = $response->status();
            $apiMessage = (string) data_get($response->json(), 'error.message', '');
            $detail = $apiMessage !== '' ? " ({$apiMessage})" : '';
            throw new GeminiException("Gemini Vision OCR failed with HTTP {$status}{$detail}.");
        }

        $text = trim((string) data_get($response->json(), 'candidates.0.content.parts.0.text', ''));

        return $text !== '' ? mb_substr($text, 0, 50000) : null;
    }

    private function stripMarkdownFences(string $text): string
    {
        $trimmed = trim($text);
        if (str_starts_with($trimmed, '```')) {
            $trimmed = preg_replace('/^```(?:json)?\s*/i', '', $trimmed) ?? $trimmed;
            $trimmed = preg_replace('/\s*```$/', '', $trimmed) ?? $trimmed;
        }

        return trim($trimmed);
    }
}
